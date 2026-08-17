<?php
/**
 * S.NET Speedtest - Client IP & Server Info Endpoint
 * ==================================================
 * Mendeteksi IP publik Klien, ISP/Organisasi Klien, serta informasi node Server VPS.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$config = file_exists(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

// Fungsi deteksi IP Klien yang akurat melalui berbagai layer proxy / reverse proxy / Cloudflare
function getClientIp() {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',     // Cloudflare
        'HTTP_X_REAL_IP',            // Nginx reverse proxy
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',      // Proxy chain
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];

    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

$clientIp = getClientIp();

// Fungsi lookup detail ISP / GeoIP Klien
function getIpDetails($ip) {
    // Jika IP lokal / loopback
    if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0) {
        return [
            'ip' => $ip,
            'isp' => 'Localhost / Private Network',
            'org' => 'Private Subnet',
            'city' => 'Local Network',
            'region' => 'Local',
            'country' => 'Localhost',
            'countryCode' => 'LOC'
        ];
    }

    // Query GeoIP via endpoint ip-api.com dengan timeout singkat (1.5 detik)
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 1.5,
            'user_agent' => 'S.NET Speedtest'
        ]
    ]);
    
    $json = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,region,regionName,city,zip,lat,lon,timezone,isp,org,as,query", false, $ctx);
    
    if ($json) {
        $data = json_decode($json, true);
        if ($data && isset($data['status']) && $data['status'] === 'success') {
            return [
                'ip' => $ip,
                'isp' => $data['isp'] ?? $data['org'] ?? 'Internet Provider',
                'org' => $data['org'] ?? $data['as'] ?? '',
                'city' => $data['city'] ?? '',
                'region' => $data['regionName'] ?? '',
                'country' => $data['country'] ?? '',
                'countryCode' => $data['countryCode'] ?? ''
            ];
        }
    }

    return [
        'ip' => $ip,
        'isp' => 'Deteksi ISP Otomatis',
        'org' => '',
        'city' => '',
        'region' => '',
        'country' => '',
        'countryCode' => ''
    ];
}

$clientDetails = getIpDetails($clientIp);

// Deteksi info browser / OS Klien
$ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// Info Server VPS
$serverName = $config['server_name'] ?? 'S.NET VPS Node';
$serverLocation = $config['server_location'] ?? 'Jakarta, ID';
$serverCountry = $config['server_country'] ?? 'ID';
$providerName = $config['provider_name'] ?? 'S.NET Network';

// Server Load jika di Linux / VPS
$serverLoad = 'Normal';
if (function_exists('sys_getloadavg')) {
    $load = @sys_getloadavg();
    if ($load && isset($load[0])) {
        $serverLoad = round($load[0], 2);
    }
}

echo json_encode([
    'status' => 'success',
    'client' => [
        'ip' => $clientDetails['ip'],
        'isp' => $clientDetails['isp'],
        'org' => $clientDetails['org'],
        'city' => $clientDetails['city'],
        'country' => $clientDetails['country'],
        'country_code' => $clientDetails['countryCode'],
        'user_agent' => $ua
    ],
    'server' => [
        'name' => $serverName,
        'location' => $serverLocation,
        'country' => $serverCountry,
        'provider' => $providerName,
        'load' => $serverLoad,
        'php_version' => PHP_VERSION
    ],
    'config' => [
        'default_duration' => $config['default_duration'] ?? 15,
        'default_streams' => $config['default_streams'] ?? 4,
        'max_download_size_mb' => $config['max_download_size_mb'] ?? 200,
        'max_upload_size_mb' => $config['max_upload_size_mb'] ?? 100
    ]
]);
exit;
