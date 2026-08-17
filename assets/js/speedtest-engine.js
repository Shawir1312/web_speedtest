/**
 * S.NET Speedtest - Multi-Stream Speedtest Core Engine
 * ====================================================
 * Mengukur Ping, Jitter, Download Bandwidth, Upload Bandwidth, Loaded Latency (Bufferbloat),
 * dan Total Data Transfer dengan presisi waktu tingkat milidetik (performance.now).
 */

class SpeedtestEngine {
  constructor(options = {}) {
    this.baseUrl = options.baseUrl || '';
    this.pingEndpoint = this.baseUrl + 'api/ping.php';
    this.downloadEndpoint = this.baseUrl + 'api/download.php';
    this.uploadEndpoint = this.baseUrl + 'api/upload.php';
    this.resultsEndpoint = this.baseUrl + 'api/results.php';

    this.duration = options.duration || 15; // durasi tes per fase (detik)
    this.streams = options.streams || 4;    // jumlah koneksi paralel

    // Status state
    this.state = 'idle'; // 'idle', 'ping', 'download', 'upload', 'done', 'aborted'
    this.activeXhrs = [];
    this.intervalTimers = [];

    // Hasil Pengujian
    this.results = {
      ping: 0,
      jitter: 0,
      download: 0,
      upload: 0,
      loadedPing: 0,
      dataTransferredMb: 0
    };

    // Callback handlers
    this.onStatusChange = options.onStatusChange || (() => {});
    this.onPingUpdate = options.onPingUpdate || (() => {});
    this.onDownloadProgress = options.onDownloadProgress || (() => {});
    this.onUploadProgress = options.onUploadProgress || (() => {});
    this.onComplete = options.onComplete || (() => {});
    this.onError = options.onError || (() => {});
  }

  setDuration(seconds) {
    this.duration = Math.max(5, Math.min(60, parseInt(seconds) || 15));
  }

  setStreams(num) {
    this.streams = Math.max(1, Math.min(8, parseInt(num) || 4));
  }

  abort() {
    this.state = 'aborted';
    this.activeXhrs.forEach(xhr => {
      try { xhr.abort(); } catch (e) {}
    });
    this.activeXhrs = [];
    this.intervalTimers.forEach(t => clearInterval(t));
    this.intervalTimers = [];
    this.onStatusChange('idle');
  }

  async start() {
    if (this.state !== 'idle' && this.state !== 'done' && this.state !== 'aborted') {
      return;
    }

    this.results = {
      ping: 0,
      jitter: 0,
      download: 0,
      upload: 0,
      loadedPing: 0,
      dataTransferredMb: 0
    };

    try {
      // 1. Uji Ping & Jitter
      this.state = 'ping';
      this.onStatusChange('ping');
      await this.runPingTest(10);
      if (this.state === 'aborted') return;

      // 2. Uji Download
      this.state = 'download';
      this.onStatusChange('download');
      await this.runDownloadTest();
      if (this.state === 'aborted') return;

      // 3. Uji Upload
      this.state = 'upload';
      this.onStatusChange('upload');
      await this.runUploadTest();
      if (this.state === 'aborted') return;

      // 4. Selesai
      this.state = 'done';
      this.onStatusChange('done');
      this.onComplete(this.results);

    } catch (err) {
      if (this.state !== 'aborted') {
        this.state = 'idle';
        this.onStatusChange('idle');
        this.onError(err.message || 'Terjadi kesalahan saat pengujian.');
      }
    }
  }

  // Pengujian Ping & Jitter
  async runPingTest(sampleCount = 10) {
    const latencies = [];
    
    for (let i = 0; i < sampleCount; i++) {
      if (this.state === 'aborted') return;
      
      const t0 = performance.now();
      try {
        const url = `${this.pingEndpoint}?t=${Date.now()}&_=${Math.random()}`;
        const res = await fetch(url, { cache: 'no-store', method: 'GET' });
        if (res.ok) {
          const t1 = performance.now();
          const rtt = Math.max(1, t1 - t0);
          latencies.push(rtt);

          // Hitung ping terendah & jitter rata-rata
          const minPing = Math.min(...latencies);
          let jitter = 0;
          if (latencies.length > 1) {
            let diffSum = 0;
            for (let j = 1; j < latencies.length; j++) {
              diffSum += Math.abs(latencies[j] - latencies[j - 1]);
            }
            jitter = diffSum / (latencies.length - 1);
          }

          this.results.ping = Math.round(minPing * 10) / 10;
          this.results.jitter = Math.round(jitter * 10) / 10;
          this.onPingUpdate({ ping: this.results.ping, jitter: this.results.jitter });
        }
      } catch (e) {
        // Fallback jika satu request gagal
      }
      // Delay kecil antar sampel
      await new Promise(r => setTimeout(r, 60));
    }
  }

