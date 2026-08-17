/**
 * S.NET Speedtest - High-FPS Canvas Speedometer Gauge
 * ==================================================
 * Render tachometer speedometer modern dengan glowing neon arcs, 
 * animasi jarum berdaya redam halus (lerp easing), dan skala non-linear akurat (0 - 1000 Mbps).
 */

class SpeedGauge {
  constructor(canvasId) {
    this.canvas = document.getElementById(canvasId);
    this.ctx = this.canvas.getContext('2d');
    
    // Nilai kecepatan (Mbps)
    this.currentSpeed = 0;
    this.targetSpeed = 0;
    this.maxSpeed = 1000;
    this.mode = 'idle'; // 'idle', 'ping', 'download', 'upload', 'done'

    // Parameter visual busur (Arc: dari 135 deg ke 405 deg = rentang 270 deg)
    this.startAngle = 0.75 * Math.PI; // 135 deg (kiri bawah)
    this.endAngle = 2.25 * Math.PI;   // 405 deg (kanan bawah)
    this.totalAngle = this.endAngle - this.startAngle;

    // Skala pembagian kecepatan pada dial
    this.scalePoints = [0, 5, 10, 25, 50, 100, 250, 500, 750, 1000];

    this.initCanvasSize();
    window.addEventListener('resize', () => this.initCanvasSize());
    
    // Jalankan render loop animasi 60 FPS
    this.render = this.render.bind(this);
    requestAnimationFrame(this.render);
  }

  initCanvasSize() {
    if (!this.canvas) return;
    const rect = this.canvas.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    
    this.width = rect.width;
    this.height = rect.height;
    
    this.canvas.width = this.width * dpr;
    this.canvas.height = this.height * dpr;
    
    this.ctx.resetTransform?.();
    this.ctx.scale(dpr, dpr);
  }

  setSpeed(speed, mode = null) {
    this.targetSpeed = Math.max(0, speed);
    if (mode) this.mode = mode;
  }

  setMode(mode) {
    this.mode = mode;
  }

  reset() {
    this.targetSpeed = 0;
    this.currentSpeed = 0;
    this.mode = 'idle';
  }

  // Konversi kecepatan Mbps ke sudut radian busur menggunakan skala non-linear
  speedToAngle(speed) {
    if (speed <= 0) return this.startAngle;
    if (speed >= this.maxSpeed) return this.endAngle;

    // Log-like non-linear mapping untuk keterbacaan tinggi pada kecepatan rendah & tinggi
    let progress = 0;
    if (speed <= 10) {
      progress = (speed / 10) * 0.25; // 0 - 10 Mbps menempati 25% busur
    } else if (speed <= 100) {
      progress = 0.25 + ((speed - 10) / 90) * 0.35; // 10 - 100 Mbps menempati 35% busur
    } else if (speed <= 500) {
      progress = 0.60 + ((speed - 100) / 400) * 0.25; // 100 - 500 Mbps menempati 25% busur
    } else {
      progress = 0.85 + ((speed - 500) / 500) * 0.15; // 500 - 1000 Mbps menempati 15% busur
    }

    return this.startAngle + Math.min(1, Math.max(0, progress)) * this.totalAngle;
  }

  render() {
    // Lerp smoothing (animasi pergerakan halus jarum gauge)
    const factor = 0.12;
    this.currentSpeed += (this.targetSpeed - this.currentSpeed) * factor;
    if (Math.abs(this.targetSpeed - this.currentSpeed) < 0.01) {
      this.currentSpeed = this.targetSpeed;
    }

    const ctx = this.ctx;
    const w = this.width;
    const h = this.height;
    const cx = w / 2;
    const cy = h / 2;
    const radius = Math.min(w, h) * 0.40;

    ctx.clearRect(0, 0, w, h);

    if (radius <= 0) {
      requestAnimationFrame(this.render);
      return;
    }

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

    // 1. Gambar Track Busur Latar Belakang
    const trackWidth = Math.max(8, Math.min(14, radius * 0.10));
    ctx.beginPath();
    ctx.arc(cx, cy, radius, this.startAngle, this.endAngle, false);
    ctx.strokeStyle = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.08)';
    ctx.lineWidth = trackWidth;
    ctx.lineCap = 'round';
    ctx.stroke();

