# UPC Platform — SaaS ERP / CRM / CMS for Contracting & Real Estate

A multi-tenant SaaS product specialized for **general contracting and
real-estate companies** (Egypt & Gulf), built as one Laravel 12
application. Each customer company (tenant) gets its own public website,
client portal, ERP/CRM/CMS workspace, workforce app and online sales
channels — with strict tenant isolation on every record.

UPC itself is tenant #1 (`upc`, **Combined** account — contracting +
real estate, since it runs both) with a complete public site
(`/site/upc`, `/profile/upc`); Eng. Nour El-Den Ghanem Yousef is a
complete **Engineer** account (`eng-nour`, `/site/eng-nour`,
`/profile/eng-nour`, CV) seeded locally from his existing profile data.

## Areas

| Area | URL | Who |
|---|---|---|
| UPC-SaaS product site | `/` (landing), `/saas/packages`, `/saas/packages/{slug}`, `/saas/signup` | Prospects |
| Public website (per tenant) | `/company`, `/about`, `/services`, `/projects`, `/units`, `/packages`, `/profile/{slug}` | Visitors / buyers |
| Client portal | `/portal/…` | Clients & unit owners (guard `client`) |
| ERP + CRM + CMS | `/erp/…` | Company staff (guard `web`, role modules) |
| Platform Admin | `/platform/…` | SaaS operator (`is_platform_admin`) |
| Worker PWA | `/erp/my-work` + installable PWA | Engineers, technicians, workers |
| Sign / webhooks / GPS | `/sign/{token}`, `/webhooks/*`, `/gps/ping` | External signers, Meta/Telegram, trackers |

Arabic-first (RTL) with full English; one view per page for both
languages (`tr('عربي','English')`, JSON `{ar,en}` columns).

## Quick start (runs out of the box)

Requires PHP 8.2+ and Composer 2. Local default database is **SQLite** —
no database server to install:

```bash
./setup.sh --serve        # install + .env + key + migrate + seed + serve on :8010
```

