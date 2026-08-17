<?php
/**
 * S.NET Speedtest - Test Results & History Endpoint
 * ==================================================
 * Menyimpan hasil pengujian, memuat riwayat, dan menyediakan data kartu shareable.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$config = file_exists(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];
$dataDir = __DIR__ . '/../data';
$historyFile = $dataDir . '/history.json';

// Buat direktori data jika belum ada
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
    // Tambahkan file index.html kosong & .htaccess untuk proteksi direktori
    @file_put_contents($dataDir . '/index.html', '');
    @file_put_contents($dataDir . '/.htaccess', 'Deny from all');
}

// Helper untuk membaca riwayat
function loadHistory($file) {
    if (!file_exists($file)) {
        return [];
    }
    $content = @file_get_contents($file);
    if (!$content) return [];
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

// Helper untuk menyimpan riwayat
function saveHistory($file, $data) {
    // Batasi maksimum 100 riwayat tes terakhir agar file tetap ringan
    if (count($data) > 100) {
        $data = array_slice($data, 0, 100);
    }
    return @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

// Mode 1: Cari hasil tes berdasarkan ID (untuk share link)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['id'])) {
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['id']);
    $history = loadHistory($historyFile);
    foreach ($history as $item) {
        if (isset($item['id']) && $item['id'] === $id) {
            echo json_encode([
                'status' => 'success',
                'result' => $item
            ]);
            exit;
        }
    }
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Hasil tes tidak ditemukan']);
    exit;
}

// Mode 2: Dapatkan daftar riwayat tes
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $history = loadHistory($historyFile);
    echo json_encode([
        'status' => 'success',
        'count' => count($history),
        'results' => array_slice($history, 0, 30) // Ambil 30 tes terakhir
    ]);
    exit;
}

// Mode 3: Simpan hasil pengujian baru
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    if (!$data || !isset($data['download'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Data hasil tes tidak valid']);
        exit;
    }

    $id = substr(md5(uniqid(mt_rand(), true)), 0, 10);
    $newResult = [
        'id' => $id,
        'timestamp' => time(),
        'date_formatted' => date('Y-m-d H:i:s'),
        'ping' => round((float)($data['ping'] ?? 0), 2),
        'jitter' => round((float)($data['jitter'] ?? 0), 2),
        'download' => round((float)($data['download'] ?? 0), 2),
        'upload' => round((float)($data['upload'] ?? 0), 2),
        'loaded_ping' => round((float)($data['loaded_ping'] ?? 0), 2),
        'data_transferred_mb' => round((float)($data['data_transferred_mb'] ?? 0), 2),
        'client_ip' => htmlspecialchars($data['client_ip'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'),
        'client_isp' => htmlspecialchars($data['client_isp'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'),
        'server_name' => htmlspecialchars($data['server_name'] ?? 'S.NET Server', ENT_QUOTES, 'UTF-8'),
        'streams' => (int)($data['streams'] ?? 4)
    ];

    $history = loadHistory($historyFile);
    array_unshift($history, $newResult);
    saveHistory($historyFile, $history);

    echo json_encode([
        'status' => 'success',
        'id' => $id,
        'result' => $newResult
    ]);
    exit;
}
