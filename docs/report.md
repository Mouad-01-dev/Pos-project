# Build report

## Step 1 — Database & authentication ✅

Delivered:

- 20 Laravel migrations covering users/roles, catalog, customers, sales, payments, stock movements, suppliers, purchase orders, settings, shifts, held sales, refund requests, loyalty, notifications and feedback.
- Full Eloquent model layer with casts, relationships and useful scopes.
- Sanctum token auth: register (client), login, me, logout, logout-all, change-password.
- `RoleMiddleware` enforcing `admin`, `caissier`, `client` plus account-active checks.
- Seeders: admin/cashier/client accounts, settings, 5 categories, 2 suppliers, 12 products (one on promotion), customers and loyalty rewards.
- React shell: branded animated login, theme toggle (light/dark), EN/FR/AR translations with RTL support, auth context, protected routes, role-based sidebar and placeholder pages for later steps.
- Reusable UI kit (Button, Card, Input, Modal, Table, Icon) using only the approved colours.
- Documentation: SQL schema, API route map, diagrams and mockups.

### Database connectivity fix

- Added a guarded repair migration (`2026_11_21_000000_add_role_columns_to_users_table.php`) so older MySQL volumes without the RBAC columns are upgraded automatically instead of requiring a destructive reset.
- Corrected `backend/.env` to use MySQL (`127.0.0.1:3306`, database `pos`, user `pos`).
- Added `backend/docker.env` and mounted it in `docker-compose.yml` so containers use MySQL host `db`.
- Updated the backend startup command to run `db:seed --force` after migrations.
- Verified live logins for admin, cashier and client, plus `/auth/me`, against the Docker MySQL database.

Validation performed:

- `php -l` on 76 PHP files: 0 errors.
- `php artisan migrate:fresh --seed` on SQLite: all migrations and seeders ran successfully.
- `php artisan route:list --path=api`: 7 auth routes registered.
- `npm run build`: production bundle built successfully.

## Step 2 — Cashier point of sale ✅

Delivered:

**Backend**

- `services/SaleService.php`: atomic sale creation inside `DB::transaction` with `lockForUpdate` stock locks, server-side price/tax/total calculation, cashier discount-cap check, stock decrement + `stock_movements` log, payment record, loyalty points, invoice number, automatic shift opening and shift totals.
- `services/ReceiptService.php`: dependency-free PDF generator (80 mm receipt, Helvetica) using store settings and sale data; no Composer package required.
- Controllers: `ProductController`, `CategoryController`, `CustomerController`, `SaleController` (history/detail/receipt/change requests), `HeldSaleController`, `ShiftController`.
- Routes: 15 `/api/cashier/*` endpoints protected by `auth:sanctum` + `role:caissier`; sales detail, receipt and requests additionally restricted to the creating cashier.
- `GET /cashier/products` now returns `meta.tax_rate`, `meta.currency` and `meta.max_discount_percent`.
- Hardened API auth errors: unauthenticated `/api/*` requests now return JSON `401` instead of attempting a redirect to a non-existent `login` route (`Authenticate::redirectUsing(null)`).

**Frontend**

- `pages/cashier/Pos.jsx`: debounced product search, category chips, product grid, sticky cart panel, checkout and success modal with receipt download.
- `components/pos/ProductGrid.jsx`, `components/pos/CartPanel.jsx`: promotion/stock badges, quantity controls, discount limit, customer search, payment method, amount paid and change.
- `pages/cashier/SalesHistory.jsx`: paginated own-sales table with date/status/invoice filters, PDF receipts and cancel/refund request modal.
- `pages/cashier/HeldSales.jsx`: resume parked carts into the cart context or delete them.
- `pages/cashier/CloseRegister.jsx`: open/close register, shift stats, cash difference and recent shifts.
- `cashierApi` in `services/api.js`, `CartContext.loadCart()` restoration, EN/FR/AR translations, `utils/format.js`.

Validation performed:

- `php -l`: all new/changed backend files parse cleanly.
- `php artisan route:list --path=api/cashier`: 15 cashier routes registered.
- Live API smoke test (cashier token): shift open, sale creation (2 items, 5% discount, 20% tax → 158.46), stock decrement, PDF receipt (`application/pdf`, 2014 bytes), held sale creation, shift close with difference, product metadata (12 products, tax 20%, max discount 10%).
- Role enforcement verified live: client token → `403` JSON on `/cashier/products`, cashier token → `200`; unauthenticated `/api/ping` → `401` JSON.
- `npm run build`: production bundle built successfully (112 modules).
- `npm run lint`: no errors; only pre-existing Fast Refresh/purity warnings.