Or step by step:

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve --port=8010
```

Open http://127.0.0.1:8010 (UPC-SaaS landing), `/saas/packages`
(account packages), `/saas/signup` (signup request, approved in
`/platform/signup-requests`), `/company` (UPC company website), `/erp`
(ERP), `/portal` (portal), `/platform` (SaaS admin), `/units` (online
booking), `/packages` (service packages), `/profile/upc` (company
profile).

**Seed data:** local/staging seeding loads the company/demo dataset
(the client's starting data) plus SaaS plans and tenant #1. Production
seeding loads only roles, the admin from `UPC_ADMIN_EMAIL` /
`UPC_ADMIN_PASSWORD` env (or a generated password printed once), plans
and tenant #1. No demo passwords are published in this README — read
seeded credentials from `database/data/erp.json` locally, and **rotate
every seeded password before going live**.

Production (MySQL): see `.env.production.example` and `DEPLOY.md`.

## SaaS platform

- **Multi-tenancy:** single database, shared schema; every business row
  carries `tenant_id` and models are tenant-scoped
  (`App\Models\Concerns\BelongsToTenant`). Resolution order: subdomain
  of `SAAS_BASE_DOMAIN` → `X-Tenant-Slug` header → session →
  `SAAS_DEFAULT_TENANT` (see `config/saas.php`).
- **Account packages (Sprint 21):** the sellable catalog is four account
  types — Engineer (حساب مهندس), Contracting company (شركة مقاولات),
  Real-estate company (شركة عقارات), Combined (مقاولات وعقارات معاً) —
  shown on the UPC-SaaS landing (`/`) and `/saas/packages`. Public signup
  (`/saas/signup`) creates a pending request; platform approval
  (`/platform/signup-requests`) provisions the tenant + subscription +
  admin (signs in with the signup password) + public profile
  (`/profile/{slug}`). Legacy Basic / Pro / Enterprise tiers remain for
  existing tenants.
- **Plans & entitlements:** Basic / Pro / Enterprise with dual-market
  pricing (before VAT): Saudi Arabia SAR 199/499/999 monthly, Egypt
  EGP 1,499/2,999/5,999 monthly. Regional prices live in `plan_prices`
  and are editable in Platform Admin; each tenant's market
  (`tenants.market`, SA default) decides its invoice price, currency,
  VAT rate (SA 15% / EG 14%) and timezone. Missing regional price
  falls back to the default market, then the legacy plan price. Module
  entitlements and quotas (users, clients, projects, units, storage)
  are enforced server-side.
- **Platform Admin** (`/platform`): control center — dashboard
  aggregates, signup-request queue (approve/reject), tenants with
  account-type/market/plan filters, plans, subscriptions, billing,
  cross-tenant users, and revenue/growth reports (`/platform/reports`).
- **Public sites & themes (Sprint 23):** every account gets
  `/site/{slug}` + `/profile/{slug}` (+ `/cv` for engineers) in one of
  three themes (`upc`, `eng-nour`, `modern`), controlled by the account
  admin from `/erp/site-panel` (theme, colors, logo, contact, socials,
  services/packages, publish toggle). Suspended/unpublished → 404.
  Role seats chosen at signup are enforced per role; package modules
  and quotas are enforced server-side (Sprint 22).
- **Provisioning:**
  `php artisan saas:provision-tenant "Acme Contracting" acme --admin-email=owner@acme.example --plan=pro --market=EG`
- **Subscription billing:** invoices/payments, trial conversion,
  renewals (`saas:billing-cycle`, scheduled daily), past-due + grace
  enforcement, per-tenant branding/settings/currency/VAT and document
  numbering sequences. Payment gateway is an abstraction
  (`App\Saas\Payments\PaymentGateway`); the shipped driver is manual
  bank transfer with an HMAC-verified webhook (`/billing/webhook`).

## Modules

### Core ERP / CRM / CMS
Generic registry-driven CRUD API (`app/Erp/Registry.php`) with
whitelisted fields and validation; projects, tasks, daily reports,
RFI/submittals/drawings/QA-QC/safety/meetings, documents with private
uploads; CRM (leads → deals → quotations → invoices, activities,
Client 360); CMS for the public site; notifications center, global
search, dashboard KPIs, CSV exports.

### Contracting & finance
Line items with server-side totals for quotations/invoices/POs, BOQ,
variation orders feeding revised contract value, subcontractors and
agreements, progress certificates (retention/advance recovery),
warehouses with negative-stock prevention and goods receipt, aging /
payables / project cost-control / VAT reports, supplier & rent
ledgers, installment late fees.

### Real estate
Developments and units with enforced status workflow, reservations,
sale contracts with installment schedules/payments/allocation and
buyer statements (staff + portal), brokers/commissions, leases and
rent ledger, inventory/pipeline/collections reports.

### Workforce (engineers, technicians, workers)
Workforce types/trades/rates/supervisors, skills & certifications with
expiry alerts, crews, site assignments with overlap rejection, shifts
(night-shift aware), attendance with late/overtime computation and
draft → approved → locked approval, timesheets, tasks, daily-report
workforce breakdown, tool/PPE custody, self-service (`/erp/my-work`),
supervisor crew view, and a payroll feed from approved attendance.

### Worker PWA (offline)
Installable PWA (manifest, service worker, offline shell). Attendance
check-in/out with **GPS**, task completion/creation and daily reports
queue in IndexedDB while offline and sync idempotently
(`POST /erp/api/pwa/sync`, client-UUID ledger) via Background Sync.

### Online unit booking
Public unit listing per tenant with an **interactive SVG floor plan**
(color by status), virtual-tour gallery (360-ready image slots),
online reservation with a timed hold (default 48h), deposit terms
(percent or fixed), CRM lead creation, and deposit confirmation in
the ERP. Unpaid holds expire automatically (hourly schedule).

### After-sales maintenance
Owner maintenance requests from the portal (own units only), warranties
per unit/contract with server-side coverage checks, SLA by priority,
technician assignment from the workforce, status timeline visible to
the owner, and satisfaction rating.

### Equipment GPS & preventive maintenance
GPS tracker ingestion (`POST /gps/ping`, device key), last-known
position + ping history, map data endpoint, preventive schedules by
days and/or operating hours, work orders that roll schedules forward,
and due/stale-GPS alerts.

### OCR & e-signature
Invoice/document upload with an OCR pipeline abstraction (local
Tesseract ara+eng when installed, stub otherwise), Arabic/English
field extraction, and a draft payable for human approval. Contract
e-signature via tokenised links (typed or drawn), full audit trail,
SHA-256 document hash and a printable signed record.

### E-invoicing — ZATCA (Saudi) & ETA (Egypt)
ZATCA UBL 2.1 XML (simplified/standard) with TLV QR payload; ETA JSON
documents; generation, status tracking and download. Submission runs
through a gateway abstraction — the shipped sandbox simulates the
authority. **Real submission requires taxpayer onboarding**
(ZATCA CSID/XAdES, ETA e-seal + API credentials).

### Double-entry accounting
Chart of accounts per tenant, balanced journal entries (unbalanced
entries are rejected), auto-posting from invoices, payments, approved
expenses and payroll (idempotent per source document), entry reversal,
trial balance, profit & loss, balance sheet and general ledger.

### Arabic AI assistant
In-ERP chat (`/erp/ai-assistant`) answering Arabic questions over the
tenant's own data: overdue installments, project costs, attendance,
unit sales, maintenance, unpaid invoices, cash/bank balances.
Rule-based and offline by default; optional OpenAI-compatible LLM
(`AI_API_KEY`) rephrases using the same computed facts. Every question
is audit-logged.

### WhatsApp & Telegram
Channel abstraction with WhatsApp Business Cloud API and Telegram Bot
adapters (stub-logged when unconfigured), Arabic templates
(installment reminders/overdue, approvals, maintenance updates,
booking confirmation), opt-in/out enforcement, delivery log, bulk
installment reminders, and webhooks (WhatsApp verification/status/
STOP, Telegram `/start`/`/stop`).

### Profiles, CVs & service packages
Public engineer/company profiles with shareable slugs
(`/profile/{slug}`) and printable CVs (`/profile/{slug}/cv`).
Priced **service packages** on the tenant site (`/packages`) with
online ordering that creates a client, a real ERP invoice and a CRM
lead; staff confirm payment to activate.

### Security & performance
Tenant isolation everywhere, CRUD whitelists (no sensitive-column
writes), platform-admin-only system tools with re-auth + typed
confirmation + audit log, private uploads with scoped downloads,
login rate limiting, password policy, optional TOTP 2FA, client
password reset, security headers, pagination caps and indexed
queries. Production seeding never loads demo/CRM data.

## Configuration (env names only — never commit secrets)

| Area | Variables |
|---|---|
| Tenancy | `SAAS_BASE_DOMAIN`, `SAAS_DEFAULT_TENANT`, `SAAS_TRIAL_DAYS` |
| Billing gateway | `PAYMENT_GATEWAY`, `PAYMENT_WEBHOOK_SECRET`, `PAYMENT_GATEWAY_KEY/SECRET` |
| Booking | `BOOKING_HOLD_HOURS`, `BOOKING_RESERVATION_DAYS` |
| Equipment GPS | `EQUIPMENT_GPS_KEY` |
| OCR | `OCR_DRIVER` (`auto`/`tesseract`/`stub`), `TESSERACT_BINARY`, `OCR_LANGUAGES` |
| E-invoicing | `EINVOICE_SELLER_NAME/VAT/TAX_ID/STREET/CITY/POSTAL`, `EINVOICE_ACTIVITY_CODE`, `EINVOICE_GATEWAY` |
| AI assistant | `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL` |
| WhatsApp | `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_TEMPLATE_LANG`, `WHATSAPP_WEBHOOK_VERIFY_TOKEN`, `WHATSAPP_TPL_*` |
| Telegram | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET` |
| Admin seed | `UPC_ADMIN_EMAIL`, `UPC_ADMIN_PASSWORD`, `SEED_DEMO_DATA` |