    // 2. Gambar Track Busur Aktif (Glowing Progress Arc)
    const currentAngle = this.speedToAngle(this.currentSpeed);
    if (currentAngle > this.startAngle) {
      ctx.beginPath();
      ctx.arc(cx, cy, radius, this.startAngle, currentAngle, false);
      
      // Tentukan gradient warna berdasarkan mode tes
      const grad = ctx.createLinearGradient(cx - radius, cy, cx + radius, cy);
      if (this.mode === 'download') {
        grad.addColorStop(0, isDark ? '#00f2fe' : '#0284c7');
        grad.addColorStop(1, isDark ? '#4facfe' : '#2563eb');
        ctx.shadowColor = isDark ? 'rgba(0, 242, 254, 0.7)' : 'rgba(2, 132, 199, 0.5)';
      } else if (this.mode === 'upload') {
        grad.addColorStop(0, isDark ? '#9d4edd' : '#7c3aed');
        grad.addColorStop(1, isDark ? '#f72585' : '#db2777');
        ctx.shadowColor = isDark ? 'rgba(157, 78, 221, 0.7)' : 'rgba(124, 58, 237, 0.5)';
      } else if (this.mode === 'ping') {
        grad.addColorStop(0, '#f59e0b');
        grad.addColorStop(1, '#fbbf24');
        ctx.shadowColor = 'rgba(245, 158, 11, 0.6)';
      } else {
        grad.addColorStop(0, '#10b981');
        grad.addColorStop(1, isDark ? '#00f2fe' : '#0284c7');
        ctx.shadowColor = 'rgba(16, 185, 129, 0.5)';
      }

      ctx.strokeStyle = grad;
      ctx.lineWidth = trackWidth;
      ctx.lineCap = 'round';
      ctx.shadowBlur = 14;
      ctx.stroke();
      ctx.shadowBlur = 0; // reset shadow
    }

    // 3. Gambar Ticks & Label Skala Kecepatan
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    const fontSize = Math.max(9, Math.min(12, Math.round(radius * 0.085)));
    ctx.font = `600 ${fontSize}px Outfit, sans-serif`;

    this.scalePoints.forEach((val) => {
      const angle = this.speedToAngle(val);
      const isMajor = [0, 10, 50, 100, 500, 1000].includes(val);
      
      const innerR = radius - (isMajor ? radius * 0.14 : radius * 0.09);
      const outerR = radius - 3;
      const x1 = cx + Math.cos(angle) * innerR;
      const y1 = cy + Math.sin(angle) * innerR;
      const x2 = cx + Math.cos(angle) * outerR;
      const y2 = cy + Math.sin(angle) * outerR;

      ctx.beginPath();
      ctx.moveTo(x1, y1);
      ctx.lineTo(x2, y2);
      ctx.strokeStyle = isMajor 
        ? (isDark ? 'rgba(255, 255, 255, 0.35)' : 'rgba(15, 23, 42, 0.35)') 
        : (isDark ? 'rgba(255, 255, 255, 0.12)' : 'rgba(15, 23, 42, 0.12)');
      ctx.lineWidth = isMajor ? 2 : 1;
      ctx.stroke();

      if (isMajor) {
        const textR = radius - radius * 0.23;
        const tx = cx + Math.cos(angle) * textR;
        const ty = cy + Math.sin(angle) * textR;
        ctx.fillStyle = isDark ? 'rgba(255, 255, 255, 0.55)' : 'rgba(15, 23, 42, 0.65)';
        ctx.fillText(val.toString(), tx, ty);
      }
    });

    // 4. Gambar Titik Pusat Glowing Dial
    ctx.beginPath();
    ctx.arc(cx, cy, radius * 0.72, 0, Math.PI * 2);
    ctx.fillStyle = isDark ? 'rgba(14, 20, 38, 0.65)' : 'rgba(255, 255, 255, 0.85)';
    ctx.fill();
    ctx.strokeStyle = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.06)';
    ctx.lineWidth = 1;
    ctx.stroke();

    requestAnimationFrame(this.render);
  }
}

window.SpeedGauge = SpeedGauge;