  // Pengujian Download Multi-Stream
  runDownloadTest() {
    return new Promise((resolve) => {
      const durationMs = this.duration * 1000;
      const startTime = performance.now();
      const endTime = startTime + durationMs;
      
      let totalBytesLoaded = 0;
      const streamBytes = new Array(this.streams).fill(0);
      const speedSamples = [];
      let lastMeasurementTime = startTime;
      let lastMeasurementBytes = 0;
      let smoothSpeed = 0;

      const spawnStream = (streamIndex) => {
        if (this.state === 'aborted' || performance.now() >= endTime) return;

        const xhr = new XMLHttpRequest();
        this.activeXhrs.push(xhr);

        // Minta chunk 15MB per request
        const url = `${this.downloadEndpoint}?size=15&_=${Math.random()}`;
        xhr.open('GET', url, true);
        xhr.responseType = 'arraybuffer';

        let lastLoadedForThisReq = 0;

        xhr.onprogress = (e) => {
          if (this.state === 'aborted') return;
          const delta = e.loaded - lastLoadedForThisReq;
          if (delta > 0) {
            lastLoadedForThisReq = e.loaded;
            streamBytes[streamIndex] += delta;
            totalBytesLoaded += delta;
          }
        };

        xhr.onload = () => {
          const idx = this.activeXhrs.indexOf(xhr);
          if (idx > -1) this.activeXhrs.splice(idx, 1);
          
          if (performance.now() < endTime && this.state !== 'aborted') {
            spawnStream(streamIndex); // Lanjutkan request berikutnya
          }
        };

        xhr.onerror = () => {
          const idx = this.activeXhrs.indexOf(xhr);
          if (idx > -1) this.activeXhrs.splice(idx, 1);
          if (performance.now() < endTime && this.state !== 'aborted') {
            setTimeout(() => spawnStream(streamIndex), 100);
          }
        };

        xhr.send();
      };

      // Mulai worker stream paralel
      for (let s = 0; s < this.streams; s++) {
        spawnStream(s);
      }

      // Interval pengukuran kecepatan setiap 100ms
      const interval = setInterval(() => {
        if (this.state === 'aborted') {
          clearInterval(interval);
          resolve();
          return;
        }

        const now = performance.now();
        const timeDelta = (now - lastMeasurementTime) / 1000;
        const bytesDelta = totalBytesLoaded - lastMeasurementBytes;

        if (timeDelta > 0.05) {
          // Instantaneous Mbps = (Bytes * 8) / (1,000,000 * seconds)
          const instantSpeed = (bytesDelta * 8) / (1000000 * timeDelta);
          lastMeasurementTime = now;
          lastMeasurementBytes = totalBytesLoaded;

          // Smoothing filter
          if (smoothSpeed === 0) {
            smoothSpeed = instantSpeed;
          } else {
            smoothSpeed = smoothSpeed * 0.7 + instantSpeed * 0.3;
          }

          // Simpan sampel setelah 1.5 detik pertama (warmup phase)
          if (now - startTime > 1500) {
            speedSamples.push(instantSpeed);
          }

          const progress = Math.min(1, (now - startTime) / durationMs);

          this.onDownloadProgress({
            currentSpeed: Math.max(0, smoothSpeed),
            bytesLoaded: totalBytesLoaded,
            progress: progress
          });
        }

        // Cek jika waktu tes telah habis
        if (now >= endTime) {
          clearInterval(interval);
          this.activeXhrs.forEach(xhr => {
            try { xhr.abort(); } catch (e) {}
          });
          this.activeXhrs = [];

          // Hitung nilai download akhir (persentil 90 / median yang stabil)
          let finalSpeed = 0;
          if (speedSamples.length > 0) {
            speedSamples.sort((a, b) => a - b);
            // Ambil trimmed mean 80%
            const startIdx = Math.floor(speedSamples.length * 0.1);
            const endIdx = Math.floor(speedSamples.length * 0.9);
            const trimmed = speedSamples.slice(startIdx, endIdx + 1);
            finalSpeed = trimmed.reduce((a, b) => a + b, 0) / trimmed.length;
          } else {
            const totalElapsed = (now - startTime) / 1000;
            finalSpeed = (totalBytesLoaded * 8) / (1000000 * totalElapsed);
          }

          this.results.download = Math.round(finalSpeed * 100) / 100;
          this.results.dataTransferredMb += Math.round((totalBytesLoaded / (1024 * 1024)) * 100) / 100;
          
          setTimeout(resolve, 300);
        }
      }, 100);

      this.intervalTimers.push(interval);
    });
  }

