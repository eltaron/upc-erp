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
php artisan db:seed --force              # production: roles + env admin + SaaS plans/tenant ONLY (demo/CRM/site data needs SEED_DEMO_DATA=true — never for a customer tenant)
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
# 1) Pre-migration backup (keep off-server, test restores regularly)
mysqldump -u "$DB_USERNAME" -p "$DB_DATABASE" > backup-$(date +%F-%H%M).sql
tar czf storage-backup-$(date +%F).tgz storage/app

php artisan down --render="errors::503"
git pull                                  # or upload changed files
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan up
```

Rollback: `php artisan down`, restore the previous code (`git checkout <prev>`),
restore the DB dump if a migration was destructive (`mysql … < backup-….sql`),
`php artisan optimize:clear && php artisan optimize`, `php artisan up`.
Never roll back code alone across a destructive migration.

The service worker version is computed from the cached files, so changed CSS/JS/images are picked up
automatically on the next visit (users see "A new version is available"). Bump `APP_VERSION` to force it.

### Scheduler + queue (required)

```cron
* * * * * cd /path/to/upc && php artisan schedule:run >> /dev/null 2>&1
```
Without this cron the daily SaaS billing cycle never runs. Queue connection is
`database` by default in production — run a worker under Supervisor/systemd:
`php artisan queue:work --tries=3 --timeout=90` (restart on deploy:
`php artisan queue:restart`). Redis is preferred at scale: set
`CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`.

### PHP / web server tuning
- OPcache enabled (`opcache.enable=1`, `opcache.validate_timestamps=0` in
  production — reload PHP-FPM on deploy), `memory_limit` ≥ 256M.
- gzip/brotli for HTML/JSON/CSS/JS; long cache headers for versioned assets.
- `.env` permissions `chmod 600`; back up `APP_KEY` securely (encrypted backups
  and 2FA secrets depend on it).

## 3. Checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` = real https URL
- [ ] First login with the admin printed by `db:seed` (or `UPC_ADMIN_PASSWORD`) → change password → create staff users & roles
- [ ] Clients: create client accounts in ERP ▸ Clients (portal access + password)
- [ ] Mail settings for future notifications
- [ ] Daily DB backup (`mysqldump`) + `storage/app` backup (private uploads live in `storage/app/private`); encrypted JSON export: Platform Admin ▸ System (password re-auth required)
- [ ] Scheduler cron + queue worker running (billing cycle depends on them)
- [ ] Rotate all seeded passwords; enable TOTP 2FA for platform admins (`/erp/2fa/setup`)
- [ ] `SEED_DEMO_DATA` unset/false in production; `composer audit` clean
- [ ] `robots.txt` / `sitemap.xml` are generated automatically (ERP / portal are disallowed)
- [ ] Run `php artisan test` on a staging copy before each release (uses DB `upc_platform_test`)

## 4. What is protected

- ERP (`/erp`, guard `web`) and portal (`/portal`, guard `client`) use separate sessions; every API call is checked
  against the role's modules (`config/upc.php`) or scoped to the signed-in client.
- Private pages/APIs are sent `Cache-Control: no-store`; the service worker never caches them.
- Login is rate-limited per account+IP; optional TOTP 2FA for staff/platform admins; client password reset by email.
- Uploads are MIME-sniffed, size-capped and private by default (authenticated, tenant-scoped download); only CMS/public-content uploads are public.
- System tools (backup/reset/cache/impersonate) are platform-admin only, POST + password re-auth + confirmation, audit-logged; backups are encrypted.
- Demo accounts/buttons are hidden and never seeded when `APP_ENV=production`.
