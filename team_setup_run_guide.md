# Kim Apple Tech — Teammate Setup & Defense Guide

Device repair management system built with **Laravel 13**, **PHP 8.4**, **PostgreSQL 16**, and **Bootstrap 5.3** for **IT14/L Laboratory Exam 2** (**Team KadongVibes**).

## 1. Docker Setup (Recommended)

```bash
git clone https://github.com/Kent-dev06/IT14_Kim_Apple_Tech.git
cd IT14_Kim_Apple_Tech
docker compose up -d --build
```

- Web app: `http://localhost:8000/login`
- Health endpoint: `http://localhost:8000/health` (returns `ok`)
- Database: PostgreSQL 16 (`kim_apple_tech` on host port `5432`, user `kim_admin`, password `kim_secret_password`)
- `SEED_ON_BOOT=true` runs migrations and `DemoSeeder` automatically on container startup.

## 2. Local Host Setup (WSL / Linux Without Docker)

```bash
cp .env.example .env
composer install
php artisan key:generate
npm install && npm run build
php artisan migrate --seed
php artisan serve
```

## 3. Running the Automated Test Suite

```bash
php artisan test
```

PHPUnit runs against isolated SQLite in-memory storage (`phpunit.xml`) and verifies RBAC, scheduling rules, technician transitions, cost confirmation, notifications, CSV bulk import validation, and reports.

## 4. Demo Accounts (Password: `password`)

All seeded accounts share the password **`password`**:

- **Demo Admin:** `demo.admin@example.test` (`/repair`, `/repair/admin`, `/repair/admin/reports`)
- **Demo Clerk:** `demo.clerk@example.test` (`/repair`, `/repair/reports`)
- **Technician (Laptop):** `marco.tech@example.test` (`/repair/technician`)
- **Technician (Mobile):** `carlo.tech@example.test` (`/repair/technician`)
- **Customer:** `alex.sample@example.test` (`/repair`)
- **Secondary Customer:** `jamie.example@example.test` (`/repair`)

## 5. Testing CSV Bulk Device Import (Lab Exam 2)

1. Log in as **Clerk** (`demo.clerk@example.test`) or **Admin** (`demo.admin@example.test`) at `/repair`.
2. In the **Register device** card, upload `docs/kim_apple_tech_devices_import.csv` (15 clean rows) and click **Import CSV**.
3. Expected header format:
   ```text
   customer_email,first_name,last_name,contact_number,device_type,brand,model,serial_number
   ```
4. For messy-file tests, malformed headers are rejected immediately and invalid rows (bad email/phone, unsupported `device_type`, duplicate serial numbers, or staff email collisions) are skipped with line-by-line error feedback while valid rows still import cleanly.