# Kim Apple Tech - Team Setup & Development Guide

Smartphone & laptop repair management system built with **Laravel 13**, **PHP 8.4**, **PostgreSQL 16**, and **Bootstrap 5.3**.

## 1. Docker Quick Start (Recommended)

    git clone git@github.com:Kent-dev06/IT14_Kim_Apple_Tech.git
    cd IT14_Kim_Apple_Tech
    docker compose up -d --build

App runs at `http://localhost:8000` (`/health` returns `ok`). `SEED_ON_BOOT=true` runs migrations and demo seeders automatically.

## 2. Local Setup (Without Docker)

    cp .env.example .env && composer install && php artisan key:generate
    npm install && npm run build && php artisan migrate --seed && php artisan serve

## 3. Running Tests

    DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test

## 4. Roles & Demo Accounts

Passwords come from `.env` (`MAIN_ADMIN_PASSWORD`, `DEMO_*_PASSWORD`):

- **Admin:** `demo.admin@example.test` (`/repair`, `/repair/admin`, `/repair/admin/reports`)
- **Clerk:** `demo.clerk@example.test` (`/repair`, `/repair/reports`)
- **Technician (Laptop):** `marco.tech@example.test` (`/repair/technician`)
- **Technician (Mobile):** `carlo.tech@example.test` (`/repair/technician`)
- **Customer:** `alex.sample@example.test` (`/repair`)

## 2. Local Development (Without Docker)

