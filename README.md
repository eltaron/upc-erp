# UPC Platform — Laravel backend

One Laravel 12 application for the whole project:

| Area | URL | Guard | Views |
|---|---|---|---|
| Public website | `/`, `/about`, `/services`, `/projects`, `/projects/{slug}`, `/credentials`, `/clients`, `/contact` | — | `resources/views/site/pages` |
| Client portal | `/portal/…` | `client` (table `clients`) | `resources/views/portal/pages` |
| ERP + CRM + CMS | `/erp/…` | `web` (table `users` + `roles`) | `resources/views/erp/pages` |
| Platform Admin | `/platform/…` | `web` + `is_platform_admin` | `resources/views/platform` |
| Personal profiles | `/eng-nour` | — | `resources/views/profiles` |

## Setup (runs out of the box)

Requires PHP 8.2+ and Composer 2. Local default database is **SQLite** —
no database server to install or configure:

```bash
./setup.sh --serve        # install + .env + key + migrate + seed + serve on :8010
```

Or step by step:

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed    # company data + demo ERP data + SaaS plans/tenant #1
php artisan storage:link
php artisan serve --port=8010
```

Then open http://127.0.0.1:8010 (website), `/erp` (ERP/CRM/CMS),
`/portal` (client portal). Production uses MySQL — see
`.env.production.example` and `DEPLOY.md`.

## SaaS multi-tenancy

Single database, shared schema: every business row carries `tenant_id`
and models are tenant-scoped (`App\Models\Concerns\BelongsToTenant`).
The existing company data is tenant #1 (`upc`, Enterprise plan); starter
plans (Basic/Pro/Enterprise) and subscriptions live in
`plans`/`subscriptions`, and the generic ERP API enforces plan module
entitlements. Tenant resolution: subdomain of `SAAS_BASE_DOMAIN`, else
`X-Tenant-Slug` header, else session, else `SAAS_DEFAULT_TENANT`
(see `config/saas.php`) — so local dev needs no configuration.

Onboard a new customer company:

```bash
php artisan saas:provision-tenant "Acme Contracting" acme \
    --admin-email=owner@acme.example --plan=pro
