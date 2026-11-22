# Diagrams

## Authentication & RBAC flow

```mermaid
sequenceDiagram
    actor User
    participant SPA as React SPA
    participant API as Laravel API
    participant DB as MySQL

    User->>SPA: Email + password
    SPA->>API: POST /api/auth/login
    API->>DB: Find user, check is_active
    API->>DB: Create personal_access_token
    API-->>SPA: { user, token }
    SPA->>SPA: Store token, route by user.role
    SPA->>API: GET /api/auth/me (Bearer token)
    API-->>SPA: Fresh user payload
    Note over SPA,API: Protected routes also send role:admin/caissier/client
```

## Entity relationships (core)

```mermaid
erDiagram
    USERS ||--o| CUSTOMERS : "optional client profile"
    USERS ||--o{ SALES : "cashier"
    USERS ||--o{ REGISTER_SHIFTS : opens
    USERS ||--o{ STOCK_MOVEMENTS : performs
    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ SALE_ITEMS : "sold as"
    SALES ||--|{ SALE_ITEMS : contains
    SALES ||--|{ PAYMENTS : "cash or card"
    SALES ||--o{ SALE_REQUESTS : "cancel/refund"
    CUSTOMERS ||--o{ SALES : "loyalty buyer"
    SUPPLIERS ||--o{ PURCHASE_ORDERS : receives
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_ITEMS : contains
    PRODUCTS ||--o{ PURCHASE_ORDER_ITEMS : ordered
    PRODUCTS ||--o{ STOCK_MOVEMENTS : tracked by
    USERS ||--o{ HELD_SALES : "parks"
    USERS ||--o{ FEEDBACK : writes
    USERS ||--o{ NOTIFICATIONS : receives
    SETTINGS ||--o| STORE : configures
```

## Reporting & reversal flow (step 4)

```mermaid
sequenceDiagram
    actor Admin
    participant SPA as React admin screens
    participant API as Laravel API
    participant RS as ReportService
    participant SS as SaleService
    participant DB as MySQL

    Admin->>SPA: Open dashboard / reports
    SPA->>API: GET /api/admin/dashboard or /reports/*
    API->>RS: Aggregate sales, payments, products
    RS->>DB: Read-only queries (date range)
    RS-->>SPA: KPIs, chart series, tables
    Admin->>SPA: Export CSV / XLSX / PDF
    SPA->>API: GET /api/admin/reports/export (blob)
    API->>RS: Build file in memory
    API-->>SPA: Attachment download

    Admin->>SPA: Cancel/refund sale or review request
    SPA->>API: POST /api/admin/sales/{id}/cancel|refund
    API->>SS: reverse(sale, action, admin, reason)
    SS->>DB: BEGIN; lock sale, products, customer, shift
    SS->>DB: Restore stock + stock_movements; update statuses
    SS->>DB: Roll back loyalty, payments and shift totals
    SS->>DB: COMMIT
    API-->>SPA: Updated sale + message
```

## Client space & loyalty flow (step 5)

```mermaid
sequenceDiagram
    actor Client
    participant SPA as React client screens
    participant API as Laravel API
    participant DB as MySQL

    Client->>SPA: Sign in with client account
    SPA->>API: GET /api/client/dashboard
    API->>DB: Scope customer by authenticated user_id
    API->>DB: Read sales count, loyalty, promotions, notifications
    API-->>SPA: KPIs, recent purchases, unread count

    Client->>SPA: Open purchases / receipt
    SPA->>API: GET /api/client/purchases?from&to&status
    API-->>SPA: Paginated own sales
    SPA->>API: GET /api/client/purchases/{id}/receipt
    API->>DB: Verify sale.customer_id belongs to user
    API-->>SPA: PDF blob

    Client->>SPA: Send feedback / mark notification read
    SPA->>API: POST /api/client/feedback or /notifications/{id}/read
    API->>DB: Write with authenticated user_id
    API-->>SPA: Confirmation + refreshed list
```

## Colour system

| Token | Hex | Usage |
|---|---|---|
| Primary | `#2563EB` | Actions, focus, active navigation |
| Dark slate | `#0F172A` | Text, dark-mode canvas, login gradient |
| Light gray | `#F1F5F9` | App canvas, muted surfaces |
| White | `#FFFFFF` | Cards and form surfaces |

Dark mode reuses slate shades (`#1E293B`, `#334155`, `#475569`, `#CBD5E1`) and blue shades (`#60A5FA`, `#172554`). No other hue families are used.
