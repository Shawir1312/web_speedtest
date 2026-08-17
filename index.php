<?php
/**
 * S.NET Speedtest - Main Application Interface
 * ============================================
 * Web Speedtest berbasis PHP murni untuk menguji bandwidth dan latency
 * Klien (Browser) langsung ke node Server VPS.
 */

$config = file_exists(__DIR__ . '/api/config.php') ? require __DIR__ . '/api/config.php' : [
    'app_name' => 'S.NET SPEEDTEST',
    'app_tagline' => 'Next-Gen Ultra High Speed Bandwidth & Latency Analyzer',
    'server_name' => 'S.NET VPS Node',
    'server_location' => 'Jakarta, Indonesia'
];

$pageTitle = htmlspecialchars($config['app_name'] ?? 'S.NET SPEEDTEST');
$tagline = htmlspecialchars($config['app_tagline'] ?? 'Speedtest');
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <meta name="description" content="Uji kecepatan koneksi internet Anda secara akurat (Ping, Jitter, Download, Upload) langsung ke node server S.NET.">
  <meta name="theme-color" content="#f1f5f9" id="metaThemeColor">
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="apple-touch-icon" href="logo.png">
  
  <!-- Script deteksi tema tersimpan sebelum render -->
  <script>
    (function() {
      const savedTheme = localStorage.getItem('snet_theme') || 'light';
      document.documentElement.setAttribute('data-theme', savedTheme);
      const meta = document.getElementById('metaThemeColor');
      if (meta) meta.setAttribute('content', savedTheme === 'dark' ? '#070913' : '#f1f5f9');
    })();
  </script>

  <!-- CSS Stylesheet dengan cache buster -->
  <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
  <!-- Cyber Background Elements -->
  <div class="bg-grid"></div>
  <div class="ambient-glow ambient-glow-1"></div>
  <div class="ambient-glow ambient-glow-2"></div>

  <div class="app-container">
    <!-- Navigation Bar -->
    <header class="navbar">
      <a href="index.php" class="brand">
        <img src="logo.png?v=<?= time() ?>" alt="S.NET SPEEDTEST" class="brand-img-logo">
        <span class="brand-badge">SPEEDTEST</span>
      </a>

      <div class="nav-actions">
        <!-- Theme Toggle Button (Light/Dark Mode) -->
        <button id="btnThemeToggle" class="btn-icon" title="Ubah Mode Cerah/Gelap" aria-label="Mode Tema">
          <svg id="themeIconSun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
            <circle cx="12" cy="12" r="5"></circle>
            <line x1="12" y1="1" x2="12" y2="3"></line>
            <line x1="12" y1="21" x2="12" y2="23"></line>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
            <line x1="1" y1="12" x2="3" y2="12"></line>
            <line x1="21" y1="12" x2="23" y2="12"></line>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
          </svg>
          <svg id="themeIconMoon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
          </svg>
        </button>

        <button id="btnHistory" class="btn-icon" title="Riwayat Tes" aria-label="Riwayat Tes">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
        </button>

        <button id="btnSettings" class="btn-icon" title="Pengaturan Tes" aria-label="Pengaturan">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
          </svg>
        </button>
      </div>
    </header>

    <!-- Top 4-Metrics Bar (Pasti Horizontal 4 Kolom Rapi di Atas Gauge) -->
    <section class="top-metrics-header" id="topMetricsHeader" style="display: flex; flex-direction: row; justify-content: space-between; gap: 6px; width: 100%; margin-bottom: 1rem;">
      <div class="top-metric-box top-ping" id="topPingBox" style="flex: 1 1 0; min-width: 0;">
        <div class="top-metric-label">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
          <span>PING</span>
        </div>
        <div class="top-metric-val"><span id="pingValue">--</span> <small>ms</small></div>
      </div>

      <div class="top-metric-box top-jitter" id="topJitterBox" style="flex: 1 1 0; min-width: 0;">
        <div class="top-metric-label">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 12h4l3 8 4-16 3 8h4"></path></svg>
          <span>JITTER</span>
        </div>
        <div class="top-metric-val"><span id="jitterValue">--</span> <small>ms</small></div>
      </div>

      <div class="top-metric-box top-download" id="topDownloadBox" style="flex: 1 1 0; min-width: 0;">
        <div class="top-metric-label">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
          <span>UNDUHAN</span>
        </div>
        <div class="top-metric-val"><span id="downloadValue">--</span> <small>Mbps</small></div>
      </div>

      <div class="top-metric-box top-upload" id="topUploadBox" style="flex: 1 1 0; min-width: 0;">
        <div class="top-metric-label">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
          <span>UNGGAHAN</span>
        </div>
        <div class="top-metric-val"><span id="uploadValue">--</span> <small>Mbps</small></div>
      </div>
    </section>

    <!-- Main Speedtest Arena -->
    <main class="speedtest-arena">
      <!-- Speedometer Canvas Area -->
      <div class="gauge-wrapper">
        <canvas id="gaugeCanvas"></canvas>

        <!-- Start Button Overlay -->
        <div class="start-btn-container" id="btnStartContainer">
          <div class="start-pulse"></div>
          <button id="btnStart" class="btn-start" aria-label="Mulai Tes Kecepatan">
            <span>MULAI</span>
            <span class="btn-start-sub">SPEEDTEST</span>
          </button>
        </div>

        <!-- Center Digital Counter Display during test -->
        <div class="gauge-center-content" id="gaugeCenterContent" style="display: none;">
          <div class="test-phase-label" id="testPhaseLabel">SIAP</div>
          <div class="current-speed-value" id="currentSpeedValue">0</div>
          <div class="current-speed-unit" id="currentSpeedUnit">Mbps</div>
        </div>
      </div>
    </main>

    <!-- Post Test Action Buttons -->
    <section class="post-test-actions" id="postTestActions">
      <button id="btnRestart" class="btn-action-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="1 4 1 10 7 10"></polyline>
          <polyline points="23 20 23 14 17 14"></polyline>
          <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
        </svg>
        <span>Uji Ulang</span>
      </button>

      <button id="btnShare" class="btn-action-secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="18" cy="5" r="3"></circle>
          <circle cx="6" cy="12" r="3"></circle>
          <circle cx="18" cy="19" r="3"></circle>
          <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
          <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
        </svg>
        <span>Bagikan Hasil</span>
      </button>
    </section>

    <!-- Compact Telemetry Information (Client & Server Node Ringkas di Bawah Gauge) -->
    <section class="compact-info-wrapper">
      <!-- Client Row -->
      <div class="compact-info-row">
        <div class="compact-info-icon icon-user">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        </div>
        <div class="compact-info-content">
          <div class="compact-info-main" id="clientIspText">Mendeteksi ISP Klien...</div>
          <div class="compact-info-sub"><span id="clientIpText">Memeriksa IP</span> &bull; <span id="clientLocText">Lokasi Klien</span></div>
        </div>
      </div>

      <!-- Server Row -->
      <div class="compact-info-row">
        <div class="compact-info-icon icon-server">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        </div>
        <div class="compact-info-content">
          <div class="compact-info-main" id="serverNameText"><?= htmlspecialchars($config['server_name'] ?? 'S.NET Node') ?></div>
          <div class="compact-info-sub"><?= htmlspecialchars($config['server_location'] ?? 'Jakarta, ID') ?> &bull; <span id="serverProviderText"><?= htmlspecialchars($config['provider_name'] ?? 'S.NET') ?></span></div>
        </div>
      </div>
    </section>

    <!-- Real-time Live Waveform Chart -->
    <section class="chart-section">
      <div class="chart-header">
        <div class="chart-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
          </svg>
          <span>Live Speed Waveform</span>
        </div>
        <div class="chart-legend">
          <div class="legend-item">
            <div class="legend-color legend-download"></div>
            <span>Download</span>
          </div>
          <div class="legend-item">
            <div class="legend-color legend-upload"></div>
            <span>Upload</span>
          </div>
        </div>
      </div>
      <div class="chart-canvas-container">
        <canvas id="speedChartCanvas"></canvas>
      </div>
    </section>

    <!-- Sub Metrics Bar -->
    <section class="sub-metrics-bar">
      <div class="sub-metric-item">
        <span class="sub-metric-name">Total Data Digunakan</span>
        <span class="sub-metric-val" id="dataUsedValue">0.0 MB</span>
      </div>
      <div class="sub-metric-item">
        <span class="sub-metric-name">Koneksi Stream Paralel</span>
        <span class="sub-metric-val" id="streamCountValue">4 Streams</span>
      </div>
      <div class="sub-metric-item">
        <span class="sub-metric-name">Protokol Jaringan</span>
        <span class="sub-metric-val">HTTP/2 Chunked</span>
      </div>
    </section>

    <!-- Post Test Action Buttons -->
    <section class="post-test-actions" id="postTestActions">
      <button id="btnRestart" class="btn-action-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="1 4 1 10 7 10"></polyline>
          <polyline points="23 20 23 14 17 14"></polyline>
          <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
        </svg>
        <span>Uji Ulang</span>
      </button>

      <button id="btnShare" class="btn-action-secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="18" cy="5" r="3"></circle>
          <circle cx="6" cy="12" r="3"></circle>
          <circle cx="18" cy="19" r="3"></circle>
          <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
          <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
        </svg>
        <span>Bagikan Hasil</span>
      </button>
    </section>

    <!-- Footer -->
    <footer class="app-footer">
      <p>&copy; <?= date('Y') ?> <strong><?= htmlspecialchars($config['app_name'] ?? 'S.NET SPEEDTEST') ?></strong>. Built for high-precision client speed testing.</p>
    </footer>
  </div>

  <!-- MODAL: Pengaturan Tes -->
  <div class="modal-backdrop" id="modalSettings">
    <div class="modal-container">
      <div class="modal-header">
        <h3 class="modal-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
          Pengaturan Pengujian
        </h3>
        <button class="modal-close" id="closeSettings">&times;</button>
      </div>
      <div class="modal-body">
        <div class="setting-row">
          <div class="setting-info">
            <h4>Durasi Pengujian</h4>
            <p>Lama waktu pengujian unduh dan unggah</p>
          </div>
          <select id="selectDuration" class="select-control">
            <option value="10">Cepat (10 Detik)</option>
            <option value="15" selected>Standar (15 Detik)</option>
            <option value="30">Penuh (30 Detik)</option>
          </select>
        </div>

        <div class="setting-row">
          <div class="setting-info">
            <h4>Koneksi Paralel (Streams)</h4>
            <p>Jumlah stream data simultan untuk akurasi maksimal</p>
          </div>
          <select id="selectStreams" class="select-control">
            <option value="1">Single Stream (1 Koneksi)</option>
            <option value="4" selected>Multi Stream (4 Koneksi)</option>
            <option value="8">Maximum (8 Koneksi)</option>
          </select>
        </div>

        <div class="setting-row">
          <div class="setting-info">
            <h4>Efek Audio Futuristik</h4>
            <p>Suara beeps saat pengujian berlangsung</p>
          </div>
          <input type="checkbox" id="toggleSound" checked style="accent-color: var(--primary-cyan); transform: scale(1.2); cursor: pointer;">
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: Riwayat Tes -->
  <div class="modal-backdrop" id="modalHistory">
    <div class="modal-container" style="max-width: 720px;">
      <div class="modal-header">
        <h3 class="modal-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          Riwayat Pengujian Terakhir
        </h3>
        <button class="modal-close" id="closeHistory">&times;</button>
      </div>
      <div class="modal-body">
        <div class="history-table-container">
          <table class="history-table">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Ping</th>
                <th>Jitter</th>
                <th>Download</th>
                <th>Upload</th>
              </tr>
            </thead>
            <tbody id="historyListBody">
              <tr>
                <td colspan="5" style="text-align: center; padding: 20px;">Memuat data...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: Bagikan Hasil -->
  <div class="modal-backdrop" id="modalShare">
    <div class="modal-container" style="max-width: 680px;">
      <div class="modal-header">
        <h3 class="modal-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
          Bagikan Kartu Hasil Speedtest
        </h3>
        <button class="modal-close" id="closeShare">&times;</button>
      </div>
      <div class="modal-body">
        <div class="share-card-canvas-wrap">
          <canvas id="shareCardCanvas"></canvas>
        </div>

        <div class="share-link-input-group" style="margin-bottom: 1rem;">
          <input type="text" id="shareLinkInput" class="share-link-input" readonly>
          <button id="btnCopyLink" class="btn-action-primary" style="padding: 8px 16px;">Salin Link</button>
        </div>

        <button id="btnDownloadImage" class="btn-action-secondary" style="width: 100%; justify-content: center;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
          Unduh Gambar Kartu Hasil (PNG)
        </button>
      </div>
    </div>
  </div>

  <!-- Toast Notification Container -->
  <div class="toast-container" id="toastContainer"></div>

  <!-- JavaScript Modules dengan cache buster -->
  <script src="assets/js/audio.js?v=<?= time() ?>"></script>
  <script src="assets/js/gauge.js?v=<?= time() ?>"></script>
  <script src="assets/js/charts.js?v=<?= time() ?>"></script>
  <script src="assets/js/speedtest-engine.js?v=<?= time() ?>"></script>
  <script src="assets/js/app.js?v=<?= time() ?>"></script>
</body>
</html>
