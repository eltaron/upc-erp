# UPC Platform — Laravel backend

One Laravel 12 application for the whole project:

| Area | URL | Guard | Views |
|---|---|---|---|
| Public website | `/`, `/about`, `/services`, `/projects`, `/projects/{slug}`, `/credentials`, `/clients`, `/contact` | — | `resources/views/site/pages` |
| Client portal | `/portal/…` | `client` (table `clients`) | `resources/views/portal/pages` |
| ERP + CRM + CMS | `/erp/…` | `web` (table `users` + `roles`) | `resources/views/erp/pages` |
| Personal profiles | `/eng-nour` | — | `resources/views/profiles` |

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate   # DB: MySQL/MariaDB `upc_platform`
php artisan migrate:fresh --seed                    # real data (brochure + Excel CRM) + demo ERP data
php artisan storage:link
php artisan serve --port=8010
```

Demo accounts: `admin@ultra-progress.com / admin123` (ERP, also `pm@`, `sales@`, `finance@`, `hr@`, `site@` (site engineer), `web@`, `worker@` (site worker) …),
client portal `client@bunat.sa / client123`. **Change passwords before going live.**

## How it is organised (no duplication)

- **One view per page for both languages.** Arabic/English come from `tr('عربي','English')` (views),
  `UPC.tr()` / `data-en` (browser) and JSON `{ar,en}` columns (spatie/laravel-translatable). Language is a
  session/cookie (`/lang/{ar|en}`), not a URL copy.
- **One design system:** `public/assets/css/style.css` (website) and `app.css` (ERP/portal) share the same tokens.
- **One data layer for the UI:** pages talk to `UPC.store` (`public/assets/js/core.js`). Laravel injects
  `window.UPC_BOOT` (`App\Support\Boot`) and the store reads/writes MySQL through:
  - `GET|POST /erp/api/{resource}`, `PUT|DELETE /erp/api/{resource}/{id}` → `Erp\ResourceApiController`
  - `/portal/api/{resource}` → `Portal\PortalApiController` (every query scoped to the signed-in client)
- **One registry maps UI collections to tables:** `app/Erp/Registry.php` (model, permission module, field
  renames, lookups, nested children). `app/Erp/ResourceMapper.php` converts rows ↔ UI records; unknown UI
  fields are kept in each table's `meta` JSON column. Website/company settings → `app/Erp/SettingsBridge.php`.
- **One navigation/permission source:** `config/upc.php` (`erp_nav`, `portal_nav`, `read_groups`). A role's
  `modules` list decides menu items, page access (`PageController`) and API access.
- **Seed data lives once:** `database/data/*.json` → seeders (`AccessSeeder`, `SiteContentSeeder`, `CrmSeeder`,
  `ErpDemoSeeder` – the last one is skipped in production).
- **Uploads:** image fields send data-URLs; the mapper stores them in `storage/app/public/uploads/…`.

## PWA

`/manifest.webmanifest`, `/sw.js`, `/offline` (`App\Http\Controllers\PwaController`, `resources/pwa/sw.js`, `public/assets/js/pwa.js`).
App shell precached, public pages network-first (readable offline once visited), images cache-first,
ERP / portal / APIs never cached. The SW version = hash of the cached files → updates itself on deploy.

## Tests

`php artisan test` — 30 feature tests (site, auth, ERP API & permissions, portal scoping, PWA & security headers)
against MySQL `upc_platform_test`. Production deployment: see `DEPLOY.md`.

## Adding a module

1. Migration + model (`app/Models`).
2. Add an entry to `App\Erp\Registry` (UI collection name → model/module).
3. Add the menu item to `config/upc.php` and a view `resources/views/erp/pages/{key}.blade.php`
   (usually a short `UPC.app.resource({...})` config).
