<div align="center">

# System Architecture — Rainbase Outdoor

[← Back to README](../README.md) · [Database & ERD](./DATABASE.md) · [Installation Guide](./INSTALLATION.md)

</div>

---

## 1. Architectural Overview

Rainbase Outdoor follows a **layered Laravel MVC + Service architecture** where controllers remain thin and domain rules live inside dedicated service classes under `app/Services/`.

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── ShopController.php          # Storefront, catalog filters, packages, order tracking (/lacak)
│   │   ├── CartController.php          # Session cart, period locking, voucher validation
│   │   ├── CheckoutController.php      # Checkout, delivery quote, booking creation
│   │   ├── PaymentController.php       # Online payment flow, proof upload, webhook handler
│   │   ├── AccountController.php       # Customer dashboard, booking detail, fulfillment change
│   │   ├── AuthController.php          # Email/password auth (modal & standalone) + Google OAuth
│   │   ├── Staff/OperationsController.php  # Daily pickup, return, delivery, offline payments
│   │   └── Admin/                      # Product, Brand, ProductType, Category, Inventory, Reports, Settings
│   └── Middleware/
│       └── EnsureRole.php              # Role-based access boundary (admin, staff, customer)
├── Models/                             # 21 Eloquent models with casts, scopes & relationships
└── Services/
    ├── AvailabilityService.php         # Date-range & per-size stock calculation + package availability
    ├── BookingService.php              # Transactional booking creation, locking, cancellation & expiry
    ├── CartService.php                 # Session-backed cart with per-size item keys
    ├── DeliveryService.php             # Bogor origin distance estimation & zone fee lookup
    ├── PaymentService.php              # Payment deadlines, idempotent webhook settlement & allocation
    ├── PenaltyCalculator.php           # CEILING(late_minutes / 60) * Rp10,000 late fee calculation
    ├── RentalService.php               # Unit preparation, pickup checklist, return inspection & deposit settle
    └── Notifier.php                    # Customer & team in-app notifications
```

---

## 2. Role-Based Access Control (RBAC)

Access is enforced by `EnsureRole` middleware and controller ownership checks:

| Role | Access Scope | Key Responsibilities |
|---|---|---|
| **Customer** | Public catalog + `/akun/*` | Browse equipment, check date/size availability, cart & checkout, track orders (`/lacak`), pay DP/full, manage profile, view invoices. |
| **Staff** | `/staff/*` | View incoming bookings, prepare physical units (`confirmed` → `ready_for_pickup`), process pickups & return checklists, manage deliveries, record offline payments, send overdue WhatsApp reminders. |
| **Admin** | `/admin/*` + `/staff/*` | Full operational access plus product/category/brand/product-type/package/voucher CRUD, physical unit inventory, damage & maintenance tracking, staff accounts, financial reports, analytics, and business/delivery settings. |

---

## 3. Booking & Operational Lifecycle

Booking status, payment status, and delivery status are **tracked independently** so partial payments, delivery dispatches, and return inspections never overwrite each other.

```mermaid
flowchart LR
    A[Pending / Waiting Payment] -->|Payment Confirmed| B[Confirmed]
    A -->|Deadline Expired| X[Expired - Stock Released]
    A -->|Cancelled| Y[Cancelled - Stock Released]
    B -->|Staff Prepares Units| C[Ready for Pickup]
    C -->|Handover & Checklist| D[Rented]
    D -->|Return Inspection| E[Returned]
    E -->|Balance & Deposit Settled| F[Completed]
```

### Key Business Invariants

- **Concurrency & Double-Booking Prevention:** `BookingService::create()` locks target `Product` rows (`lockForUpdate()`) inside a `DB::transaction`, re-verifying date-range and per-size availability before committing.
- **Per-Size Inventory Isolation:** `Pakaian & Alas Kaki` products (`has_sizes = true`) track stock per `product_units.size` (`S–XXL` or `38–44`, plus custom options for bags/tents).
- **Separate Deposit Accounting:** Security deposits are stored and settled in `deposits` (`received`, `held`, `refunded`, `deducted`) and never mixed into rental revenue.
- **Late Return Penalty:** `PenaltyCalculator` automatically computes `CEILING(late_minutes / 60) × Rp10,000` after `return_at`.
- **Idempotent Payment Webhooks:** `PaymentService::markPaid()` locks the `Payment` row and ignores duplicate gateway callbacks once `status` is `paid` or `refunded`.

---

## 4. Delivery & Return Workflow

```mermaid
flowchart TD
    M{Fulfillment Method}
    M -->|Ambil Sendiri| P1[Customer Picks Up in Bogor - Rp0]
    M -->|Delivery Rainbase| D1[Distance Estimate from Bogor Origin max 30 km]
    M -->|Tentukan Nanti| U1[Undecided - Customer Updates from Booking Detail]
    D1 --> D2[Pending -> Preparing -> Waiting Dispatch -> On The Way -> Delivered]
    P1 & D2 --> R{Return Method}
    R -->|Return Mandiri| R1[Customer Returns to Bogor Location]
    R -->|Pickup oleh Rainbase| R2[Staff Schedules Return Pickup + Separate Fee]
```

---

<div align="center">

[← Back to README](../README.md) · [Database & ERD](./DATABASE.md) · [Installation Guide](./INSTALLATION.md)

</div>