## Step 3 — Admin back office ✅

Delivered:

**Backend**

- Eight `Admin*Controller` classes covering settings, users, categories, products (+ image upload), stock, customers/loyalty, suppliers and purchase orders.
- 32 `/api/admin/*` endpoints under `auth:sanctum` + `role:admin`, with search, filters and server-side pagination.
- Stock safety: manual adjustments and PO receipts run in `DB::transaction` with `lockForUpdate`, reject negative balances, and append a `stock_movements` row every time stock changes.
- Integrity guards: products used by purchase orders, suppliers with orders, received PO lines, users with sales/orders/shifts cannot be deleted; admins cannot deactivate or demote themselves; deactivation revokes all tokens.
- Product images use Laravel's `public` disk; startup now runs `php artisan storage:link --force` and deleting a product removes its stored file.
- Fixed `Customer::active()` (missing scope) that broke the cashier customer search with `500`.
- Purchase-order receive response now refreshes the model so the returned `status` is `received` when all lines are complete.

**Frontend**

- Eight real admin screens replacing placeholders: Products, Categories, Stock, Customers, Suppliers, Purchase Orders, Users and Settings.
- Shared admin helpers: `FormModal`, `StatusBadge`, `ConfirmDialog`, `StatusMessage`, `useStatus` and `dateTimeInput`.
- Server-filtered tables with pagination, create/edit modals, deselect guards, purchase-order line editors and partial-receipt workflow.
- New EN/FR/AR translation block for all admin labels and statuses; palette-restricted badges and neutral confirmation dialogs.
- `adminApi` client aligned with the implemented routes (including `activateUser`).

Validation performed:

- `php -l`: all new/changed backend files parse cleanly (0 errors).
- `php artisan route:list --path=api/admin`: 32 admin routes registered with the expected middleware.
- Live API smoke tests with an admin token: GET on all 9 collections → `200`; category/supplier/product/user lifecycles (create → update → deactivate → activate → delete) → OK; stock adjustment `50 → 55`; PO receipt `14 → 16` units with status refresh; loyalty `+5 / -5`; settings update and restore.
- Safety checks live: cashier token on `/admin/products` → `403`; updating/deleting a received PO → `422`; negative stock adjustment → `422`.
- Image upload test: multipart upload → `200`, public URL `/storage/products/...` → `HTTP 200` (symlink verified).
- `npm run build`: production bundle built successfully (125 modules).
- `npm run lint`: no errors; only pre-existing Fast Refresh/purity warnings.

## Step 4 — Dashboard, reports & sale supervision ✅

Delivered:

**Backend**

- `services/ReportService.php`: shared date-range resolver, KPI aggregation, daily/weekly/monthly buckets, top products, payment split, cashier performance and flat export rows.
- `services/PdfDocumentService.php`: dependency-free single-page PDF writer; `ReportService` also builds real XLSX (Office Open XML) via `ext-zip` and UTF-8 CSV with BOM. No new Composer packages.
- Controllers: `AdminDashboardController`, `AdminReportController`, `AdminSaleController` and `AdminSaleRequestController`.
- `SaleService::reverse()`: transactional cancel/refund for completed sales — locks the sale, products, customer and shift; restores stock; logs `cancellation`/`return` movements; marks sale/payment status; rolls back loyalty points and shift totals.
- 12 additional `/api/admin/*` routes (44 admin routes total) under `auth:sanctum` + `role:admin`.

**Frontend**

- `pages/admin/Dashboard.jsx`: five KPI cards, Recharts revenue area chart, payment donut, top products bar chart, recent sales and low-stock tables with links into admin modules.
- `pages/admin/Reports.jsx`: period/date filters, revenue chart, best sellers, cashier performance and CSV/XLSX/PDF export buttons.
- `pages/admin/Sales.jsx`: two tabs (Sales / Change requests), filters, sale detail modal, receipt reprint, cancel/refund reason modals and request review modal.
- `components/charts/SalesChart.jsx` and `TopProducts.jsx`: palette-restricted charts using only primary blue, slate and light gray; `dateInput()` added to `utils/format.js`.
- New EN/FR/AR Step 4 translations, connector methods in `adminApi` (including blob download helpers), and real routes replacing the last admin placeholders.

Validation performed:

