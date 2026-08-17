# 🚀 S.NET Speedtest (Full PHP)

Aplikasi Web Speedtest mandiri (*Self-Hosted Speedtest Node*) berbasis **PHP murni** untuk menguji kecepatan dan latensi koneksi internet **Klien (Browser Pengguna)** secara langsung ke node server VPS Anda.

---

## 🌟 Fitur Unggulan

- **Uji Bandwidth Akurat Klien**:
  - **Latency (Ping)**: Round-trip time (RTT) koneksi Klien ke VPS secara real-time.
  - **Jitter**: Deviasi kestabilan latensi koneksi Klien.
  - **Download Speed**: Multi-stream chunk download streaming tanpa kompresi hingga kecepatan Gigabit+.
  - **Upload Speed**: Pengiriman payload streaming dari browser Klien ke VPS tanpa membebani disk server.
  - **Total Data Transferred**: Penghitungan total kuota data yang digunakan selama pengujian.
- **Desain UI/UX Cyber-Glassmorphism Ultra Modern**:
  - Tampilan *Dark Futuristic Space* dengan aksen glowing neon Cyan & Purple.
  - Speedometer Canvas 60 FPS dengan pergerakan jarum halus (*lerp physics*).
  - Waveform Live Chart yang menampilkan kurva kecepatan Download & Upload secara real-time.
  - Deteksi otomatis IP Publik Klien, ISP/Organisasi, dan informasi node server VPS.
- **Fitur Interaktif Tambahan**:
  - **Generator Kartu Hasil (Share Card)**: Export hasil pengujian ke gambar PNG resolusi tinggi siap dibagikan.
  - **Riwayat Pengujian (History)**: Tersimpan otomatis di server tanpa perlu konfigurasi database MySQL yang rumit.
  - **Pengaturan Fleksibel**: Pilihan durasi pengujian (10s, 15s, 30s) dan jumlah stream paralel (1, 4, 8 streams).
  - **Audio FX**: Efek suara sintetis futuristik via Web Audio API.

---

## 📁 Struktur Direktori

```
speedtest/
├── index.php             # Antarmuka web utama
├── .htaccess             # Konfigurasi Apache & optimasi streaming
├── api/
│   ├── config.php        # Konfigurasi nama server, lokasi, batas bandwidth
│   ├── ping.php          # Endpoint pengukur Latency & Jitter
│   ├── download.php      # Endpoint streaming download performa tinggi
│   ├── upload.php        # Endpoint penerima upload stream
│   ├── ipinfo.php        # Endpoint deteksi IP/ISP klien & info server
│   └── results.php       # Endpoint simpan & muat riwayat tes
├── assets/
│   ├── css/
│   │   └── style.css     # Stylesheet UI Glassmorphism
│   └── js/
│       ├── audio.js      # Web Audio FX generator
│       ├── gauge.js      # Canvas Tachometer 60 FPS
│       ├── charts.js     # Live waveform real-time chart
│       ├── speedtest-engine.js # Core Multi-Stream speedtest engine
│       └── app.js        # Logika aplikasi & koordinator modal
└── data/
    ├── .htaccess         # Proteksi akses direktori
    └── history.json      # File database riwayat tes
```

---

## ⚙️ Panduan Instalasi di VPS

### 1. Upload File ke Web Root VPS
Upload seluruh isi folder `speedtest/` ke direktori web server Anda (misalnya `/var/www/html/` atau `/home/user/public_html/`).

Pastikan folder `data/` memiliki izin tulis oleh PHP:
```bash
chmod -R 755 data/
chown -R www-data:www-data data/   # Untuk Ubuntu/Debian Nginx/Apache
```

---

### 2. Konfigurasi Server (PENTING untuk Akurasi Pengujian)

#### A. Jika Menggunakan NGINX
Tambahkan baris berikut ke konfigurasi server block Nginx Anda (`/etc/nginx/sites-available/default`):

```nginx
server {
    listen 80;
    server_name speedtest.domainanda.com;
    root /var/www/html;
    index index.php;

    # Naikkan batas upload body untuk pengujian Upload Speed tinggi
    client_max_body_size 150M;

    # Nonaktifkan buffer dan kompresi untuk endpoint speedtest
    location /api/download.php {
        gzip off;
        proxy_buffering off;
        fastcgi_buffering off;
        fastcgi_keep_conn on;
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock; # Sesuaikan versi PHP Anda
    }

    location /api/upload.php {
        client_body_buffer_size 1M;
        fastcgi_buffering off;
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }

    # Proteksi folder data
    location /data {
        deny all;
        return 404;
    }
}
```

#### B. Jika Menggunakan Apache
File `.htaccess` bawaan telah dikonfigurasi secara otomatis untuk menonaktifkan mod_deflate/gzip pada endpoint streaming. Cukup pastikan module `mod_headers` dan `mod_rewrite` aktif.

#### C. Jika Menggunakan Cloudflare
Pada dashboard Cloudflare:
1. Buka menu **Speed** > **Optimization**.
2. Buat **Configuration Rule** untuk menonaktifkan fitur **Auto Minify**, **Brotli**, dan **Rocket Loader** khusus untuk URL path `/api/*` agar pengukuran bandwidth streaming tidak terganggu oleh caching CDN.

---

### 3. Kustomisasi Nama & Lokasi Node VPS
Buka file `api/config.php` dan sesuaikan nama node serta lokasi server Anda:
```php
return [
    'app_name' => 'S.NET SPEEDTEST',
    'provider_name' => 'S.NET Network',
    'server_name' => 'S.NET Ultra Node #01',
    'server_location' => 'Jakarta, Indonesia',
    ...
];
```

---

## 🧪 Cara Pengujian Lokal (Development)

Untuk menguji langsung di komputer lokal:
```bash
php -S 127.0.0.1:8080
```
Buka browser di `http://127.0.0.1:8080/` dan klik tombol **MULAI**.
