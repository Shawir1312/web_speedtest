/**
 * S.NET Speedtest - Main Application Coordinator
 * ===============================================
 * Mengatur interaksi UI, koneksi API, gauge canvas, live chart, audio FX,
 * modal riwayat, modal pengaturan, dan generator kartu share hasil tes.
 */

document.addEventListener('DOMContentLoaded', () => {
  // Komponen Inti
  const gauge = new SpeedGauge('gaugeCanvas');
  const chart = new SpeedChart('speedChartCanvas');
  const audio = window.speedAudio;

  // Metadata Klien & Server
  let clientInfo = { ip: 'Detecting...', isp: 'Detecting ISP...', city: '', country: '' };
  let serverInfo = { name: 'S.NET Node', location: 'Jakarta, ID' };
  let currentShareId = '';

  // Inisialisasi Speedtest Engine
  const engine = new SpeedtestEngine({
    duration: 15,
    streams: 4,
    onStatusChange: (status) => handleStatusChange(status),
    onPingUpdate: ({ ping, jitter }) => handlePingUpdate(ping, jitter),
    onDownloadProgress: (data) => handleDownloadProgress(data),
    onUploadProgress: (data) => handleUploadProgress(data),
    onComplete: (results) => handleComplete(results),
    onError: (msg) => showToast(msg, 'error')
  });

  // Safe DOM Elements Lookup with fallbacks
  const btnStart = document.getElementById('btnStart');
  const btnStartContainer = document.getElementById('btnStartContainer');
  const gaugeCenterContent = document.getElementById('gaugeCenterContent');
  const testPhaseLabel = document.getElementById('testPhaseLabel');
  const currentSpeedValue = document.getElementById('currentSpeedValue');
  const currentSpeedUnit = document.getElementById('currentSpeedUnit');

  const pingValEl = document.getElementById('pingValue');
  const jitterValEl = document.getElementById('jitterValue');
  const downloadValEl = document.getElementById('downloadValue');
  const uploadValEl = document.getElementById('uploadValue');

  const pingCard = document.getElementById('topPingBox') || document.getElementById('pingCard');
  const jitterCard = document.getElementById('topJitterBox') || document.getElementById('jitterCard');
  const downloadCard = document.getElementById('topDownloadBox') || document.getElementById('downloadCard');
  const uploadCard = document.getElementById('topUploadBox') || document.getElementById('uploadCard');

  const dataUsedVal = document.getElementById('dataUsedValue');
  const streamCountVal = document.getElementById('streamCountValue');
  const postTestActions = document.getElementById('postTestActions');

  // Load Telemetry / IP Info
  fetchIpInfo();

  // Theme Switcher (Default Mode Cerah / Mode Gelap)
  const btnThemeToggle = document.getElementById('btnThemeToggle');
  const themeIconSun = document.getElementById('themeIconSun');
  const themeIconMoon = document.getElementById('themeIconMoon');

  function updateThemeUI(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const metaThemeColor = document.getElementById('metaThemeColor');
    if (metaThemeColor) {
      metaThemeColor.setAttribute('content', theme === 'dark' ? '#070913' : '#f1f5f9');
    }
    if (themeIconSun && themeIconMoon) {
      if (theme === 'dark') {
        themeIconSun.style.display = 'block';
        themeIconMoon.style.display = 'none';
      } else {
        themeIconSun.style.display = 'none';
        themeIconMoon.style.display = 'block';
      }
    }
    chart?.render();
  }

  // Sync initial icons
  const initialTheme = document.documentElement.getAttribute('data-theme') || 'light';
  updateThemeUI(initialTheme);

  btnThemeToggle?.addEventListener('click', () => {
    const activeTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const nextTheme = activeTheme === 'light' ? 'dark' : 'light';
    localStorage.setItem('snet_theme', nextTheme);
    updateThemeUI(nextTheme);
    showToast(nextTheme === 'dark' ? 'Mode Gelap diaktifkan' : 'Mode Cerah diaktifkan', 'info');
  });

  // Unified Handler for Start / Stop Speedtest
  function triggerStartSpeedtest(e) {
    if (e && e.preventDefault) e.preventDefault();
    if (engine.state === 'idle' || engine.state === 'done' || engine.state === 'aborted') {
      try { audio?.playStart(); } catch (err) {}
      chart?.reset();
      resetUI();
      engine.start();
    } else {
      engine.abort();
      resetUI();
      showToast('Pengujian dibatalkan.', 'info');
    }
  }

  // Bind click and touch events
  if (btnStart) {
    btnStart.addEventListener('click', triggerStartSpeedtest);
  }

  // Restart Button
  document.getElementById('btnRestart')?.addEventListener('click', (e) => {
    triggerStartSpeedtest(e);
  });

  // UI Event Handlers
  function handleStatusChange(status) {
    const gaugeSummaryPill = document.getElementById('gaugeSummaryPill');
    if (status === 'ping') {
      if (btnStartContainer) btnStartContainer.style.display = 'none';
      if (gaugeCenterContent) gaugeCenterContent.style.display = 'flex';
      if (gaugeSummaryPill) gaugeSummaryPill.style.display = 'none';
      if (testPhaseLabel) {
        testPhaseLabel.textContent = 'MENGUKUR PING...';
        testPhaseLabel.className = 'test-phase-label active-ping';
      }
      pingCard?.classList.add('active');
      jitterCard?.classList.add('active');
      gauge?.setMode('ping');
    } else if (status === 'download') {
      if (testPhaseLabel) {
        testPhaseLabel.textContent = 'MENGUNDUH...';
        testPhaseLabel.className = 'test-phase-label active-download';
      }
      pingCard?.classList.remove('active');
      jitterCard?.classList.remove('active');
      pingCard?.classList.add('completed');
      jitterCard?.classList.add('completed');
      downloadCard?.classList.add('active');
      if (currentSpeedUnit) currentSpeedUnit.textContent = 'Mbps';
      gauge?.setMode('download');
    } else if (status === 'upload') {
      if (testPhaseLabel) {
        testPhaseLabel.textContent = 'MENGUNGGAH...';
        testPhaseLabel.className = 'test-phase-label active-upload';
      }
      downloadCard?.classList.remove('active');
      downloadCard?.classList.add('completed');
      uploadCard?.classList.add('active');
      if (currentSpeedUnit) currentSpeedUnit.textContent = 'Mbps';
      gauge?.setMode('upload');
    } else if (status === 'done') {
      if (testPhaseLabel) {
        testPhaseLabel.textContent = 'SELESAI';
        testPhaseLabel.className = 'test-phase-label active-done';
      }
      uploadCard?.classList.remove('active');
      uploadCard?.classList.add('completed');
      postTestActions?.classList.add('show');
    } else if (status === 'idle') {
      if (btnStartContainer) btnStartContainer.style.display = 'flex';
      if (gaugeCenterContent) gaugeCenterContent.style.display = 'none';
      if (gaugeSummaryPill) gaugeSummaryPill.style.display = 'none';
      downloadCard?.classList.remove('active', 'completed');
      uploadCard?.classList.remove('active', 'completed');
      pingCard?.classList.remove('active', 'completed');
      jitterCard?.classList.remove('active', 'completed');
      gauge?.reset();
    }
  }

  function handlePingUpdate(ping, jitter) {
    audio.playPing();
    pingValEl.textContent = ping.toFixed(1);
    jitterValEl.textContent = jitter.toFixed(1);
    currentSpeedValue.textContent = ping.toFixed(0);
    currentSpeedUnit.textContent = 'ms (Ping)';
  }

  function handleDownloadProgress({ currentSpeed, bytesLoaded }) {
    gauge.setSpeed(currentSpeed, 'download');
    downloadValEl.textContent = currentSpeed >= 100 ? currentSpeed.toFixed(0) : currentSpeed.toFixed(1);
    currentSpeedValue.textContent = currentSpeed >= 100 ? currentSpeed.toFixed(0) : currentSpeed.toFixed(1);
    
    chart.addDownloadPoint(currentSpeed);
    dataUsedVal.textContent = (bytesLoaded / (1024 * 1024)).toFixed(1) + ' MB';
  }

  function handleUploadProgress({ currentSpeed, bytesUploaded }) {
    gauge.setSpeed(currentSpeed, 'upload');
    uploadValEl.textContent = currentSpeed >= 100 ? currentSpeed.toFixed(0) : currentSpeed.toFixed(1);
    currentSpeedValue.textContent = currentSpeed >= 100 ? currentSpeed.toFixed(0) : currentSpeed.toFixed(1);

    chart.addUploadPoint(currentSpeed);
    const totalMb = (engine.results.dataTransferredMb + bytesUploaded / (1024 * 1024)).toFixed(1);
    dataUsedVal.textContent = totalMb + ' MB';
  }

  async function handleComplete(results) {
    audio.playComplete();

    // Tampilkan seluruh nilai akhir dengan presisi tinggi pada keempat kartu
    pingValEl.textContent = results.ping > 0 ? results.ping.toFixed(1) : '0.0';
    jitterValEl.textContent = results.jitter > 0 ? results.jitter.toFixed(1) : '0.0';
    downloadValEl.textContent = results.download > 0 ? results.download.toFixed(1) : '0.0';
    uploadValEl.textContent = results.upload > 0 ? results.upload.toFixed(1) : '0.0';
    dataUsedVal.textContent = results.dataTransferredMb.toFixed(1) + ' MB';

    // Berikan efek highlight completed pada keempat kartu metrik
    pingCard.classList.add('completed');
    jitterCard.classList.add('completed');
    downloadCard.classList.add('completed');
    uploadCard.classList.add('completed');

    // Tampilkan di gauge tengah
    currentSpeedValue.textContent = results.download.toFixed(1);
    currentSpeedUnit.textContent = 'Mbps (Unduh)';
    
    const gaugeSummaryPill = document.getElementById('gaugeSummaryPill');
    if (gaugeSummaryPill) {
      document.getElementById('pillDl').textContent = `↓ ${results.download.toFixed(1)} Mbps`;
      document.getElementById('pillUl').textContent = `↑ ${results.upload.toFixed(1)} Mbps`;
      gaugeSummaryPill.style.display = 'inline-flex';
    }

    gauge.setSpeed(results.download, 'done');
    postTestActions.classList.add('show');

    // Simpan hasil ke backend
    try {
      const res = await fetch('api/results.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ping: results.ping,
          jitter: results.jitter,
          download: results.download,
          upload: results.upload,
          loaded_ping: results.loadedPing,
          data_transferred_mb: results.dataTransferredMb,
          client_ip: clientInfo.ip,
          client_isp: clientInfo.isp,
          server_name: serverInfo.name,
          streams: engine.streams
        })
      });
      const data = await res.json();
      if (data.status === 'success' && data.id) {
        currentShareId = data.id;
      }
    } catch (e) {
      console.warn('Gagal menyimpan hasil tes:', e);
    }
  }

  function resetUI() {
    pingValEl.textContent = '--';
    jitterValEl.textContent = '--';
    downloadValEl.textContent = '--';
    uploadValEl.textContent = '--';
    currentSpeedValue.textContent = '0';
    dataUsedVal.textContent = '0.0 MB';
    postTestActions.classList.remove('show');
    gauge.reset();
  }

  // Fetch Telemetry & IP Info
  async function fetchIpInfo() {
    try {
      const res = await fetch('api/ipinfo.php');
      const data = await res.json();
      if (data.status === 'success') {
        clientInfo = data.client;
        serverInfo = data.server;

        document.getElementById('clientIpText').textContent = data.client.ip || '127.0.0.1';
        document.getElementById('clientIspText').textContent = data.client.isp || 'Deteksi ISP Otomatis';
        const loc = [data.client.city, data.client.country].filter(Boolean).join(', ');
        document.getElementById('clientLocText').textContent = loc || 'Lokasi Klien Terdeteksi';

        document.getElementById('serverNameText').textContent = data.server.name || 'S.NET Node';
        document.getElementById('serverLocText').textContent = data.server.location || 'Jakarta, ID';
        document.getElementById('serverProviderText').textContent = data.server.provider || 'S.NET Network';

        if (data.config) {
          engine.setDuration(data.config.default_duration);
          engine.setStreams(data.config.default_streams);
          streamCountVal.textContent = data.config.default_streams + ' Streams';
        }
      }
    } catch (e) {
      console.warn('Gagal memuat info telemetry:', e);
    }
  }

  // Settings Modal Handlers
  const modalSettings = document.getElementById('modalSettings');
  const btnSettings = document.getElementById('btnSettings');
  const closeSettings = document.getElementById('closeSettings');
  const selectDuration = document.getElementById('selectDuration');
  const selectStreams = document.getElementById('selectStreams');
  const toggleSound = document.getElementById('toggleSound');

  btnSettings?.addEventListener('click', () => modalSettings.classList.add('open'));
  closeSettings?.addEventListener('click', () => modalSettings.classList.remove('open'));
  
  selectDuration?.addEventListener('change', (e) => {
    engine.setDuration(e.target.value);
    showToast(`Durasi pengujian diatur ke ${e.target.value} detik`, 'info');
  });

  selectStreams?.addEventListener('change', (e) => {
    engine.setStreams(e.target.value);
    streamCountVal.textContent = `${e.target.value} Streams`;
    showToast(`Koneksi paralel diatur ke ${e.target.value} stream`, 'info');
  });

  toggleSound?.addEventListener('change', (e) => {
    audio.enabled = e.target.checked;
    showToast(`Efek suara ${e.target.checked ? 'Diaktifkan' : 'Dinonaktifkan'}`, 'info');
  });

  // History Modal Handlers
  const modalHistory = document.getElementById('modalHistory');
  const btnHistory = document.getElementById('btnHistory');
  const closeHistory = document.getElementById('closeHistory');
  const historyListBody = document.getElementById('historyListBody');

  btnHistory?.addEventListener('click', () => {
    loadHistoryData();
    modalHistory.classList.add('open');
  });
  closeHistory?.addEventListener('click', () => modalHistory.classList.remove('open'));

  async function loadHistoryData() {
    historyListBody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:20px;">Memuat riwayat pengujian...</td></tr>`;
    try {
      const res = await fetch('api/results.php');
      const data = await res.json();
      if (data.status === 'success' && data.results && data.results.length > 0) {
        historyListBody.innerHTML = data.results.map(r => `
          <tr>
            <td>${r.date_formatted || new Date(r.timestamp * 1000).toLocaleString()}</td>
            <td><strong>${r.ping}</strong> ms</td>
            <td><strong>${r.jitter}</strong> ms</td>
            <td><span class="speed-badge-dl">${r.download}</span> Mbps</td>
            <td><span class="speed-badge-ul">${r.upload}</span> Mbps</td>
          </tr>
        `).join('');
      } else {
        historyListBody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:20px; color:var(--text-dim);">Belum ada riwayat pengujian.</td></tr>`;
      }
    } catch (e) {
      historyListBody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:20px; color:var(--accent-red);">Gagal memuat riwayat.</td></tr>`;
    }
  }

  // Share Modal & Social Share Card Generator
  const modalShare = document.getElementById('modalShare');
  const btnShare = document.getElementById('btnShare');
  const closeShare = document.getElementById('closeShare');
  const shareLinkInput = document.getElementById('shareLinkInput');
  const btnCopyLink = document.getElementById('btnCopyLink');
  const btnDownloadImage = document.getElementById('btnDownloadImage');

  btnShare?.addEventListener('click', () => {
    generateShareCard();
    const shareUrl = window.location.origin + window.location.pathname + (currentShareId ? `?id=${currentShareId}` : '');
    shareLinkInput.value = shareUrl;
    modalShare.classList.add('open');
  });
  closeShare?.addEventListener('click', () => modalShare.classList.remove('open'));

  btnCopyLink?.addEventListener('click', () => {
    shareLinkInput.select();
    navigator.clipboard.writeText(shareLinkInput.value);
    showToast('Tautan hasil tes berhasil disalin!', 'success');
  });

  btnDownloadImage?.addEventListener('click', () => {
    const shareCanvas = document.getElementById('shareCardCanvas');
    if (!shareCanvas) return;
    const link = document.createElement('a');
    link.download = `SNET-Speedtest-${Date.now()}.png`;
    link.href = shareCanvas.toDataURL('image/png');
    link.click();
    showToast('Gambar hasil berhasil diunduh!', 'success');
  });

  function generateShareCard() {
    const canvas = document.getElementById('shareCardCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = 1200;
    canvas.height = 630;

    // Background Gradient Dark Cyber
    const bgGrad = ctx.createLinearGradient(0, 0, 1200, 630);
    bgGrad.addColorStop(0, '#060913');
    bgGrad.addColorStop(0.5, '#0b1124');
    bgGrad.addColorStop(1, '#080d1e');
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, 1200, 630);

    // Decorative Glow Orbs
    const orb1 = ctx.createRadialGradient(150, 150, 10, 150, 150, 400);
    orb1.addColorStop(0, 'rgba(0, 242, 254, 0.18)');
    orb1.addColorStop(1, 'rgba(0, 242, 254, 0)');
    ctx.fillStyle = orb1;
    ctx.fillRect(0, 0, 600, 600);

    const orb2 = ctx.createRadialGradient(1050, 480, 10, 1050, 480, 400);
    orb2.addColorStop(0, 'rgba(157, 78, 221, 0.2)');
    orb2.addColorStop(1, 'rgba(157, 78, 221, 0)');
    ctx.fillStyle = orb2;
    ctx.fillRect(600, 0, 600, 630);

    // Border Frame
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.12)';
    ctx.lineWidth = 4;
    ctx.strokeRect(30, 30, 1140, 570);

    // Header Logo & Branding
    const logoImg = new Image();
    logoImg.src = 'logo.png';
    
    const drawHeaderInfo = (hasLogo) => {
      const startX = hasLogo ? 145 : 70;
      ctx.fillStyle = '#00f2fe';
      ctx.font = '900 38px Outfit, sans-serif';
      ctx.fillText('S.NET SPEEDTEST', startX, 95);

      ctx.fillStyle = '#94a3b8';
      ctx.font = '500 18px Outfit, sans-serif';
      ctx.fillText('Client Bandwidth & Latency Verification Report', startX, 128);
    };

    if (logoImg.complete && logoImg.naturalWidth !== 0) {
      try { ctx.drawImage(logoImg, 70, 58, 60, 60); } catch(e) {}
      drawHeaderInfo(true);
    } else {
      drawHeaderInfo(false);
      logoImg.onload = () => {
        try { 
          ctx.drawImage(logoImg, 70, 58, 60, 60); 
          // clear header text area & redraw with offset
          ctx.fillStyle = '#080d1e';
          ctx.fillRect(70, 45, 600, 100);
          ctx.drawImage(logoImg, 70, 58, 60, 60);
          drawHeaderInfo(true);
        } catch(e) {}
      };
    }

    // Separator
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
    ctx.beginPath();
    ctx.moveTo(70, 160);
    ctx.lineTo(1130, 160);
    ctx.stroke();

    // Box Metrics: Download
    drawStatBox(ctx, 70, 200, 500, 210, 'DOWNLOAD SPEED', `${engine.results.download.toFixed(1)}`, 'Mbps', '#00f2fe');
    // Box Metrics: Upload
    drawStatBox(ctx, 630, 200, 500, 210, 'UPLOAD SPEED', `${engine.results.upload.toFixed(1)}`, 'Mbps', '#a855f7');

    // Bottom Stats: Ping & Jitter & Client
    ctx.fillStyle = 'rgba(255, 255, 255, 0.05)';
    ctx.fillRect(70, 440, 1060, 110);
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
    ctx.strokeRect(70, 440, 1060, 110);

    ctx.fillStyle = '#94a3b8';
    ctx.font = '700 15px Outfit, sans-serif';
    ctx.fillText('PING', 100, 475);
    ctx.fillText('JITTER', 260, 475);
    ctx.fillText('CLIENT ISP', 440, 475);
    ctx.fillText('SERVER NODE', 800, 475);

    ctx.font = '800 24px JetBrains Mono, monospace';
    ctx.fillStyle = '#f59e0b';
    ctx.fillText(`${engine.results.ping.toFixed(1)} ms`, 100, 515);

    ctx.fillStyle = '#10b981';
    ctx.fillText(`${engine.results.jitter.toFixed(1)} ms`, 260, 515);

    ctx.fillStyle = '#ffffff';
    ctx.font = '700 19px Outfit, sans-serif';
    ctx.fillText(`${clientInfo.isp || 'Client Network'}`, 440, 515);
    ctx.fillText(`${serverInfo.name || 'S.NET Node'}`, 800, 515);

    // Footer Timestamp
    ctx.fillStyle = '#64748b';
    ctx.font = '500 14px Outfit, sans-serif';
    ctx.fillText(`Tested at: ${new Date().toLocaleString()} | Powered by S.NET High-Speed Engine`, 70, 580);
  }

  function drawStatBox(ctx, x, y, w, h, label, val, unit, color) {
    ctx.fillStyle = 'rgba(14, 20, 38, 0.8)';
    ctx.fillRect(x, y, w, h);
    ctx.strokeStyle = color;
    ctx.lineWidth = 2;
    ctx.strokeRect(x, y, w, h);

    ctx.fillStyle = color;
    ctx.font = '700 18px Outfit, sans-serif';
    ctx.fillText(label, x + 30, y + 45);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 78px JetBrains Mono, monospace';
    ctx.fillText(val, x + 30, y + 145);

    ctx.fillStyle = '#94a3b8';
    ctx.font = '700 22px Outfit, sans-serif';
    ctx.fillText(unit, x + 30 + ctx.measureText(val).width + 16, y + 145);
  }

  // Toast Notification Utility
  function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    let icon = '⚡';
    if (type === 'success') icon = '✓';
    if (type === 'error') icon = '⚠';

    toast.innerHTML = `<span>${icon}</span> <span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(10px)';
      toast.style.transition = 'all 0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, 3500);
  }

  // Close modals when clicking backdrop
  document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        modal.classList.remove('open');
      }
    });
  });
});