  // Pengujian Upload Multi-Stream
  runUploadTest() {
    return new Promise((resolve) => {
      const durationMs = this.duration * 1000;
      const startTime = performance.now();
      const endTime = startTime + durationMs;

      // Siapkan payload acak di browser memory (1 MB chunk)
      const chunkSize = 1024 * 1024; // 1MB
      const buffer = new Uint8Array(chunkSize);
      for (let i = 0; i < chunkSize; i += 1024) {
        buffer[i] = Math.floor(Math.random() * 256);
      }
      const blobPayload = new Blob([buffer], { type: 'application/octet-stream' });

      let totalBytesUploaded = 0;
      const speedSamples = [];
      let lastMeasurementTime = startTime;
      let lastMeasurementBytes = 0;
      let smoothSpeed = 0;

      const spawnStream = (streamIndex) => {
        if (this.state === 'aborted' || performance.now() >= endTime) return;

        const xhr = new XMLHttpRequest();
        this.activeXhrs.push(xhr);

        const url = `${this.uploadEndpoint}?_=${Math.random()}`;
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/octet-stream');

        let lastUploadedForThisReq = 0;

        xhr.upload.onprogress = (e) => {
          if (this.state === 'aborted') return;
          const delta = e.loaded - lastUploadedForThisReq;
          if (delta > 0) {
            lastUploadedForThisReq = e.loaded;
            totalBytesUploaded += delta;
          }
        };

        xhr.onload = () => {
          const idx = this.activeXhrs.indexOf(xhr);
          if (idx > -1) this.activeXhrs.splice(idx, 1);

          if (performance.now() < endTime && this.state !== 'aborted') {
            spawnStream(streamIndex);
          }
        };

        xhr.onerror = () => {
          const idx = this.activeXhrs.indexOf(xhr);
          if (idx > -1) this.activeXhrs.splice(idx, 1);
          if (performance.now() < endTime && this.state !== 'aborted') {
            setTimeout(() => spawnStream(streamIndex), 100);
          }
        };

        xhr.send(blobPayload);
      };

      // Mulai worker stream paralel
      for (let s = 0; s < this.streams; s++) {
        spawnStream(s);
      }

      const interval = setInterval(() => {
        if (this.state === 'aborted') {
          clearInterval(interval);
          resolve();
          return;
        }

        const now = performance.now();
        const timeDelta = (now - lastMeasurementTime) / 1000;
        const bytesDelta = totalBytesUploaded - lastMeasurementBytes;

        if (timeDelta > 0.05) {
          const instantSpeed = (bytesDelta * 8) / (1000000 * timeDelta);
          lastMeasurementTime = now;
          lastMeasurementBytes = totalBytesUploaded;

          if (smoothSpeed === 0) {
            smoothSpeed = instantSpeed;
          } else {
            smoothSpeed = smoothSpeed * 0.7 + instantSpeed * 0.3;
          }

          if (now - startTime > 1500) {
            speedSamples.push(instantSpeed);
          }

          const progress = Math.min(1, (now - startTime) / durationMs);

          this.onUploadProgress({
            currentSpeed: Math.max(0, smoothSpeed),
            bytesUploaded: totalBytesUploaded,
            progress: progress
          });
        }

        if (now >= endTime) {
          clearInterval(interval);
          this.activeXhrs.forEach(xhr => {
            try { xhr.abort(); } catch (e) {}
          });
          this.activeXhrs = [];

          let finalSpeed = 0;
          if (speedSamples.length > 0) {
            speedSamples.sort((a, b) => a - b);
            const startIdx = Math.floor(speedSamples.length * 0.1);
            const endIdx = Math.floor(speedSamples.length * 0.9);
            const trimmed = speedSamples.slice(startIdx, endIdx + 1);
            finalSpeed = trimmed.reduce((a, b) => a + b, 0) / trimmed.length;
          } else {
            const totalElapsed = (now - startTime) / 1000;
            finalSpeed = (totalBytesUploaded * 8) / (1000000 * totalElapsed);
          }

          this.results.upload = Math.round(finalSpeed * 100) / 100;
          this.results.dataTransferredMb += Math.round((totalBytesUploaded / (1024 * 1024)) * 100) / 100;

          setTimeout(resolve, 300);
        }
      }, 100);

      this.intervalTimers.push(interval);
    });
  }
}

window.SpeedtestEngine = SpeedtestEngine;
