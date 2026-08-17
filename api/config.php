<?php
/**
 * S.NET Speedtest - Server Configuration
 * =====================================
 * Konfigurasi node server speedtest S.NET
 */

return [
    // Branding
    'app_name' => 'S.NET SPEEDTEST',
    'app_tagline' => 'Next-Gen Ultra High Speed Bandwidth & Latency Analyzer',
    'provider_name' => 'S.NET Network',
    
    // Informasi Server VPS (Dapat diatur manual atau otomatis)
    'server_name' => 'S.NET Ultra Node #01',
    'server_location' => 'Jakarta, Indonesia',
    'server_country' => 'ID',
    'server_sponsor' => 'S.NET High Speed Backbone',
    
    // Konfigurasi Pengujian
    'max_download_size_mb' => 200,      // Maksimal chunk streaming per stream
    'max_upload_size_mb' => 100,        // Maksimal payload upload per stream
    'default_duration' => 15,           // Durasi standar tes download/upload (detik)
    'default_streams' => 4,             // Jumlah stream paralel default untuk akurasi maksimal
    
    // Keamanan & Penyimpanan
    'save_results' => true,             // Simpan riwayat tes ke data/history.json
    'history_file' => __DIR__ . '/../data/history.json',
    'allow_cors' => true,               // Izinkan CORS jika diakses dari domain berbeda
];
