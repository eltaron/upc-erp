# Security & Performance Checklist (Sprint 7)

Status key: ✅ done in code · 🔧 operator action on the server · ⚠️ known remaining risk

## Security

- ✅ Generic ERP CRUD: derived field whitelists per resource, type/FK (tenant-scoped)
  validation, sensitive columns (`tenant_id`, `is_platform_admin`, `role_id`,
  `password`, `portal_access`, `roles.modules=*`) blocked or dedicated-flow only,
  meta JSON allowlisted + size/depth bounded, snake_case alias spoofing rejected.
- ✅ Staff-read tightening: limited field sets for clients/jobs/suppliers/inventory/
  users, roles + contracting resources permission-gated, notifications scoped to
  own user/role, settings read gated (company = settings/finance).
- ✅ System tools (backup / reset-site / clear-cache / impersonate): platform-admin
  only, POST + CSRF + password re-auth + typed confirmation, audit-logged.
  Backup is encrypted (Laravel Crypt / APP_KEY) and excludes password hashes.
  Impersonation has a marker, 30-minute expiry and a stop endpoint.
- ✅ Uploads: private disk by default (`private:uploads/tenant-{id}/…`), authenticated
  tenant-scoped download at `/erp/files/…`, MIME sniffing vs declared type,
  extension allowlist (no SVG), 10 MB cap (`UPC_UPLOAD_MAX_BYTES`), random names.
  CMS/public-content uploads stay public by design.
- ✅ Portal: shared documents require explicit `shared_all` (NULL client no longer
  means "everyone"), project ownership checked for camelCase and snake_case,
  notification injection validated, internal job cost hidden, portal audit log,
  session revocation on password change / portal-access revoke.
- ✅ Auth: per-account+IP login rate limiting (5/min lockout window) on web + portal,
  session regeneration, password policy (min 10, mixed case, numbers) on all
  dedicated flows, optional TOTP 2FA with recovery codes for staff/platform admins
  (`/erp/2fa/setup`, off by default), client password-reset flow (hashed,
  single-use, 60-minute tokens, no account enumeration).
- ✅ Headers/cookies: nosniff, frame-ancestors CSP, referrer/permissions/COOP,
  HSTS in production over HTTPS, no-store on erp/portal/platform; session cookie
  secure + encrypted by default in production, http-only, SameSite=lax.
- ✅ Seeders: production seeding loads roles + env admin + SaaS plans/tenant only.
  Demo/CRM/site data requires local/staging or explicit `SEED_DEMO_DATA=true`.
  README carries no plaintext demo passwords.
- ✅ `composer audit`: 0 advisories after Sprint 7 dependency update (was 83).
- 🔧 Rotate every seeded/demo/admin/client password before go-live; enable 2FA for
  platform admins; set `UPC_ADMIN_EMAIL`/`UPC_ADMIN_PASSWORD` in production env.
- 🔧 Decide repo visibility + history scrub before sale: seed data files
  (`database/data/*.json`) still ship in the repo by owner decision and contain
  real-looking CRM rows; gating stops them loading in production, it does not
  unpublish them.
- ⚠️ Legacy public uploads (`storage/uploads/…` from before Sprint 7) remain
  publicly reachable until migrated; new non-CMS uploads are private. Plan a
  one-off migration + link rewrite before onboarding external customers.
- ⚠️ `tenant_id IS NULL` rows are treated as shared/platform rows by the tenant
  scope; backfill + NOT NULL is a future migration decision.
- ⚠️ APP_KEY loss/rotation breaks encrypted backups and stored 2FA secrets —
  back it up securely, rotate with a re-encryption plan.

## Performance

- ✅ Generic collections: default cap 2,000 rows with `X-Collection-Cap` /
  `X-Collection-Truncated` headers; explicit pagination `?per_page=&page=`
  (max 500) returns `{data, meta}`. ERP/portal boot stays lazy (empty data).
- ✅ Lookup preloading in the generic API (no per-row lookup queries).
- ✅ Indexes migration: tenant+status/date/FK composites on hot tables
  (invoices, payments, CRM, units, installments, notifications, tasks, …).
- ✅ Dashboard KPIs use SQL aggregates instead of hydrating collections.
- 🔧 Production: OPcache on, `php artisan optimize`, Redis for cache/session/queue
  when available (database fallback works), queue worker + scheduler cron
  (see DEPLOY.md), gzip/brotli at the web server.
- ⚠️ Site boot still embeds the full published catalogue (~130 KB JSON with seed
  data); trim per-page or cache with invalidation if content grows.
- ⚠️ Very large tenants (>2,000 rows in one collection) need the JS store to page
  explicitly; the cap headers make truncation visible instead of silent.

## Before every release

- [ ] `php artisan test` green (CI: `.github/workflows/tests.yml`, PHP 8.3 + SQLite)
- [ ] `composer audit` clean or advisories triaged
- [ ] Pre-migration DB backup taken and restore path known (DEPLOY.md §2)
- [ ] `APP_DEBUG=false`, HTTPS + HSTS verified, scheduler + queue worker running
- [ ] No demo seeding in production (`SEED_DEMO_DATA` unset/false)
