# Sellio POS — API routes

Base URL: `http://localhost:8000/api`  
Auth: `Authorization: Bearer <sanctum_token>` for every protected route.

Legend: ✅ implemented · numeric values = planned step number.

## Public

| Method | Route | Description | Status |
|---|---|---|---|
| POST | `/auth/register` | Client self-registration (role forced to `client`) | ✅ |
| POST | `/auth/login` | Email/password → Sanctum token | ✅ |

## Any authenticated role

| Method | Route | Description | Status |
|---|---|---|---|
| GET | `/auth/me` | Current user + customer profile | ✅ |
| POST | `/auth/logout` | Revoke the current token | ✅ |
| POST | `/auth/logout-all` | Revoke every token of the user | ✅ |
| POST | `/auth/change-password` | Change password, revoke other sessions | ✅ |
| GET | `/ping` | Auth health check | ✅ |

## Admin (`role:admin`) — Step 3 ✅ (32 routes)

All routes below are registered under `api/admin` with `auth:sanctum` + `role:admin`.

| Method | Route | Description | Status |
|---|---|---|---|
| GET/PUT | `/admin/settings` | Store info, VAT, currency, receipt format, loyalty rate | ✅ |
| GET/POST/PUT/DELETE | `/admin/users` | User accounts, roles, discount caps (self-delete/deactivate blocked) | ✅ |
| POST | `/admin/users/{id}/deactivate` | Deactivate an account and revoke its tokens | ✅ |
| POST | `/admin/users/{id}/activate` | Reactivate an account | ✅ |
| GET/POST/PUT/DELETE | `/admin/categories` | Categories with product counts | ✅ |
| GET/POST/PUT/DELETE | `/admin/products` | Products with search/category/low-stock filters and pagination | ✅ |
| GET | `/admin/products/{id}` | Single product detail | ✅ |
| POST | `/admin/products/{id}/image` | Product image upload (multipart, public disk) | ✅ |
| GET | `/admin/stock` | Stock per product + low-stock alerts | ✅ |
| GET | `/admin/stock/movements` | Audited movement history with filters | ✅ |
| POST | `/admin/stock/adjust` | Manual stock adjustment + movement log | ✅ |
| GET | `/admin/customers?search=&tier=&page=` | Customer list with purchase counts | ✅ |
| PUT | `/admin/customers/{id}/loyalty` | Signed loyalty point adjustment (balance cannot go negative) | ✅ |
| GET/POST/PUT/DELETE | `/admin/suppliers` | Suppliers with delete guard for referenced records | ✅ |
| GET/POST/PUT/DELETE | `/admin/purchase-orders` | Purchase orders with line items and pagination | ✅ |
| POST | `/admin/purchase-orders/{id}/receive` | Partial/full receiving, stock increase + movement log | ✅ |

## Admin (`role:admin`) — Step 4 ✅ (12 routes, 44 admin routes total)

All routes below are also registered under `api/admin` with `auth:sanctum` + `role:admin`.

| Method | Route | Description | Status |
|---|---|---|---|
| GET | `/admin/dashboard` | KPIs, 14-day revenue series, payment split, top products, recent sales, low stock | ✅ |
| GET | `/admin/reports/revenue?from=&to=&period=daily\|weekly\|monthly` | Revenue/sales buckets, totals and payment split | ✅ |
| GET | `/admin/reports/top-products?from=&to=` | Best sellers by quantity and revenue | ✅ |
| GET | `/admin/reports/cashiers?from=&to=` | Cashier sales count, revenue and average basket | ✅ |
| GET | `/admin/reports/export?format=csv\|xlsx\|pdf&from=&to=` | Download filtered sales report | ✅ |
| GET | `/admin/sales?from=&to=&status=&cashier_id=&search=&page=` | All sales with filters and pagination | ✅ |
| GET | `/admin/sales/{id}` | Full sale detail (items, payments, customer, cashier, shift) | ✅ |
| GET | `/admin/sales/{id}/receipt` | Reprint the PDF receipt | ✅ |
| POST | `/admin/sales/{id}/cancel` | Cancel a sale, restore stock and reverse related effects | ✅ |
| POST | `/admin/sales/{id}/refund` | Refund a sale, restore stock and mark payments refunded | ✅ |
| GET | `/admin/requests?status=&pending=&page=` | Cashier cancel/refund change requests | ✅ |
| POST | `/admin/requests/{id}/review` | Approve (apply reversal) or reject a change request | ✅ |

> Reversal rules: only `completed` sales can be cancelled/refunded; a reason of at least 5 characters is required; double reversal or double review returns `422`.

## Cashier (`role:caissier`) — Step 2 ✅

| Method | Route | Description | Status |
|---|---|---|---|
| GET | `/cashier/products?search=&category_id=` | Search by name or barcode; returns effective prices + `meta.tax_rate` | ✅ |
| GET | `/cashier/products/{id}` | Single product availability and price | ✅ |
| GET | `/cashier/categories` | Browse categories (read-only) | ✅ |
| GET | `/cashier/customers?search=` | Search loyalty customers | ✅ |
| POST | `/cashier/sales` | Create sale, decrement stock, log movement, award points | ✅ |
| GET | `/cashier/sales?from=&to=&status=&search=&page=` | Own sales history only (paginated) | ✅ |
| GET | `/cashier/sales/{id}` | Own sale detail | ✅ |
| GET | `/cashier/sales/{id}/receipt` | Download printable PDF receipt | ✅ |
| POST | `/cashier/sales/{id}/requests` | Request cancellation/refund from an admin | ✅ |
| GET/POST | `/cashier/held-sales` | Park a cart / list own held sales | ✅ |
| DELETE | `/cashier/held-sales/{id}` | Delete an own held sale | ✅ |
| GET | `/cashier/shifts/current` | Currently open register shift | ✅ |
| GET | `/cashier/shifts` | Last 20 shifts | ✅ |
| POST | `/cashier/shifts/open` | Open register with an opening float | ✅ |
| POST | `/cashier/shifts/close` | Close register with cash count + difference | ✅ |

## Client (`role:client`) — Step 5 ✅ (11 routes)

| Method | Route | Description | Step |
|---|---|---|---|
| GET | `/client/dashboard` | Points, tier, recent purchases and unread count | 5 ✅ |
| GET | `/client/profile` | Own user + customer profile | 5 ✅ |
| PUT | `/client/profile` | Update own name, phone, address and date of birth | 5 ✅ |
| GET | `/client/purchases` | Filterable, paginated own purchase history | 5 ✅ |
| GET | `/client/purchases/{id}/receipt` | Download own PDF receipt (ownership enforced) | 5 ✅ |
| GET | `/client/loyalty` | Points, tier progress and available rewards | 5 ✅ |
| GET | `/client/promotions` | Active promotions with sale price and discount | 5 ✅ |
| GET | `/client/feedback` | Own feedback history | 5 ✅ |
| POST | `/client/feedback` | Send feedback (rating 1–5, message 5–1000 chars) | 5 ✅ |
| GET | `/client/notifications` | Latest notifications + unread count | 5 ✅ |
| POST | `/client/notifications/{id}/read` | Mark an own notification as read | 5 ✅ |

## Role enforcement

- Backend: `auth:sanctum` + `role:admin|caissier|client` (`app/Http/Middleware/RoleMiddleware.php`).
- Frontend: `<ProtectedRoute roles={[...]} />` wraps each route segment.
- Deactivated users receive `403` and their current token is revoked.
