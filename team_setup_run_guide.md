# Kim Apple Tech — Team Setup & Run Guide

This guide covers how to set up and run the **Kim Apple Tech Repair Management System** (Laravel 13, PHP 8.4, PostgreSQL 16) on Windows, macOS, or Linux.

---

## Option 1: Docker Setup (Recommended)

You do **not** need PHP, Composer, Node.js, or PostgreSQL installed locally. You only need **Git** and **Docker Desktop** (on Windows, ensure **WSL 2 integration** is enabled in Docker Desktop settings).

### 1. Clone the repository

```bash
git clone https://github.com/Kent-dev06/kim_apple_tech_it14.git
cd kim_apple_tech_it14
```

*(If testing before the pull request is merged into `main`, switch to the feature branch first: `git checkout feat/docker-ci-and-schema`.)*

### 2. Build and start the containers

```bash
docker compose up -d --build
```

This starts two containers:
- `kim_apple_tech_app` — PHP 8.4 + Apache web server (builds Vite frontend assets, runs database migrations, and seeds demo accounts automatically on boot)
- `kim_apple_tech_db` — PostgreSQL 16 database

### 3. Verify and open the app

1. Check container health:
   ```bash
   docker compose ps
   ```
2. Confirm `http://localhost:8000/health` returns `ok`.
3. Open **`http://localhost:8000/login`** in your browser.

### Port conflict fix (if `8000` or `5432` is already in use)

Override the host ports inline without editing `docker-compose.yml`:

```bash
APP_PORT=8080 DB_FORWARD_PORT=5433 docker compose up -d --build
```

Then open **`http://localhost:8080/login`**.

---

## Option 2: Local Setup Without Docker (Laragon / Local PHP)

Use this option if you prefer running directly on **Laragon** (Windows) or native **PHP 8.4+ / Node.js 22+**.

### 1. Clone and install dependencies

```bash
git clone https://github.com/Kent-dev06/kim_apple_tech_it14.git
cd kim_apple_tech_it14
composer install
cp .env.example .env
php artisan key:generate
npm ci && npm run build
```

*(On Windows Command Prompt, use `copy .env.example .env` instead of `cp`.)*

### 2. Configure `.env`

Update your database credentials in `.env` (MySQL/Laragon, PostgreSQL, or SQLite) and add the four required demo password variables (minimum 8 characters each):

```env
DEMO_ADMIN_PASSWORD=Password123!
DEMO_CLERK_PASSWORD=Password123!
DEMO_TECHNICIAN_PASSWORD=Password123!
DEMO_CUSTOMER_PASSWORD=Password123!
```

*Tip for quick SQLite local setup:* Set `DB_CONNECTION=sqlite`, remove the `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` lines, and create an empty `database/database.sqlite` file.

### 3. Migrate, seed, and start the server

```bash
php artisan migrate --seed
php artisan serve
```

Open **`http://127.0.0.1:8000/login`** in your browser.

---

## Demo Accounts

All seeded demo accounts use **`Password123!`** by default:

| Role | Email | Password | Portal & Purpose |
| :--- | :--- | :--- | :--- |
| **Admin** | `demo.admin@example.test` | `Password123!` | `/repair`, `/repair/admin`, `/repair/admin/reports` — manage staff/technicians, assign tickets, view analytics |
| **Clerk** | `demo.clerk@example.test` | `Password123!` | `/repair` — confirm appointments, manage walk-ins, confirm final repair costs |
| **Technician (Laptop)** | `marco.tech@example.test` | `Password123!` | `/repair/technician` — assigned active MacBook Air M2 ticket |
| **Technician (Mobile)** | `carlo.tech@example.test` | `Password123!` | `/repair/technician` — mobile phone specialty workbench |
| **Customer (Active)** | `jamie.example@example.test` | `Password123!` | `/repair` — view active repair progress, assigned technician, and cost estimate |
| **Customer (History)** | `alex.sample@example.test` | `Password123!` | `/repair` — view completed repair history and confirmed final cost |

---

## Common Commands

- **Run automated tests (36 PHPUnit tests):**
  ```bash
  php artisan test
  ```
- **Pull latest updates from `main` (Docker):**
  ```bash
  git pull origin main && docker compose up -d --build
  ```
- **Stop Docker containers (keep database data):**
  ```bash
  docker compose down
  ```
- **Stop Docker containers and reset database volume:**
  ```bash
  docker compose down -v
  ```
- **Remove only seeded `.test` demo records (local PHP):**
  ```bash
  php artisan demo:reset --force
  ```