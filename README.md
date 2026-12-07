# Kim Apple Tech — Device Repair Management System

**Team KadongVibes** (IT14/L Laboratory Exam 2) — Kent Ryan Villanosa, Jhon Dave Ledesma, Nazvil Biadora, and Mavy Balaga.

A **Laravel 13**, **PHP 8.4**, **PostgreSQL 16**, and **Bootstrap 5.3** repair management application supporting customer appointment booking, front-desk intake, CSV bulk device import, specialty technician assignment, repair stage tracking, final cost confirmation, and printable/CSV analytics.

## Features & Role Portals

- **Customer (`/repair`):** Profile management, Smartphone/Computer device registration, appointment booking with shop-hour (`09:00–22:00`) and conflict rules, live repair status tracking, and pre-start cancellation.
- **Clerk (`/repair`, `/repair/reports`):** Customer lookup, walk-in customer onboarding, single and bulk CSV device import (`POST /repair/devices/import`), appointment confirmation/rescheduling, final repair cost confirmation, and service reports.
- **Technician (`/repair/technician`):** Dedicated workbench filtered to assigned tickets, diagnosis/parts/notes logging, and guarded repair stage transitions (`Pending` → `Received` → `Diagnosing` → `In Repair` → `Ready for Pickup`).
- **Admin (`/repair`, `/repair/admin`, `/repair/admin/reports`):** Staff/technician account provisioning with specialty tagging (`Laptop`, `Mobile`, `General`), primary/secondary technician assignment, activity audit logs, and Chart.js + CSV/print analytics.

## Docker Quick Start (PostgreSQL 16)

1. Start the application and PostgreSQL 16 containers:
   ```bash
   docker compose up -d --build
   ```
2. Verify container health (`ok`) and open the login screen:
   - Health check: `http://localhost:8000/health`
   - Login portal: `http://localhost:8000/login`

## Demo Accounts (All Passwords: `password`)

| Role | Email | Portal Route |
| :--- | :--- | :--- |
| **Admin** | `demo.admin@example.test` | `/repair`, `/repair/admin`, `/repair/admin/reports` |
| **Clerk** | `demo.clerk@example.test` | `/repair`, `/repair/reports` |
| **Technician (Laptop)** | `marco.tech@example.test` | `/repair/technician` |
| **Technician (Mobile)** | `carlo.tech@example.test` | `/repair/technician` |
| **Customer** | `alex.sample@example.test` | `/repair` |

## Local Development & Automated Tests

```bash
cp .env.example .env
composer install
php artisan key:generate
npm ci && npm run build
php artisan migrate --seed
php artisan test
```

## Lab Exam 2 Deliverables (`docs/`)

- `docs/IT14_Lab_Exam_2_MVP_Scope_Sheet.pdf` — 1-page MVP Scope Sheet with main flow, feature status, proposal changes, and PostgreSQL 16 ERD.
- `docs/kim_apple_tech_devices_import.csv` — Clean 15-row sample CSV dataset for bulk device intake and messy-file validation testing.