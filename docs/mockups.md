# UI mockups (Steps 1–5)

## Login — desktop

```
┌──────────────────────────────┬──────────────────────────────┐
│ ANIMATED BLUE / SLATE        │  [logo]     [EN ▾] [☾]       │
│ GRADIENT + BLURRED BLOBS     │                              │
│                              │  ┌────────────────────────┐  │
│   [Sellio logo tile]         │  │ Welcome back           │  │
│   SELLIO POS                 │  │ Sign in to access…     │  │
│   A faster, clearer way…     │  │                        │  │
│                              │  │ Email address          │  │
│   POS | Reports              │  │ Password   [Show]      │  │
│   Stock | Loyalty            │  │ [ Sign in ]            │  │
│                              │  │ Demo accounts          │  │
│                              │  │ Admin | Cashier | Client│ │
│                              │  └────────────────────────┘  │
└──────────────────────────────┴──────────────────────────────┘
```

- Left panel is hidden below `lg`; the form keeps a small logo and controls.
- Cards fade in, buttons lift slightly on hover and press down on click.
- `prefers-reduced-motion` disables all gradients/blob/fade animations.

## App shell

```
┌────────────┬─────────────────────────────────────────────────┐
│ [logo]     │ Page title          [EN] [☾] [user ▾]           │
│ Dashboard  ├─────────────────────────────────────────────────┤
│ POS        │                                                 │
│ Products…  │  Plain light canvas — module content            │
│ …          │                                                 │
└────────────┴─────────────────────────────────────────────────┘
```

The POS grid/tables intentionally use the plain light/dark canvas with no animated background to avoid distracting the cashier.

## POS screen (step 2, implemented)

```
┌───────────────────────────────┬──────────────────────────┐
│ Search by name/barcode        │ Cart                     │
│ [category chips]              │ Item  Qty  Price   ✕     │
│ ┌─────┐ ┌─────┐ ┌─────┐       │ …                        │
│ │prod │ │prod │ │prod │       │ Discount %  [input]      │
│ └─────┘ └─────┘ └─────┘       │ Customer   [select]      │
│                               │ Total      [ 0.00 ]      │
│                               │ [Cash] [Card] [Hold]     │
│                               │ [ Validate sale ]        │
└───────────────────────────────┴──────────────────────────┘
```

- Searching a barcode filters the grid instantly (200 ms debounce).
- Checkout opens a payment dialog with cash/card, amount received and live change.
- A successful sale opens a summary modal with invoice, total, change and a PDF receipt download.
- `My sales`, `Held sales` and `Close register` share the same plain table/card styling.

## Admin — catalogue & stock (step 3, implemented)

```
┌──────────────────────────────────────────────────────────────────┐
│ Products                                    [+ New product]      │
│ ┌───────────┐ ┌────────────┐ ┌──────────────┐                    │
│ │ Search    │ │ Category ▾ │ │ ☐ Low stock  │                    │
│ └───────────┘ └────────────┘ └──────────────┘                    │
├──────────────────────────────────────────────────────────────────┤
│ Image │ Name/Barcode │ Category │ Price │ Stock │ Active │ …    │
│ [img] │ Water 1.5L   │ Beverages│ 5.00  │ 120   │ Yes    │ Edit │
│  —    │ Cola 33cl    │ Beverages│ 7.50  │ 8     │ Yes    │ Edit │
├──────────────────────────────────────────────────────────────────┤
│ 12 products                                  [Back] 1 / 1 [Next] │
└──────────────────────────────────────────────────────────────────┘
```

- Low-stock numbers use the primary blue only — no red/green/amber status colours.
- Product modal groups identity, pricing/promotion, stock and image fields; saving uploads the image when selected.
- Stock screen stacks two cards: current levels with `Adjust stock`, then a movement history with neutral type badges.

## Admin — purchase orders & settings (step 3, implemented)

```
┌──────────────────────────────────────────────────────────────────┐
│ Purchase orders                            [+ New order]         │
│ [Search] [Status ▾] [Supplier ▾]                                 │
├──────────────────────────────────────────────────────────────────┤
│ Order #       │ Supplier │ Date │ Status  │ Items │ Total │ …    │
│ PO-2026…      │ Global   │ …    │ ordered │ 2     │ 80.00 │ Rec. │
├──────────────────────────────────────────────────────────────────┤
│ New order modal                                                  │
│ Supplier ▾      Status ▾       Order date   Expected date        │
│ Items [+ Add item]                                               │
│  Product ▾   Qty   Unit cost   Remove                            │
│  Line total: 80.00                          Total: 80.00          │
│ Notes [________________]                                          │
├──────────────────────────────────────────────────────────────────┤
│ Receive modal: one row per line with remaining + received inputs │
└──────────────────────────────────────────────────────────────────┘
```

- Received orders lock editing/deleting; the UI disables those actions and the API returns `422`.
- Settings is a centred single card with store identity, tax/currency, receipt format and loyalty rate.
- All admin tables use the same fade-in cards, hover lift and reduced-motion rules as the rest of the app.

## Admin — dashboard (step 4, implemented)

