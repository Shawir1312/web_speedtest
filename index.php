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
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= $pageTitle ?> - Tes Kecepatan Internet Klien</title>
  
  <meta name="description" content="Uji kecepatan koneksi internet Anda secara akurat (Ping, Jitter, Download, Upload) langsung ke node server S.NET.">
  <meta name="theme-color" content="#070913">
  
  <!-- CSS Stylesheet -->
  <link rel="stylesheet" href="assets/css/style.css">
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
        <div class="brand-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
          </svg>
        </div>
        <div class="brand-text">
          <h1>S.NET <span class="brand-badge">SPEEDTEST</span></h1>
          <p><?= $tagline ?></p>
        </div>
      </a>

      <div class="nav-actions">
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

    <!-- Telemetry Information (Client & Server Node) -->
    <section class="telemetry-bar">
      <!-- Client Info -->
      <div class="telemetry-card telemetry-client">
        <div class="telemetry-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
            <line x1="8" y1="21" x2="16" y2="21"></line>
            <line x1="12" y1="17" x2="12" y2="21"></line>
          </svg>
        </div>
        <div class="telemetry-details">
          <div class="telemetry-top">
            <span class="telemetry-badge-label">KLIEN ANDA</span>
            <span class="telemetry-pill" id="clientIpText">Memeriksa IP...</span>
          </div>
          <div class="telemetry-value" id="clientIspText">Mendeteksi ISP...</div>
          <div class="telemetry-sub" id="clientLocText">Menghubungkan ke node...</div>
        </div>
      </div>

      <!-- Server VPS Node Info -->
      <div class="telemetry-card telemetry-server">
        <div class="telemetry-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect>
            <rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect>
            <line x1="6" y1="6" x2="6.01" y2="6"></line>
            <line x1="6" y1="18" x2="6.01" y2="18"></line>
          </svg>
        </div>
        <div class="telemetry-details">
          <div class="telemetry-top">
            <span class="telemetry-badge-label"><span class="status-dot"></span> NODE VPS</span>
            <span class="telemetry-pill pill-purple" id="serverProviderText"><?= htmlspecialchars($config['provider_name'] ?? 'S.NET') ?></span>
          </div>
          <div class="telemetry-value" id="serverNameText"><?= htmlspecialchars($config['server_name'] ?? 'S.NET Node') ?></div>
          <div class="telemetry-sub" id="serverLocText"><?= htmlspecialchars($config['server_location'] ?? 'Jakarta, ID') ?></div>
        </div>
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
          <div class="gauge-summary-pill" id="gaugeSummaryPill" style="display: none;">
            <span class="pill-dl" id="pillDl">↓ 0.0 Mbps</span>
            <span class="pill-divider">•</span>
            <span class="pill-ul" id="pillUl">↑ 0.0 Mbps</span>
          </div>
        </div>
      </div>
    </main>

    <!-- Live Primary Metrics Grid -->
    <section class="metrics-grid">
      <!-- Ping Card -->
      <div class="metric-card ping-card" id="pingCard">
        <div class="metric-header">
          <div class="metric-title-group">
            <div class="metric-icon ping-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
              </svg>
            </div>
            <span class="metric-name">Latency</span>
          </div>
          <span class="metric-badge">IDLE</span>
        </div>
        <div class="metric-value-container">
          <span class="metric-number" id="pingValue">--</span>
          <span class="metric-unit">ms</span>
        </div>
        <div class="metric-footer">
          <span>Respon RTT Klien-Server</span>
          <span>Ping</span>
        </div>
      </div>

      <!-- Jitter Card -->
      <div class="metric-card jitter-card" id="jitterCard">
        <div class="metric-header">
          <div class="metric-title-group">
            <div class="metric-icon jitter-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 12h4l3 8 4-16 3 8h4"></path>
              </svg>
            </div>
            <span class="metric-name">Jitter</span>
          </div>
          <span class="metric-badge">STABILITY</span>
        </div>
        <div class="metric-value-container">
          <span class="metric-number" id="jitterValue">--</span>
          <span class="metric-unit">ms</span>
        </div>
        <div class="metric-footer">
          <span>Variasi Deviasi Ping</span>
          <span>Jitter</span>
        </div>
      </div>

      <!-- Download Card -->
      <div class="metric-card download-card" id="downloadCard">
        <div class="metric-header">
          <div class="metric-title-group">
            <div class="metric-icon download-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
              </svg>
            </div>
            <span class="metric-name">Download</span>
          </div>
          <span class="metric-badge">BANDWIDTH</span>
        </div>
        <div class="metric-value-container">
          <span class="metric-number" id="downloadValue">--</span>
          <span class="metric-unit">Mbps</span>
        </div>
        <div class="metric-footer">
          <span>Kecepatan Unduh Klien</span>
          <span>Peak</span>
        </div>
      </div>

      <!-- Upload Card -->
      <div class="metric-card upload-card" id="uploadCard">
        <div class="metric-header">
          <div class="metric-title-group">
            <div class="metric-icon upload-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <span class="metric-name">Upload</span>
          </div>
          <span class="metric-badge">BANDWIDTH</span>
        </div>
        <div class="metric-value-container">
          <span class="metric-number" id="uploadValue">--</span>
          <span class="metric-unit">Mbps</span>
        </div>
        <div class="metric-footer">
          <span>Kecepatan Unggah Klien</span>
          <span>Peak</span>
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

  <!-- JavaScript Modules -->
  <script src="assets/js/audio.js"></script>
  <script src="assets/js/gauge.js"></script>
  <script src="assets/js/charts.js"></script>
  <script src="assets/js/speedtest-engine.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