Everything integration-related degrades safely when unconfigured:
manual payments, stub messaging, rule-based AI, sandbox e-invoicing,
manual-entry OCR. Nothing pretends an external system was reached.

## Architecture notes

- **One registry** maps UI collections to models/modules
  (`app/Erp/Registry.php`); unknown UI fields live in each table's
  `meta` JSON. One navigation/permission source: `config/upc.php`.
- **One design system** for site + ERP + portal; PWA shell precached,
  ERP/portal/APIs never cached by the service worker.
- Domain services live beside the models: `app/Saas` (tenancy,
  billing, quotas, numbering), `app/Accounting`, `app/Ai`,
  `app/Messaging`, `app/Ocr`, `app/EInvoicing`.
- Demo videos of the system live in `designs/videos/` (see its README).

## Tests

```bash
php artisan test
```

Feature tests run against in-memory SQLite (migrated + seeded, each
test in a transaction) — no MySQL needed. Coverage includes tenancy
isolation, plan gating, every module above, balance invariants,
idempotent sync/posting, and faked-HTTP messaging/LLM adapters.

## Deployment

See `DEPLOY.md` (MySQL, queue worker, scheduler, backups/rollback).
Before selling or going live: rotate seeded passwords, enable 2FA for
platform admins, back up `APP_KEY`, set real plan pricing and seller
tax identity, and decide repository visibility/history handling.
