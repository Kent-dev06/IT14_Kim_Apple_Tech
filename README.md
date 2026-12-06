# Kim Apple Tech Repair Management System

Laravel 13 application for repair appointments, front-desk intake, technician assignment, and analytics.

## Docker Setup (PostgreSQL 16)
1. Start containers: `docker compose up -d --build`
2. Open `http://localhost:8000/login` after `http://localhost:8000/health` returns `ok`.

## Demo Accounts (`Password123!`)
- **Admin:** `demo.admin@example.test`
- **Clerk:** `demo.clerk@example.test`
- **Technician:** `marco.tech@example.test` (Laptop), `carlo.tech@example.test` (Mobile)
- **Customer:** `alex.sample@example.test`, `jamie.example@example.test`

## Local Setup & Tests
Run `composer install && cp .env.example .env && php artisan key:generate && npm ci && npm run build && php artisan migrate --seed`, then `php artisan test`.
