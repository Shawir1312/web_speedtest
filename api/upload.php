<?php
/**
 * S.NET Speedtest - High Performance Upload Endpoint
 * ===================================================
 * Menerima aliran data biner dari browser Klien ke VPS Server.
 * Menghitung jumlah total byte yang diterima secara streaming tanpa membebani disk/RAM VPS.
 */

// Konfigurasi PHP
@ini_set('memory_limit', '512M');
@ini_set('max_execution_time', '120');
@set_time_limit(120);

// Nonaktifkan buffering
if (function_exists('apache_setenv')) {
    apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', 'Off');
while (@ob_end_clean());

// Header CORS & Anti-Cache
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Content-Length, Range, Cache-Control, X-Requested-With');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

$startTime = microtime(true);
$bytesReceived = 0;

// Membaca stream input php://input secara langsung dan membuangnya dari memory
// Ini memungkinkan pengukuran bandwidth murni tanpa bottleneck I/O disk server
$inputHandle = @fopen('php://input', 'rb');
if ($inputHandle) {
    while (!feof($inputHandle)) {
        if (connection_aborted()) {
            break;
        }
        $chunk = fread($inputHandle, 64 * 1024); // 64 KB buffer per read
        if ($chunk === false) {
            break;
        }
        $bytesReceived += strlen($chunk);
    }
    @fclose($inputHandle);
}

// Jika upload dikirim melalui form multipart standar
if ($bytesReceived === 0 && !empty($_FILES)) {
    foreach ($_FILES as $file) {
        $bytesReceived += (int)$file['size'];
    }
}

$duration = microtime(true) - $startTime;
$mbReceived = round($bytesReceived / (1024 * 1024), 2);

echo json_encode([
    'status' => 'success',
    'bytes_received' => $bytesReceived,
    'mb_received' => $mbReceived,
    'duration_seconds' => round($duration, 4),
    'server' => 'S.NET Speedtest Node'
]);
exit;