```
┌──────────────┬──────────────┬──────────────┬──────────────┬──────────────┐
│ Revenue today│ Sales today  │ Avg basket   │ Low stock    │ Active cash. │
│   1,284.00   │      42      │   30.57      │      3       │      2       │
└──────────────┴──────────────┴──────────────┴──────────────┴──────────────┘
┌──────────────────────────────────────────┬───────────────────────────────┐
│ Revenue trend (14 days)        View all →│ Payment methods               │
│        ╱╲    ╱╲                          │  ◉ Cash      820.00           │
│    ╱╲╱   ╲╱    ╲___                      │  ◌ Card      464.00           │
└──────────────────────────────────────────┴───────────────────────────────┘
┌──────────────────────────────────────────┬───────────────────────────────┐
│ Recent sales                  View all → │ Top products       View all → │
│ Invoice | Date | Cashier | Total | Status│ ████████████ Water 1.5L      │
│ INV-…   | …    | …       | 30.00 | ✓      │ ███████ Cola 33cl             │
└──────────────────────────────────────────┴───────────────────────────────┘
┌──────────────────────────────────────────┐
│ Low-stock alert               View all → │
│ Product | In stock | Alert threshold     │
│ Cola    |    8     |       10            │
└──────────────────────────────────────────┘
```

- Charts use only `#2563EB`, `#0F172A` and slate/gray shades; no success/error hues.
- Every KPI/chart card links into the matching admin module or report.

## Admin — reports & sales supervision (step 4, implemented)

```
┌──────────────────────────────────────────────────────────────────┐
│ Reports                                                          │
│ Period [Daily ▾]  From [2026-10-23]  To [2026-11-21]             │
│                                 [CSV] [Excel] [PDF]             │
├──────────────────────────────────────────────────────────────────┤
│ Period revenue 1,284.00 │ Completed sales 42 │ 2026-10-23 → …   │
│ Revenue trend (area chart)                                       │
├──────────────────────────────────┬───────────────────────────────┤
│ Top products (horizontal bars)   │ Cashier performance table     │
└──────────────────────────────────┴───────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│ Sales                                                            │
│ [ Sales ] [ Change requests • ]                                  │
│ [Search] [Status ▾] [Cashier ▾] [From] [To]                      │
├──────────────────────────────────────────────────────────────────┤
│ Invoice | Date | Cashier | Items | Total | Status | Actions      │
│ INV-…   | …    | …       | 2     | 30.00 | ✓      | Details      │
│                                                Receipt Cancel Refund│
├──────────────────────────────────────────────────────────────────┤
│ Details modal: items, subtotal/discount/tax/total, payment method │
│ Cancel / Refund modal: reason [________________] (min. 5 chars)   │
│ Change requests tab: type, cashier, reason → Approve / Reject     │
└──────────────────────────────────────────────────────────────────┘
```

- Approved requests apply the same reversal logic as direct cancel/refund; rejected requests only change status.
- Exports and receipts are downloaded as real files from the API blob response.
- RTL mirrors filters/tables while charts keep `dir="ltr"` for readable numbers and axes.

## Client space (step 5, implemented)

```
┌──────────────────────────────────────────────────────────────────┐
│ Hello, Demo Client                   [My purchases] [Loyalty]   │
│ Your purchases, rewards and store updates in one place.         │
├─────────┬─────────┬─────────┬─────────┬──────────────────────────┤
│ Points  │ Tier    │ Purchases│ Promos │ Unread messages          │
│  180    │ Silver  │    2    │   1    │          2               │
├──────────────────────────────────────┬───────────────────────────┤
│ Recent purchases          View all →│ Notifications             │
│ Invoice | Date | Items | Total | St. │ ● Welcome to Sellio       │
│ DEMO-…  | …    |   3   | 84.00 | ✓   │ ● New promotion available  │
├──────────────────────────────────────┴───────────────────────────┤
│ My profile: name | phone | address | date of birth | [ Save ]    │
└──────────────────────────────────────────────────────────────────┘

┌──────────────────────────────┬──────────────────────────────┐
│ LOYALTY POINTS               │ Next tier: Gold              │
│ 180                          │ ████████░░░ 120 to go        │
│ Current tier: Silver         │ Purchases: 2  Earned: 180    │
├──────────────────────────────┴──────────────────────────────┤
│ Available rewards                                            │
│ 5% off next purchase   [Available]  100 pts                 │
│ 10% off next purchase  [Locked]     250 pts (70 to go)      │
└──────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│ Current promotions                                               │
│ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐              │
│ │ [product img]│ │ [product img]│ │ [sellio logo]│              │
│ │ Orange Juice │ │ Coffee       │ │ Snack        │              │
│ │ −25% 15.00   │ │ −10% 9.00    │ │ −5% 5.00     │              │
│ └──────────────┘ └──────────────┘ └──────────────┘              │
└──────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│ Tell us what you think                                           │
│ Rating  ★ ★ ★ ★ ☆                                               │
│ Message [________________________________________]               │
│ [ Send feedback ]                                                │
│ Your feedback: ★★★★★ Fast checkout…   [Reviewed]                │
└──────────────────────────────────────────────────────────────────┘
```

- Tier progress and reward badges use only primary blue and slate; no semantic colour hues.
- Rating stars are marked `dir="ltr"` so they render consistently in Arabic RTL mode.
- Receipts are streamed as PDF blobs after a server-side ownership check.
