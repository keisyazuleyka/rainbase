<div align="center">

# Installation & Configuration — Rainbase Outdoor

[← Back to README](../README.md) · [System Architecture](./ARCHITECTURE.md) · [Database & ERD](./DATABASE.md)

</div>

---

## 1. Prerequisites

Ensure the following tools are installed locally:

- **PHP** `8.3+` (with `pdo_mysql`, `gd`, `mbstring`, `openssl`, `fileinfo`)
- **Composer** `2.x`
- **MySQL** `8.0+` (or MariaDB compatible)
- **Node.js** `20+` & **npm**

---

## 2. Local Setup

```bash
# 1. Clone the repository
git clone <your-repository-url> rainbase
cd rainbase

# 2. Install PHP & Node dependencies
composer install
npm install

# 3. Create environment file and generate app key
cp .env.example .env
php artisan key:generate
```

---

## 3. Environment Configuration

Update `.env` with your local MySQL connection and optional integration keys (keep all credentials out of version control):

```dotenv
APP_NAME="Rainbase Outdoor"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rainbase
DB_USERNAME=<your-mysql-user>
DB_PASSWORD=<your-mysql-password>

# Optional: Payment gateway (set PAYMENT_SIMULATOR=false in production)
PAYMENT_SIMULATOR=true
PAYMENT_SERVER_KEY=<your-gateway-server-key>

# Optional: Google Maps Places & Google OAuth
GOOGLE_MAPS_API_KEY=
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
```

---

## 4. Database Migration, Seeding & Asset Build

```bash
# Run migrations and populate sample catalog, brands, packages & delivery zones
php artisan migrate --seed

# Build frontend assets (Tailwind CSS v4 + Alpine.js via Vite)
npm run build
```

Start the local development server:

```bash
php artisan serve
```

> **Note:** For production deployments, run `php artisan schedule:run` every minute via cron so expired unpaid bookings release reserved inventory automatically, and replace all default demo passwords and placeholder store coordinates in Admin Business Settings.

---

## 5. Running Automated Tests

The feature test suite (`tests/Feature/RainbaseRentalTest.php`) runs against an isolated in-memory database configured in `phpunit.xml` and verifies authorization, availability locking, per-size stock, delivery quotes, payment deadlines, webhooks, return penalties, brand filters, and order tracking:

```bash
php artisan test
```

---

<div align="center">

[← Back to README](../README.md) · [System Architecture](./ARCHITECTURE.md) · [Database & ERD](./DATABASE.md)

</div>