- `php -l`: 8 new/changed backend files parse cleanly (0 errors).
- `php artisan route:list --path=api/admin`: 44 admin routes registered.
- Live API smoke tests with admin token: dashboard, revenue/top-products/cashiers reports, sales list and requests list all returned `200`.
- Exports live: CSV (158 bytes, UTF-8 BOM), XLSX (1,710 bytes, `PK` zip header) and PDF (1,461 bytes, `%PDF-` header); sale receipt PDF reprint returned `200`.
- Reversal flow live: cashier sale `28 → 27` stock, admin cancel restored `27 → 28` with a `cancellation` movement; cashier refund request → admin approval produced `status: refunded` and `payment.status: refunded`.
- Safety checks live: short cancel reason, double reversal and double request review all returned `422`; cashier token on `/admin/dashboard` returned `403`.
- `npm run build`: production bundle built successfully (527 modules).
- `npm run lint`: no errors; only existing Fast Refresh/purity warnings.

## Step 5 — Client space ✅

Delivered:

**Backend**

- `Http/Controllers/ClientController.php`: 11 client-only routes under `auth:sanctum` + `role:client`; every purchase/receipt is verified against the authenticated user's customer profile (foreign sales return `404`).
- Dashboard/profile: own user details, editable customer fields, loyalty summary, recent purchases, active promotion count and unread notification count.
- Purchases: date/status filters, pagination, line-item payload and binary PDF receipt download via `ReceiptService`.
- Loyalty: tier thresholds on `Customer` (`bronze` 0, `silver` 100, `gold` 300), `syncTier()`/`nextTier()` helpers, tier recalculation on sale creation, reversal and admin point adjustments, plus active `LoyaltyReward` availability.
- Promotions: active products where `compare_at_price` is set and the promotion window is open; returns image, category, sale price and discount percentage.
- Feedback and notifications: validated 1–5 rating and message length, own feedback list, latest notifications and ownership-checked mark-as-read.
- `database/seeders/ClientSpaceSeeder.php`: demo purchase history, feedback and two notifications for `client@sellio.test`; wired into `DatabaseSeeder`.
- `SaleService` now locks the customer row during sale creation and keeps `loyalty_tier` consistent when points change.

**Frontend**

- `pages/client/Dashboard.jsx`: welcome KPIs, recent purchases, notification inbox with mark-as-read, and editable profile form.
- `pages/client/Purchases.jsx`: date/status filters, paginated history and secure PDF receipt download.
- `pages/client/Loyalty.jsx`: blue/slate points card, tier progress bar and reward cards with availability badges.
- `pages/client/Promotions.jsx`: active-offer cards with image, category, old/new price, discount and end date.
- `pages/client/Feedback.jsx`: star rating selector, message form and own feedback history.
- `services/api.js`: `clientApi` with blob download helper; EN/FR/AR Step 5 translations and RTL-safe layout added.

Validation performed:

- `php -l`: 7 new/changed backend files parse cleanly (0 errors).
- `php artisan route:list --path=api/client`: 11 client routes registered.
- Seeding live: `DatabaseSeeder` completed including `ClientSpaceSeeder`.
- Live API smoke tests with client token: dashboard, profile, purchases, loyalty, promotions, feedback and notifications all returned `200`; own receipt PDF returned 1,898 bytes.
- Ownership/role checks live: another user's sale receipt returned `404`; cashier token on `/client/dashboard` returned `403`.
- Mutation checks live: profile update persisted across user + customer; feedback creation returned `201`; rating `9` returned `422`; mark-as-read flipped `is_read` to `true`.
- EN/FR/AR key audit: all Step 5 translation keys present in all three dictionaries.
- `npm run build`: production bundle built successfully (531 modules).
- `npm run lint`: no errors; only pre-existing Fast Refresh/purity warnings.

## Completion status

| Step | Scope | Status |
|---|---|---|
| 1 | Database, migrations, seeders, Sanctum auth, RBAC, theme/i18n | Complete ✅ |
| 2 | Cashier POS, cart, checkout, receipts, held sales, shifts | Complete ✅ |
| 3 | Admin products, categories, stock, customers, suppliers, orders, users, settings | Complete ✅ |
| 4 | Dashboard, reports, exports, sale supervision and change requests | Complete ✅ |
| 5 | Client space, purchase history, loyalty, promotions, feedback | Complete ✅ |

## Post-delivery refinements

- Added a `phpmyadmin` service to `docker-compose.yml`, available at http://localhost:8080 with server `db`, user `pos` and password `pos` (root login `root` / `root` also works).
- Increased the global UI scale via `html { font-size: 17px; }`; all rem-based Tailwind spacing, icons and text grow slightly together.
- Fixed repeated page refreshes/API calls: `useStatus()` now memoizes `success` and `error`, so page `load` callbacks used in `useEffect` dependencies keep a stable identity.
