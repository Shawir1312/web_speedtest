<?php
/**
 * S.NET Speedtest - High Performance Download Stream Endpoint
 * ==========================================================
 * Menghantarkan aliran data biner acak (uncompressible) langsung dari VPS ke Browser Klien
 * dengan kecepatan penuh untuk menguji bandwidth Download klien secara presisi.
 */

// Konfigurasi performa & buffer PHP
@ini_set('memory_limit', '512M');
@ini_set('max_execution_time', '120');
@set_time_limit(120);

// Nonaktifkan seluruh layer kompresi & buffering
if (function_exists('apache_setenv')) {
    apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', 'Off');
while (@ob_end_clean()); // Bersihkan semua level output buffer

// Header penting untuk Nginx, Cloudflare, dan Browser
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Range, Cache-Control, X-Requested-With');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="speedtest_download.dat"');
header('Content-Transfer-Encoding: binary');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, s-maxage=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('X-Accel-Buffering: no'); // PENTING: Mencegah Nginx VPS mem-buffer output streaming

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Konfigurasi ukuran data yang diminta (dalam MB atau Bytes)
// Default 25 MB per stream request (klien dapat meminta custom size dari 1MB hingga 100MB)
$sizeMb = isset($_GET['size']) ? floatval($_GET['size']) : 25;
if ($sizeMb <= 0) $sizeMb = 25;
if ($sizeMb > 150) $sizeMb = 150; // Batas atas proteksi per koneksi

$totalBytes = (int)($sizeMb * 1024 * 1024);
header('Content-Length: ' . $totalBytes);

// Buat 1 chunk acak data biner berukuran 64 KB (65536 bytes) di RAM
// Menggunakan data pseudo-random / uncompressible agar tidak dikompres otomatis oleh jaringan perantara
$chunkSize = 64 * 1024; // 64 KB
$chunk = openssl_random_pseudo_bytes($chunkSize);
if ($chunk === false || strlen($chunk) < $chunkSize) {
    // Fallback jika openssl tidak tersedia
    $chunk = '';
    for ($i = 0; $i < $chunkSize; $i++) {
        $chunk .= chr(mt_rand(0, 255));
    }
}

$bytesSent = 0;
while ($bytesSent < $totalBytes) {
    if (connection_aborted() || connection_status() != CONNECTION_NORMAL) {
        break;
    }
    
    $remaining = $totalBytes - $bytesSent;
    if ($remaining < $chunkSize) {
        echo substr($chunk, 0, $remaining);
        $bytesSent += $remaining;
    } else {
        echo $chunk;
        $bytesSent += $chunkSize;
    }
    
    // Flush data ke socket jaringan
    @flush();
}

exit;
