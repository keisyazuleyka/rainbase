<div align="center">

# Database Architecture & ERD — Rainbase Outdoor

[← Back to README](../README.md) · [System Architecture](./ARCHITECTURE.md) · [Installation Guide](./INSTALLATION.md)

</div>

---

## 1. Entity Relationship Diagram

Rainbase Outdoor uses a normalized relational **MySQL 8** schema across 27+ application tables with foreign-key constraints, status history audit trails, and transactional stock locking.

```mermaid
erDiagram
    users ||--o{ bookings : places
    users ||--o{ notifications : receives

    categories ||--o{ products : contains
    categories ||--o{ product_types : defines
    brands ||--o{ products : manufactures
    product_types ||--o{ products : classifies

    products ||--o{ product_units : "has physical units"
    products ||--o{ package_items : "included in"
    packages ||--o{ package_items : contains

    vouchers ||--o{ bookings : discounts
    bookings ||--o{ booking_items : contains
    bookings ||--o{ booking_status_histories : logs
    bookings ||--o{ booking_fulfillment_histories : logs
    bookings ||--o{ payments : "paid via"
    bookings ||--o| invoices : generates
    bookings ||--o| deposits : holds
    bookings ||--o{ deliveries : schedules
    bookings ||--o{ rental_checklists : verifies
    bookings ||--o| rental_returns : records

    payments ||--o{ payment_status_histories : logs
    payments ||--o{ transactions : allocates
    deliveries ||--o{ delivery_status_histories : logs

    product_units ||--o{ rental_checklists : checked_in
    product_units ||--o{ damage_reports : "reported for"
    product_units ||--o{ maintenance : "serviced in"
```

---

## 2. Core Table Groups

### Catalog, Brands & Physical Inventory

| Table | Purpose | Key Columns |
|---|---|---|
| `categories` | Exactly 8 main equipment categories | `name`, `slug`, `image`, `sort_order` |
| `brands` | Outdoor equipment brands with official logos | `name`, `slug`, `logo`, `is_active`, `is_featured`, `show_in_marquee`, `sort_order` |
| `product_types` | Category-scoped equipment types (e.g., *Sepatu Hiking*, *Tenda Dome*) | `category_id`, `name`, `slug`, `is_active`, `sort_order` |
| `products` | Rental catalog items with pricing & variant configuration | `category_id`, `brand_id`, `product_type_id`, `price_per_day`, `deposit`, `has_sizes`, `size_type`, `size_options` |
| `product_units` | Individual serialized physical units tracked by size & status | `product_id`, `code`, `size`, `condition`, `status` (`available`, `reserved`, `rented`, `maintenance`, `damaged`, `lost`) |
| `packages` / `package_items` | Configurable Camping & Tektok bundles tied to live unit stock | `category` (`camping` \| `tektok`), `price_per_day`, `deposit`, `quantity`, `size` |

### Bookings, Fulfillment & Tracking

| Table | Purpose | Key Columns |
|---|---|---|
| `bookings` | Master rental order with period, fees, and separate status fields | `code` (`RB-YYYYMMDD-XXX`), `status`, `payment_status`, `fulfillment`, `return_method`, `pickup_at`, `return_at`, `expires_at` |
| `booking_items` | Line items for rented products or packages | `booking_id`, `product_id`, `package_id`, `size`, `quantity`, `unit_price`, `subtotal` |
| `booking_status_histories` | Immutable audit trail of booking lifecycle transitions | `booking_id`, `from_status`, `to_status`, `user_id`, `note` |
| `booking_fulfillment_histories` | Audit log when customer or admin changes pickup/delivery method | `booking_id`, `from_method`, `to_method`, `old_fee`, `new_fee`, `reason` |
| `deliveries` / `delivery_status_histories` | Outbound delivery & return-pickup dispatch tasks and timeline | `booking_id`, `type` (`outbound` \| `return_pickup`), `staff_id`, `distance_km`, `fee`, `status` |
| `delivery_zones` | Admin-configurable kilometer distance tiers for Bogor & Jabodetabek | `min_km`, `max_km`, `fee`, `is_active` |

### Payments, Deposits & Ledger

| Table | Purpose | Key Columns |
|---|---|---|
| `payments` / `payment_status_histories` | Online & offline payment attempts with server-side deadlines | `reference`, `method`, `channel`, `kind`, `status`, `amount`, `expires_at`, `proof_path` |
| `invoices` | Generated rental invoice numbers and snapshots | `booking_id`, `number`, `issued_at` |
| `deposits` | Security deposit tracking separate from rental revenue | `booking_id`, `amount`, `received`, `refunded`, `deducted`, `status`, `deduction_reason` |
| `transactions` | Financial ledger split by `type` (`rental`, `delivery`, `return_pickup`, `deposit_in`, `penalty`, `damage`, `refund`) | `code`, `booking_id`, `payment_id`, `type`, `amount`, `recorded_by`, `occurred_at` |

### Operations, Maintenance & Configuration

| Table | Purpose | Key Columns |
|---|---|---|
| `rental_checklists` | Pickup and return unit condition & accessory checklists | `booking_id`, `product_unit_id`, `stage` (`pickup` \| `return`), `condition`, `accessories_complete` |
| `rental_returns` | Actual return timestamps and calculated late minutes/penalties | `booking_id`, `actual_return_at`, `late_minutes`, `late_penalty`, `inspected_by` |
| `damage_reports` & `maintenance` | Unit damage logs, repair costs, and maintenance schedules | `product_unit_id`, `description`, `repair_cost`, `status`, `scheduled_at` |
| `vouchers`, `notifications`, `settings` | Promo codes, in-app customer/team notifications, and business settings | `code`, `audience`, `type`, `key`, `value` |

---

<div align="center">

[← Back to README](../README.md) · [System Architecture](./ARCHITECTURE.md) · [Installation Guide](./INSTALLATION.md)

</div>
