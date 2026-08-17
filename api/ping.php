<?php
/**
 * S.NET Speedtest - Ping & Latency Endpoint
 * ==========================================
 * Endpoint respons instan untuk mengukur RTT (Round Trip Time) Latency & Jitter
 * dari Browser Client ke VPS Server.
 */

// Nonaktifkan buffering output agar respon langsung terkirim
if (function_exists('apache_setenv')) {
    apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');

// Header CORS & Anti-Cache Mutlak
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Cache-Control, X-Requested-With');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, s-maxage=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Content-Type: application/json; charset=utf-8');

// Respon OPTIONS langsung
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS' || $_SERVER['REQUEST_METHOD'] === 'HEAD') {
    http_response_code(200);
    exit;
}

$clientTime = isset($_GET['t']) ? (float)$_GET['t'] : (isset($_POST['t']) ? (float)$_POST['t'] : 0);
$serverMicrotime = microtime(true) * 1000; // ms

echo json_encode([
    'status' => 'pong',
    'server_time' => $serverMicrotime,
    'client_time' => $clientTime,
    'server' => 'S.NET Speedtest Node'
]);
exit;
