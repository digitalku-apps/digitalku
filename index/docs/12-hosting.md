# 12 — Panduan hosting

## Ringkasan kebutuhan

| Hal | Rekomendasi |
|---|---|
| PHP | 8.4+, `memory_limit` ≥ 256M, `max_execution_time` ≥ 120 (update & backup) |
| Upload | `upload_max_filesize` dan `post_max_size` ≥ 20M (lebih besar bila banyak dokumen/foto) |
| Disk | ≥ 1 GB + ruang backup lokal |
| HTTPS | Wajib (login, 2FA, pembayaran) |
| Cron | Setiap menit |
| Database | MySQL/MariaDB untuk situs ramai; SQLite cukup untuk situs kecil |

Batas upload PHP juga dibaca aplikasi: berkas yang melebihi batas ditolak dengan pesan berisi batasnya.

## Shared hosting (cPanel / DirectAdmin)

1. Buat database + user di panel (MySQL Databases).
2. Unggah zip lewat File Manager, ekstrak di luar `public_html`, mis. `~/webdesa`.
3. Arahkan domain/subdomain ke `~/webdesa/public` (Domains → Document Root).
   Bila panel tidak mengizinkan, ekstrak langsung ke folder domain; `.htaccess` root memblokir berkas sensitif.
4. Pilih PHP 8.4 dan aktifkan ekstensi yang diminta (Select PHP Version).
5. Aktifkan SSL (AutoSSL / Let's Encrypt).
6. Buka `https://domain/install`.
7. Tambahkan cron (Cron Jobs, setiap menit):
   ```
   cd /home/USER/webdesa && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
   Path PHP CLI berbeda per hosting (`which php` atau dokumentasi hosting).

## VPS dengan Nginx + PHP-FPM

```nginx
server {
    listen 80;
    server_name desa.example.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name desa.example.id;
    root /var/www/webdesa/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/desa.example.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/desa.example.id/privkey.pem;

    client_max_body_size 25m;
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Izin berkas (pemilik = user PHP-FPM, mis. `www-data`):
```bash
chown -R www-data:www-data /var/www/webdesa
find /var/www/webdesa -type d -exec chmod 755 {} \;
find /var/www/webdesa -type f -exec chmod 644 {} \;
```
Agar self-update bisa mengganti file, user PHP-FPM harus bisa menulis seluruh folder aplikasi.

## Apache (VPS)

```apache
<VirtualHost *:443>
    ServerName desa.example.id
    DocumentRoot /var/www/webdesa/public
    <Directory /var/www/webdesa/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Aktifkan `mod_rewrite`. `public/.htaccess` bawaan Laravel sudah ada.

## Cron & antrean

```bash
# crontab -e -u www-data
* * * * * cd /var/www/webdesa && php artisan schedule:run >> /dev/null 2>&1
```

Antrean default `database`. Tanpa worker, scheduler memprosesnya tiap menit. Untuk situs ramai (banyak email,
sinkron Feeder, ekspor besar) pasang worker dengan Supervisor:

```ini
; /etc/supervisor/conf.d/webdesa-worker.conf
[program:webdesa-worker]
command=php /var/www/webdesa/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/www/webdesa/storage/logs/worker.log
```
`supervisorctl reread && supervisorctl update`. Setelah update aplikasi: `php artisan queue:restart`.

## Performa

- Aktifkan OPcache.
- `php artisan optimize` setelah instalasi/update (update otomatis membersihkan cache).
- `php artisan dk:theme:publish` agar aset theme dilayani langsung web server.
- Simpan media dan backup di S3/R2 bila disk kecil (Pengaturan → Penyimpanan).

## Docker

Belum ada image resmi. Pakai image PHP 8.4-FPM + Nginx dengan konfigurasi di atas; mount `storage/` dan `.env`
sebagai volume agar bertahan saat container diganti.
