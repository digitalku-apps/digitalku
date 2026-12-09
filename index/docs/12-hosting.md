# 12 — Hosting guide

## Requirements summary

| Item | Recommendation |
|---|---|
| PHP | 8.4+, `memory_limit` ≥ 256M, `max_execution_time` ≥ 120 (update & backup) |
| Upload | `upload_max_filesize` and `post_max_size` ≥ 20M (larger if there are many documents/photos) |
| Disk | ≥ 1 GB + room for local backups |
| HTTPS | Required (login, 2FA, payments) |
| Cron | Every minute |
| Database | MySQL/MariaDB for busy sites; SQLite is enough for small sites |

The PHP upload limits are also read by the application: a file exceeding the limit is rejected with a message stating the limit.

## Shared hosting (cPanel / DirectAdmin)

1. Create a database + user in the panel (MySQL Databases).
2. Upload the zip with File Manager and extract it outside `public_html`, e.g. `~/webdesa`.
3. Point the domain/subdomain to `~/webdesa/public` (Domains → Document Root).
   If the panel does not allow it, extract straight into the domain folder; the root `.htaccess` blocks sensitive files.
4. Choose PHP 8.4 and enable the requested extensions (Select PHP Version).
5. Enable SSL (AutoSSL / Let's Encrypt).
6. Open `https://domain/install`.
7. Add the cron job (Cron Jobs, every minute):
   ```
   cd /home/USER/webdesa && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
   The PHP CLI path differs per host (`which php` or the host's documentation).

## VPS with Nginx + PHP-FPM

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

File permissions (owner = the PHP-FPM user, e.g. `www-data`):
```bash
chown -R www-data:www-data /var/www/webdesa
find /var/www/webdesa -type d -exec chmod 755 {} \;
find /var/www/webdesa -type f -exec chmod 644 {} \;
```
For self-update to replace files, the PHP-FPM user must be able to write the whole application folder.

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
Enable `mod_rewrite`. Laravel's default `public/.htaccess` is already there.

## Cron & queue

```bash
# crontab -e -u www-data
* * * * * cd /var/www/webdesa && php artisan schedule:run >> /dev/null 2>&1
```

The default queue is `database`. Without a worker, the scheduler processes it every minute. For busy sites (lots of email,
Feeder sync, large exports) install a worker with Supervisor:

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
`supervisorctl reread && supervisorctl update`. After an application update: `php artisan queue:restart`.

## Performance

- Enable OPcache.
- `php artisan optimize` after installation/update (updates clear the cache automatically).
- `php artisan dk:theme:publish` so theme assets are served directly by the web server.
- Keep media and backups on S3/R2 if the disk is small (Settings → Storage).

## Docker

There is no official image yet. Use a PHP 8.4-FPM + Nginx image with the configuration above; mount `storage/` and `.env`
as volumes so they survive container replacement.
