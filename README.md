# ShortnURL

Aplikasi URL shortener berbasis **PHP 8.5 (native)** dan **MySQL 8.4** di Ubuntu 26.04, disajikan melalui **Nginx + PHP-FPM**.

## Struktur

```
app/                  Kode aplikasi (PSR-4: App\)
  Support/Env.php     Loader .env sederhana
  Database.php        Koneksi PDO MySQL (prepared statements)
config/app.php        Konfigurasi aplikasi
database/schema.sql   Skema tabel urls & url_clicks
public/index.php      Front controller + halaman status setup
deploy/nginx/         Contoh server block Nginx
deploy/mysql/         Tuning MySQL untuk VPS kecil
```

## Environment

| Komponen | Versi |
| --- | --- |
| PHP | 8.5 (`php8.5-fpm`) |
| MySQL | 8.4 |
| Nginx | 1.28 |
| Composer | 2.x |

## Setup lokal

```bash
composer install
cp .env.example .env        # lalu isi DB_PASSWORD
mysql -u shortnurl -p shortnurl < database/schema.sql
php -S 127.0.0.1:8080 -t public
```

Buka <http://127.0.0.1:8080> untuk melihat status PHP, ekstensi, dan koneksi MySQL.

## Deployment (Nginx)

```bash
ln -s /etc/nginx/sites-available/shortnurl /etc/nginx/sites-enabled/shortnurl
nginx -t
systemctl reload nginx
```

## Tuning MySQL (VPS kecil)

Untuk VPS dengan RAM <= 1 GB, `performance_schema` dan X Plugin dimatikan agar
MySQL lebih hemat memori:

```bash
cp deploy/mysql/99-shortnurl.cnf /etc/mysql/mysql.conf.d/
systemctl restart mysql
```

## Keamanan

- Kredensial hanya disimpan di `.env` (tidak di-commit).
- Semua query database wajib memakai PDO prepared statement.
- Output HTML wajib di-escape (`htmlspecialchars`) untuk mencegah XSS.
