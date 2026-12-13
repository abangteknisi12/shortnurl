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
tests/                Unit test PHPUnit
deploy/nginx/         Contoh server block Nginx
deploy/mysql/         Tuning MySQL untuk VPS kecil
deploy/remote-*.sh    Wrapper & langkah deploy di VPS
.github/workflows/    Pipeline CI/CD GitHub Actions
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

## Testing

```bash
composer install
composer test
```

Test berada di `tests/` (PHPUnit 12) dan mencakup loader `.env`, pembentukan DSN,
serta pembungkusan error koneksi database.

## CI/CD (GitHub Actions)

Pipeline ada di `.github/workflows/ci-cd.yml`:

1. **Test** di runner `ubuntu-latest`: PHP 8.5, `composer validate`, `composer install`,
   lint semua file PHP, PHPUnit, dan `composer audit`.
2. **Deploy** hanya berjalan untuk push/`workflow_dispatch` di `main` setelah test hijau.
   Runner SSH ke VPS dan mengirim perintah `deploy <commit-sha>`.
3. Deploy key di VPS dibatasi dengan *forced command* ke `/usr/local/sbin/shortnurl-deploy`.
   Script mem-fast-forward commit tersebut, lalu menjalankan `deploy/remote-deploy.sh`:
   lint, `composer install --no-dev`, schema idempoten, cek koneksi DB, reload PHP-FPM,
   dan smoke test HTTP.
4. Log deploy ditulis ke `storage/logs/deploy.log`.

Secret repository yang dibutuhkan:

| Secret | Isi |
| --- | --- |
| `DEPLOY_SSH_KEY` | Private key ed25519 khusus deploy |
| `DEPLOY_KNOWN_HOSTS` | Output `ssh-keyscan` untuk host VPS |
| `DEPLOY_HOST` | IP/hostname VPS |
| `DEPLOY_PORT` | Port SSH |
| `DEPLOY_USER` | User SSH |

Jika `deploy/remote-deploy-wrapper.sh` berubah, pasang ulang di VPS:

```bash
sudo install -m 755 deploy/remote-deploy-wrapper.sh /usr/local/sbin/shortnurl-deploy
```

Deploy manual dari VPS: `sudo bash deploy/remote-deploy.sh`.
Rollback dilakukan dengan `git revert <commit>` lalu push ke `main`, sehingga tetap
melewati test dan pipeline deploy yang sama.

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
