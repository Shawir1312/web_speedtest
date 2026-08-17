/**
 * S.NET Speedtest - Real-time Waveform Live Chart
 * ===============================================
 * Menampilkan grafik kurva kecepatan (Download & Upload) secara real-time
 * dengan interpolasi kurva halus dan glowing gradient area.
 */

class SpeedChart {
  constructor(canvasId) {
    this.canvas = document.getElementById(canvasId);
    this.ctx = this.canvas.getContext('2d');
    
    this.downloadPoints = [];
    this.uploadPoints = [];
    this.maxPoints = 40; // Jumlah titik horizontal maksimum
    this.maxY = 100;     // Auto scaling Y-axis Mbps

    this.initCanvasSize();
    window.addEventListener('resize', () => {
      this.initCanvasSize();
      this.render();
    });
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

  addDownloadPoint(val) {
    this.downloadPoints.push(val);
    if (this.downloadPoints.length > this.maxPoints) {
      this.downloadPoints.shift();
    }
    this.updateMaxY(val);
    this.render();
  }

  addUploadPoint(val) {
    this.uploadPoints.push(val);
    if (this.uploadPoints.length > this.maxPoints) {
      this.uploadPoints.shift();
    }
    this.updateMaxY(val);
    this.render();
  }

  updateMaxY(val) {
    if (val > this.maxY * 0.85) {
      this.maxY = Math.max(val * 1.25, 20);
    }
  }

  reset() {
    this.downloadPoints = [];
    this.uploadPoints = [];
    this.maxY = 100;
    this.render();
  }

  drawCurve(points, strokeColor, glowColor, fillGradientColors) {
    if (points.length < 2) return;
    const ctx = this.ctx;
    const w = this.width;
    const h = this.height;
    const paddingBottom = 10;
    const effectiveH = h - paddingBottom - 10;

    const step = w / (this.maxPoints - 1);
    const startX = w - (points.length - 1) * step;

    // Hitung koordinat titik
    const coords = points.map((val, idx) => {
      const x = startX + idx * step;
      const y = h - paddingBottom - (Math.min(val, this.maxY) / this.maxY) * effectiveH;
      return { x, y };
    });

    // 1. Gambar Area Gradient di bawah kurva
    ctx.beginPath();
    ctx.moveTo(coords[0].x, h - paddingBottom);
    ctx.lineTo(coords[0].x, coords[0].y);

    for (let i = 0; i < coords.length - 1; i++) {
      const p0 = coords[i];
      const p1 = coords[i + 1];
      const midX = (p0.x + p1.x) / 2;
      const midY = (p0.y + p1.y) / 2;
      ctx.quadraticCurveTo(p0.x, p0.y, midX, midY);
    }
    const last = coords[coords.length - 1];
    ctx.lineTo(last.x, last.y);
    ctx.lineTo(last.x, h - paddingBottom);
    ctx.closePath();

    const areaGrad = ctx.createLinearGradient(0, 0, 0, h);
    areaGrad.addColorStop(0, fillGradientColors[0]);
    areaGrad.addColorStop(1, fillGradientColors[1]);
    ctx.fillStyle = areaGrad;
    ctx.fill();

    // 2. Gambar Garis Kurva Bercahaya (Glow Line)
    ctx.beginPath();
    ctx.moveTo(coords[0].x, coords[0].y);
    for (let i = 0; i < coords.length - 1; i++) {
      const p0 = coords[i];
      const p1 = coords[i + 1];
      const midX = (p0.x + p1.x) / 2;
      const midY = (p0.y + p1.y) / 2;
      ctx.quadraticCurveTo(p0.x, p0.y, midX, midY);
    }
    ctx.lineTo(last.x, last.y);

    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = 2.5;
    ctx.shadowColor = glowColor;
    ctx.shadowBlur = 12;
    ctx.stroke();
    ctx.shadowBlur = 0;
  }

  render() {
    const ctx = this.ctx;
    const w = this.width;
    const h = this.height;
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

    ctx.clearRect(0, 0, w, h);

    // Gambar Garis Grid Horizontal
    ctx.strokeStyle = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(0, 0, 0, 0.07)';
    ctx.lineWidth = 1;
    ctx.setLineDash([4, 4]);

    for (let i = 1; i <= 3; i++) {
      const y = (h / 4) * i;
      ctx.beginPath();
      ctx.moveTo(0, y);
      ctx.lineTo(w, y);
      ctx.stroke();
    }
    ctx.setLineDash([]);

    // Gambar Kurva Download (Cyan / Deep Blue)
    if (this.downloadPoints.length > 0) {
      this.drawCurve(
        this.downloadPoints,
        isDark ? '#00f2fe' : '#0284c7',
        isDark ? 'rgba(0, 242, 254, 0.8)' : 'rgba(2, 132, 199, 0.5)',
        isDark ? ['rgba(0, 242, 254, 0.25)', 'rgba(0, 242, 254, 0.0)'] : ['rgba(2, 132, 199, 0.2)', 'rgba(2, 132, 199, 0.0)']
      );
    }

    // Gambar Kurva Upload (Purple)
    if (this.uploadPoints.length > 0) {
      this.drawCurve(
        this.uploadPoints,
        isDark ? '#a855f7' : '#7c3aed',
        isDark ? 'rgba(168, 85, 247, 0.8)' : 'rgba(124, 58, 237, 0.5)',
        isDark ? ['rgba(168, 85, 247, 0.25)', 'rgba(168, 85, 247, 0.0)'] : ['rgba(124, 58, 237, 0.2)', 'rgba(124, 58, 237, 0.0)']
      );
    }
  }
}

window.SpeedChart = SpeedChart;