```

This creates the tenant, a trial subscription, per-tenant role
templates and the tenant admin user. The generic collection API also
supports opt-in pagination: `GET /erp/api/{resource}?per_page=50&page=2`
returns `{data, meta}`; without those params the legacy plain-array
response is unchanged.

### Platform Admin (`/platform`)

The platform team manages the SaaS business at **`/platform`** — tenants
(create/provision, edit, suspend/activate, extend trial), plans (price,
currency, trial days, module entitlements), subscriptions (assign/change
plan with history preserved, status and period dates), tenant users
(promote/demote platform admins, last-admin protected), and a dashboard
(tenant/subscription counts, MRR). Access is restricted to staff accounts
with `is_platform_admin`; tenant users get 403. The seeded administrator
account is the platform admin — sign in to the ERP and use the
**Platform Admin** entry in the sidebar, or open `/platform` directly.
Suspending a tenant blocks its staff from the ERP until reactivated.

Demo/starter data (local & staging, or `SEED_DEMO_DATA=true`): seeded staff and
client accounts come from `database/data/erp.json`; their passwords are NOT
published here — read them from that file locally or set your own via the
Platform Admin / ERP users screen. Production seeding creates only roles, the
admin from `UPC_ADMIN_EMAIL`/`UPC_ADMIN_PASSWORD` env (or a generated password
printed once), SaaS plans and tenant #1. **Rotate every seeded password before
going live and never seed demo data into a customer tenant.**

### Contracting & finance depth

- **Line items** for quotations, invoices and purchase orders
  (`quotationItems` / `invoiceItems` / `purchaseOrderItems` resources, or nested
  `items: [...]` on the document payload): qty × unit price − discount + tax,
  computed server-side; header `subtotal`/`discount`/`tax`/`total` recompute
  automatically. Header-only legacy documents keep their amounts untouched.
  Documents carry a `currency` (ISO code, default from `config/upc.php`).
- **Contracting modules** (Pro plan and up): BOQ items (`boqItems`, amount =
  qty × rate), variation orders (`variationOrders`, draft → submitted →
  approved/rejected; approved amounts feed the contract's `revisedValue`),
  subcontractors + subcontract agreements, and progress certificates
  (`progressCertificates`, net = gross − retention − advance recovery).
- **Warehouses & stock**: `warehouses` are real entities; inventory items and
  stock movements link to them (legacy free-text warehouse stays readable).
  Issues that would drive the running balance below zero are rejected
  (`UPC_ALLOW_NEGATIVE_STOCK=true` overrides). Goods receipt:
  `POST /erp/api/purchase-orders/{id}/receive` with
  `{items: [{itemId, qty, warehouseId}]}` creates receipt movements, updates
  `received_qty` and moves the PO to `partial`/`received`.
- **Finance reports** (`/erp/finance-reports` page):
  `GET /erp/api/reports/aging`, `/payables`, `/project-cost-control`,
  `/vat-summary` — all tenant-scoped.
- Demo contracting/finance data for tenant #1 is seeded idempotently by
  `ContractingFinanceSeeder` (local/staging only).

### Real-estate module

- **Developments & units** (`developments`, `units` resources; Pro plan and
  up): unit code unique per tenant, type/floor/area/rooms/price/currency,
  status workflow available → reserved/sold/rented/blocked enforced
  server-side. Pages under **Real estate** in the ERP sidebar.
- **Reservations** (`reservations`): an active reservation holds the unit;
  cancel/expire releases it (`POST /erp/api/real-estate/reservations/expire-due`).
  Convert to a sale with
  `POST /erp/api/real-estate/reservations/{id}/convert`
  `{downPayment, installmentsCount, installmentFrequency, firstDueDate}` —
  creates the sale contract, installment schedule and broker commission.
- **Sales & installments** (`saleContracts`, `installmentSchedules`,
  `installmentPayments`): schedule = (total − down payment) split into N
  monthly/quarterly installments, remainder on the last row, exact sum.
  Payments allocate targeted-row-first then FIFO; partial payments and
  derived overdue status are handled server-side. Buyer statement:
  `GET /erp/api/real-estate/sales/{id}/statement` (staff) and
  `GET /portal/api/real-estate/statement/{id}` (buyer, own sales only).
  Buyers see their units/installments at **My units & installments** in the
  client portal.
- **Brokers & commissions** (`brokers`, `commissions`): percent or flat
  commission auto-created on sale, pending → approved → paid.
- **Leases** (`leases`): active lease flips the unit to rented, overlap is
  rejected, end/cancel releases it; next rent due is computed.
- **Reports** (`/erp/real-estate-reports` page):
  `GET /erp/api/real-estate/reports/inventory|pipeline|collections|commissions|rent-due`
  — all tenant-scoped.
- Demo real-estate data for tenant #1 (development, 8 units, reservation,
  sale + installments + payments, broker/commission, lease) is seeded
  idempotently by `RealEstateSeeder` (local/staging only).

### Billing, quotas, tenant settings & numbering

- **Subscription billing** (`billing_invoices` / `billing_payments`):
  full-period invoicing, no proration. Trial subscriptions get a draft
  invoice due at trial end; active subscriptions and plan changes get an
  issued invoice (due after `SAAS_BILLING_DUE_DAYS`, default 7). Partial
  payments are supported; `php artisan saas:billing-cycle` (scheduled
  daily) converts ended trials, issues renewal invoices and marks overdue
  invoices `past_due` — the ERP stays usable during the grace window
  (`SAAS_BILLING_GRACE_DAYS`, default 7), then plan entitlement blocks.
  Tenants see plan/usage/invoices and payment instructions at
  **`/erp/billing`**; the platform team records payments / voids / marks
  paid at **`/platform/billing`**.
- **Payment gateway**: none integrated yet (manual bank transfer/cash).
  `App\Saas\Payments\PaymentGateway` + `ManualGateway` define the
  contract; `POST /billing/webhook` verifies HMAC-SHA256 against
  `PAYMENT_WEBHOOK_SECRET`, stores events idempotently in
  `billing_events`, and applies verified `payment.succeeded` events.
  Provider keys are env placeholders only (`PAYMENT_GATEWAY*`).
- **Quotas**: plan `limits` (`users`, `clients`, `projects`, `units`,
  `storage_mb`; null/-1 = unlimited) are enforced on create in the
  generic API with a clear 403 quota error. Usage:
  `GET /erp/api/billing/usage`, shown on `/erp/billing` and in Platform
  Admin tenant detail. Storage usage sums the media library size column.
- **Per-tenant settings/branding**: `tenant_settings` overrides the global
  `settings` defaults per tenant (settings API reads now require a
  settings module; `company` requires `settings` or `finance`). Tenant
  branding (display name, logo, primary color, currency, VAT rate,
  timezone, locale) is edited on `/erp/billing`, shipped in
  `UPC_BOOT.tenant`, and drives invoice/quotation currency + VAT defaults
  (`config/upc.php` remains the fallback).
- **Document numbering**: per-tenant sequences (`numbering_sequences`)
  for invoices, quotations, purchase orders, progress certificates, sale
  contracts and billing invoices — auto-assigned when the number is
  empty, unique per tenant, prefix/next/padding editable on
  `/erp/billing` or via `GET|PUT /erp/api/numbering`. Existing numbers
  are untouched; sequences start past the highest existing suffix.

### CRM / HR / portal polish, ledgers & reporting (Sprint 6)

- **Line-item editor** (`/erp/line-items?type=quotations|invoices|purchaseOrders&id=…`):
  add/remove rows, qty/unit/price/discount/tax with live totals; saving goes
  through the nested-items API and the server recomputes document totals.
  Quotations list links straight into the editor.
- **CRM depth**: lead → deal conversion (idempotent, marks the lead and logs
  an activity), deal stage history (`deal_stage_history`, recorded on every
  stage change, probability auto-synced), quotation from a deal,
  quotation → invoice conversion copying line items (idempotent, moves the
  deal to won), activities due lists (overdue/today/upcoming + complete),
  and a **Client 360** page (`/erp/client-360?id=…`) with contacts, deals,
  quotations, invoices, payments, projects, units/installments, leases and
  requests. Endpoints under `/erp/api/crm/*` and `/erp/api/clients/{id}/360`.
- **Ledgers**: supplier payments against purchase orders/expenses
  (`supplier_payments`, overpayment rejected, parent `paid_amount` synced,
  real payables at `/erp/supplier-payments` +
  `GET /erp/api/reports/payables-ledger`); rent ledger per lease period
  (`rent_payments`, due vs collected, partial collection, `/erp/rent-ledger`);
  installment late fees (`installment_late_fees`) — configurable percent or
  flat amount + grace days per tenant (`/erp/late-fees`, settings under the
  tenant `finance.lateFee` setting), assessed as separate pending charges,
  idempotent per month, waivable or markable paid.
- **HR polish** (`/erp/hr-insights`, printable `/erp/payslip`): payslip per
  payroll item (or by run + employee), attendance summary per employee/month,
  annual leave balance (entitlement − approved taken), and document expiry
  alerts (iqama/passport/contract within 30/60 days) feeding the dashboard.
- **CMS/portal**: public site content is tenant-scoped (subdomain/default
  tenant, verified by test); portal gains a notifications list
  (`/portal/notifications`, only rows addressed to the signed-in client),
  a request status timeline, and a scoped document download endpoint
  (`/portal/documents/{id}/download` — shared + own/general only). ERP
  notifications center: unread count, mark read / mark all read via
  `/erp/api/notifications-center`.
- **Reporting/search**: dashboard KPI API (`GET /erp/api/dashboard/kpis`,
  role/plan-filtered: pipeline + weighted, overdue receivables, collections
  this month, active projects, units available, expiring leases/contracts,
  HR alerts, activities) rendered as dashboard widgets; CSV exports
  (`GET /erp/api/exports/{aging|units|installments-overdue|crm-contacts}`,
  tenant-scoped + permission-checked, UTF-8 BOM); global search
  (`GET /erp/api/search?q=…`, clients/contacts/projects/units/invoices/
  deals/employees, tenant-scoped + permission-filtered) wired into the
  topbar Ctrl+K search box with a local fallback.
- Demo additions are idempotent (`PolishSeeder`, non-production): one
  supplier payment, rent schedule rows, HR expiry demo dates, one portal
  notification. Existing seed/demo data is untouched.


### Workforce — engineers, workers, technicians (Sprint 8)

Workforce layer on top of HR (Pro plan module `workforce`; Basic is denied,
tenant-isolated, Sprint 7 CRUD whitelists apply to every new resource):

- **Profiles**: employees gain `workforce_type`
  (engineer/supervisor/technician/worker/driver/admin/other), trade,
  employment type (full-time/daily/contract), daily/hourly rate,
  `supervisor_id`, default shift and status
  (active/on_leave/suspended/left). Skills & certifications
  (`employeeSkills`: level, certificate number, issue/expiry) feed expiry
  alerts (`GET /erp/api/workforce/expiry-alerts`). Filtered directory:
  `GET /erp/api/workforce/employees?type=&trade=&status=&projectId=&crewId=`.
- **Crews & site assignments**: `crews` + `crewMembers` (crew leader,
  assignable to a project) and `employeeAssignments` (project/site, role on
  site, shift, from/to) with overlap rejection and a current-assignment view.
- **Shifts & attendance**: `shifts` (start/end, grace minutes, overtime
  threshold + multiplier, night shifts wrap past midnight). Attendance
  records source (manual/supervisor/self) and computes late / early-leave /
  worked / overtime minutes from the resolved shift (row → assignment →
  employee default). Supervisor bulk entry per crew/day
  (`POST /erp/api/workforce/attendance/bulk`) and an approval flow
  draft → approved → locked; locked rows are immutable for payroll.
  Timesheets get the same approve/lock flow.
- **Tasks & daily reports**: tasks can be assigned to an employee or a crew
  (completion notes + photo via private uploads); daily reports carry a
  workforce-by-type breakdown (summed into manpower) and safety notes.
- **Tool & PPE custody**: `custodyRecords` (employee, item/tool/PPE/equipment,
  issued/due/returned dates, condition in/out, signature note), overdue list
  (`GET /erp/api/workforce/custody/overdue`) and return endpoint. PPE
  replacement uses the due date.
- **Self-service** (`/erp/my-work`): the staff login linked to an employee
  record (`employees.user_id` — no separate guard) sees only their own
  tasks, attendance, timesheets, payslips, leave balance + leave request
  submission, custody and documents/certifications, with self check-in/out.
- **Supervisor view** (`/erp/my-crew`) + **dashboard** (`/erp/workforce`):
  my crew today (attendance, tasks, assignments), approvals for direct
  reports / led-crew members only (HR can approve for anyone), KPIs:
  headcount by type/site, attendance today %, open/overdue tasks, expiring
  certs, overdue custody, pending approvals.
- **Payroll link**: `GET /erp/api/workforce/payroll-feed?month=YYYY-MM`
  computes gross for daily/hourly staff from approved/locked attendance
  (daily rate × days, half-day = ½, overtime at rate × shift multiplier;
  approved timesheets as fallback) and
  `POST /erp/api/workforce/payroll-feed/apply` writes payroll items into a
  run without touching salaried staff.
- Demo workforce is idempotent (`WorkforceSeeder`, non-production):
  existing employees classified, 4 daily-rate workers, day/night shifts,
  one crew + assignments, a week of attendance, tasks, custody (one
  overdue), skills/certs (one expiring soon), self-service login links.
  Existing seed/demo data is preserved.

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

`php artisan test` — feature tests (site, auth, ERP API & permissions, portal scoping,
tenant isolation, PWA & security headers) against in-memory SQLite; no MySQL needed. Production deployment: see `DEPLOY.md`.

## Adding a module

1. Migration + model (`app/Models`).
2. Add an entry to `App\Erp\Registry` (UI collection name → model/module).
3. Add the menu item to `config/upc.php` and a view `resources/views/erp/pages/{key}.blade.php`
   (usually a short `UPC.app.resource({...})` config).
