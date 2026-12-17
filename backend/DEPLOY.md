# Deploying UPC Platform to production

Requirements: PHP 8.2+ (extensions: pdo_mysql, mbstring, intl, gd, fileinfo, openssl, zip), MySQL 8 / MariaDB 10.4+,
Composer 2, HTTPS (required for the PWA / service worker and secure cookies).

## 1. Upload & install

```bash
# on the server, in the project folder (NOT inside public_html — only /public must be web-reachable)
composer install --no-dev --optimize-autoloader
cp .env.production.example .env          # fill DB_*, APP_URL (https), MAIL_*, UPC_ADMIN_*
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force              # roles + first admin + website content + CRM lists (no demo data in production)
php artisan storage:link
php artisan optimize                     # config + routes + views + events cache
```

Permissions: `storage/` and `bootstrap/cache/` writable by the web server user.

### Web root
Point the domain's document root to **`public/`**.
On Hostinger shared hosting (no custom root): upload the project to `~/upc`, then make `~/public_html` contain
the contents of `upc/public` and edit `public_html/index.php` paths to `__DIR__.'/../upc/vendor/autoload.php'`
and `__DIR__.'/../upc/bootstrap/app.php'`. Run `php artisan storage:link` via SSH (or create the `storage` symlink manually).

## 2. Every new release

```bash
php artisan down --render="errors::503"
git pull                                  # or upload changed files
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan up
```

The service worker version is computed from the cached files, so changed CSS/JS/images are picked up
automatically on the next visit (users see "A new version is available"). Bump `APP_VERSION` to force it.

## 3. Checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` = real https URL
- [ ] First login with the admin printed by `db:seed` (or `UPC_ADMIN_PASSWORD`) → change password → create staff users & roles
- [ ] Clients: create client accounts in ERP ▸ Clients (portal access + password)
- [ ] Mail settings for future notifications
- [ ] Daily DB backup (`mysqldump`) + `storage/app/public/uploads` backup; JSON export is also available in ERP ▸ Settings
- [ ] `robots.txt` / `sitemap.xml` are generated automatically (ERP / portal are disallowed)
- [ ] Run `php artisan test` on a staging copy before each release (uses DB `upc_platform_test`)

## 4. What is protected

- ERP (`/erp`, guard `web`) and portal (`/portal`, guard `client`) use separate sessions; every API call is checked
  against the role's modules (`config/upc.php`) or scoped to the signed-in client.
- Private pages/APIs are sent `Cache-Control: no-store`; the service worker never caches them.
- Login and contact endpoints are rate-limited; uploads are type-checked (images, PDF, Office, DWG).
- Demo accounts/buttons are hidden and never seeded when `APP_ENV=production`.
