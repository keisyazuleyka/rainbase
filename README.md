<div align="center">

<img src="./docs/images/banner.svg" alt="Rainbase Outdoor Banner" width="100%">

<br><br>

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3.17-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-8-646CFF?style=flat-square&logo=vite&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-253D32?style=flat-square)

<p>
  <strong>A full-stack outdoor &amp; camping equipment rental management system built with Laravel, MySQL, Tailwind CSS, and Alpine.js.</strong>
</p>

[Overview](#-project-overview) ·
[Features](#-key-features) ·
[Screenshots](#-application-screenshots) ·
[Tech Stack](#-technology-stack) ·
[Architecture & ERD](#-architecture--database) ·
[Installation](#-installation)

</div>

---

## 📌 Project Overview

**Rainbase Outdoor** is an end-to-end equipment rental platform tailored for an outdoor gear business operating in **Bogor & Jabodetabek**, Indonesia. Rather than a generic e-commerce template, it models real rental operations across three distinct roles (**Customer**, **Staff**, and **Admin**) backed by a normalized relational database.

### Core Business Rules

- **Website-First Booking:** Customers browse live inventory, select rental dates/times, and check out on the web. WhatsApp is dedicated exclusively to pre-rental consultation and overdue return reminders.
- **Date-Range & Per-Size Stock Locking:** Availability is computed per rental window (`Available = Total - Overlapping Active - Maintenance - Unavailable`), with database row locking (`lockForUpdate`) to prevent double-booking and per-size tracking (`S–XXL`, `38–44`, or custom capacities).
- **Separate Deposit & Revenue Accounting:** Security deposits (`received`, `held`, `refunded`, `deducted`) and delivery fees are recorded separately from rental revenue.
- **Automated Late Return Penalty:** Overdue returns are automatically billed at **Rp10,000 per hour** (`CEILING(late_minutes / 60) × Rp10,000`).
- **In-House Rainbase Delivery:** Supports **Ambil Sendiri** (store pickup) and **Delivery Rainbase** (zone-based kilometer pricing up to 30 km from the Bogor origin), plus **Return Mandiri** or **Pickup oleh Rainbase** on return.

---

## ✨ Key Features

<table>
<tr>
<td width="33%" valign="top">

### 🏕️ Customer Storefront
- Homepage with **Brand Pilihan** marquee, **8 main categories**, recommended & newest gear
- Multi-filter catalog (category, brand, product type, size, price range, date availability)
- Product detail with official brand logo, per-size stock & WhatsApp consultation link
- **Camping & Tektok Packages** tied to live component stock
- Session cart & checkout (DP 50% or Full, QRIS / VA / Bank Transfer / Debit / Cash)
- Server-enforced payment deadlines & automatic stock release on expiry
- Public & authenticated **Order Tracking** (`/lacak`) + printable invoices

</td>
<td width="33%" valign="top">

### 🧰 Staff Operations
- Operational dashboard: today's pickups, returns, pending preparations & overdue alerts
- 2-step handover workflow: **Prepare Units** (`confirmed` → `ready_for_pickup`) → **Pickup Checklist** (`rented`)
- Return inspection form with automatic late penalty calculation & accessory verification
- Unified **Delivery & Return Pickup** dispatch board with status history
- Offline payment recording & one-click **WhatsApp Overdue Reminder**

</td>
<td width="33%" valign="top">

### 📊 Admin Management
- Business overview: rental revenue chart, top products, booking & delivery schedules
- Full CRUD for products, categories, **brands** (logos, marquee, active status), **product types**, packages & vouchers
- Serialized physical unit inventory (`available`, `reserved`, `rented`, `maintenance`, `damaged`, `lost`)
- Damage reports, maintenance logs & deposit settlement ledger
- Unified **Transaction History**, CSV/report exports & 12-month analytics
- Configurable business info, Google Maps coordinates, payment deadlines & delivery zones

</td>
</tr>
</table>

---

## 📸 Application Screenshots

### Customer Experience

<table>
  <tr>
    <td width="50%" align="center">
      <img src="./docs/images/customer-home.png" alt="Customer Homepage & Brand Marquee" width="100%">
      <br><sub><b>Homepage</b> — Hero search, Brand Pilihan marquee &amp; 8 equipment categories</sub>
    </td>
    <td width="50%" align="center">
      <img src="./docs/images/customer-catalog.png" alt="Equipment Catalog & Filters" width="100%">
      <br><sub><b>Catalog</b> — Multi-filter by category, brand, product type, size &amp; rental dates</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="./docs/images/customer-product.png" alt="Product Detail & Size Selection" width="100%">
      <br><sub><b>Product Detail</b> — Brand badge, per-size stock selector &amp; live price calculator</sub>
    </td>
    <td width="50%" align="center">
      <img src="./docs/images/customer-checkout.png" alt="Checkout & Delivery Options" width="100%">
      <br><sub><b>Checkout</b> — Pickup/Delivery options, payment methods &amp; DP 50% / Full breakdown</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="./docs/images/customer-packages.png" alt="Camping & Tektok Packages" width="100%">
      <br><sub><b>Packages</b> — Configurable Camping &amp; Tektok bundles synced to unit stock</sub>
    </td>
    <td width="50%" align="center">
      <img src="./docs/images/customer-track.png" alt="Order & Delivery Tracking" width="100%">
      <br><sub><b>Order Tracking (<code>/lacak</code>)</b> — Live booking &amp; delivery progress timeline</sub>
    </td>
  </tr>
</table>

### Admin & Staff Dashboards

<table>
  <tr>
    <td width="50%" align="center">
      <img src="./docs/images/admin-dashboard.png" alt="Admin Overview Dashboard" width="100%">
      <br><sub><b>Admin Dashboard</b> — Revenue chart, active bookings, top gear &amp; delivery schedule</sub>
    </td>
    <td width="50%" align="center">
      <img src="./docs/images/admin-analytics.png" alt="Admin Business & Inventory Analytics" width="100%">
      <br><sub><b>Admin Analytics</b> — 12-month revenue comparison &amp; unit utilization metrics</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="./docs/images/staff-dashboard.png" alt="Staff Operational Dashboard" width="100%">
      <br><sub><b>Staff Dashboard</b> — Overdue return alerts, daily pickups/returns &amp; recent payments</sub>
    </td>
    <td width="50%" align="center">
      <img src="./docs/images/staff-delivery.png" alt="Staff Delivery & Pickup Management" width="100%">
      <br><sub><b>Delivery Dispatch</b> — Outbound delivery &amp; return pickup tasks with status history</sub>
    </td>
  </tr>
</table>

---

## 🛠️ Technology Stack

| Layer | Technology | Usage |
|---|---|---|
| **Backend** | PHP 8.3+, Laravel 13 | Routing, Eloquent ORM, RBAC middleware, transactional services, scheduled expiry |
| **Database** | MySQL 8.0 | Normalized relational schema (27+ tables), row-level locking (`lockForUpdate`) |
| **Frontend** | Blade, Tailwind CSS v4, Alpine.js | Responsive UI, searchable dropdowns, live availability & price calculators |
| **Build & Tooling** | Vite 8, Laravel Pint | Asset bundling and code style formatting |
| **Integrations** | Laravel Socialite, WhatsApp Click-to-Chat, Google Maps | Optional Google OAuth, consultation/overdue WA links, store & delivery mapping |
| **Testing** | PHPUnit 12 | Feature test suite covering auth, concurrency, penalties, webhooks & tracking |

---

## 🧭 Architecture & Database

Detailed technical documentation is organized inside [`docs/`](./docs):

| Document | Description |
|---|---|
| [**System Architecture**](./docs/ARCHITECTURE.md) | Layered MVC + Service structure, 3-role RBAC, booking & delivery state machines |
| [**Database & ERD**](./docs/DATABASE.md) | Mermaid Entity Relationship Diagram and full table/column reference |
| [**Installation Guide**](./docs/INSTALLATION.md) | Prerequisites, `.env` setup, migrations, Vite build, and test execution |

---

## 🚀 Installation

```bash
# Clone & install dependencies
git clone <your-repository-url> rainbase
cd rainbase
composer install
npm install

# Configure environment & key
cp .env.example .env
php artisan key:generate

# Migrate, seed sample catalog & build frontend assets
php artisan migrate --seed
npm run build

# Run test suite & start server
php artisan test
php artisan serve
```

See the full [**Installation & Configuration Guide**](./docs/INSTALLATION.md) for MySQL `.env` settings, optional Google Maps/OAuth keys, and production scheduler setup.

---

## 📄 License

This project is open-sourced software licensed under the [MIT License](https://opensource.org/licenses/MIT).
