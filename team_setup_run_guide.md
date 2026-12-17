# Kim Apple Tech — Team Setup, Run & Defense Debugging Guide

This guide covers everything needed to clone, run, test, and troubleshoot the application across all team machines using Docker—including quick fixes for live panel/defense demos.

## 1. Prerequisites (Every Team Machine)

* **Windows (WSL 2 + Ubuntu):**
  * Install **Docker Desktop** and ensure it is running (bottom-left status indicator shows **Engine running**).
  * In Docker Desktop, go to **Settings → Resources → WSL Integration** and enable integration for your Ubuntu distribution.
  * **Important:** Always clone and run the project inside your native Linux home directory (`~/IT14_Kim_Apple_Tech` or `~/KimAppleTechWeb`), **never** inside `/mnt/c/...` or a folder path with spaces.
* **Linux:**
  * Docker Engine + Docker Compose plugin installed (`docker compose version`).

## 2. Everyday & Defense-Day Startup (Quick Run)

Once a device has completed first-time setup, use these exact commands whenever you need to run the system:

### A. Normal Startup (No New Code Pulled)

1. Open **Docker Desktop** and wait for the engine to start.
2. Open your **Ubuntu (WSL) terminal** and go to the project folder:
   ```bash
   cd ~/IT14_Kim_Apple_Tech
   ```
3. Start the database and web containers:
   ```bash
   docker compose up -d
   ```
4. Open **`http://localhost:8000`** in your browser.

### B. Startup After Pulling Updates (`git pull`)

Because `Dockerfile` copies the codebase and compiles Vite assets directly into the image, always include `--build` after pulling new commits so updated PHP, Blade, CSS, and JS files are baked into the container:

```bash
git pull origin develop
docker compose up -d --build
docker compose exec app cp -n .env.example .env
docker compose exec app php artisan migrate
```

### C. Running Tests & Shutting Down

* **Run the automated test suite (always pass `-e APP_ENV=testing` so Docker's `APP_ENV=local` does not trigger 419 CSRF errors):**
  ```bash
  docker compose exec -e APP_ENV=testing app php artisan test
  ```
* **Stop the containers when finished (preserves all database records):**
  ```bash
  docker compose down
  ```

## 3. First-Time Setup (Brand-New Device)

### Option A: One-Command Automated Setup (Recommended)

```bash
git clone git@github.com:Kent-dev06/IT14_Kim_Apple_Tech.git
cd IT14_Kim_Apple_Tech
chmod +x setup.sh
./setup.sh
```

### Option B: Manual Step-by-Step Setup

Use this if `setup.sh` is unavailable on an older branch:

```bash
# 1. Create environment file
cp -n .env.example .env

# 2. Install Composer dependencies (no local PHP required)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html composer:2 composer install --ignore-platform-reqs

# 3. Build and start containers
docker compose up -d --build

# 4. Ensure .env exists inside the container
docker compose exec app cp -n .env.example .env

# 5. Run database migrations and seed demo accounts
docker compose exec app php artisan migrate --seed

# 6. Clear cached configuration
docker compose exec app php artisan optimize:clear
```

Open **`http://localhost:8000`** in your browser to verify the login page loads with full CSS styling.

## 4. Command Reference Table

Always run Artisan and Composer commands **inside the container** (`docker compose exec app ...`) so every laptop executes the exact same PHP 8.4 environment:

| Task | Command | When to Use |
| :--- | :--- | :--- |
| **Start containers** | `docker compose up -d` | Start the app after restarting your laptop. |
| **Rebuild containers** | `docker compose up -d --build` | After pulling changes to `Dockerfile`, `composer.json`, `package.json`, `routes/`, or `resources/`. |
| **Ensure container `.env`** | `docker compose exec app cp -n .env.example .env` | Immediately after `docker compose up -d --build` so Laravel reads `.env` cleanly. |
| **Run new migrations** | `docker compose exec app php artisan migrate` | After pulling teammate commits that add files in `database/migrations/`. |
| **Run automated tests** | `docker compose exec -e APP_ENV=testing app php artisan test` | Before pushing commits or to verify everything works during defense. |
| **Clear all caches** | `docker compose exec app php artisan optimize:clear` | After editing `.env`, `routes/`, `config/`, or Blade views if changes don't show up. |
| **Stop containers** | `docker compose down` | Stop containers cleanly (preserves database data). |

## 5. Seeded Demo Accounts (For Live Defense Walkthrough)

All demo accounts are created by `DemoSeeder` (`php artisan migrate --seed`) and share the password **`password`**:

| Role | Email | Password | Portal / Capabilities |
| :--- | :--- | :--- | :--- |
| **Admin** | `demo.admin@example.test` | `password` | Full access: Overview, Operations, Reports, User Management, Technician assignment, Final cost confirmation |
| **Clerk** | `demo.clerk@example.test` | `password` | Operations & Reports: Confirm bookings, manage repairs, CSV device import, confirm final cost |
| **Technician 1** | `marco.tech@example.test` | `password` | Technician Portal: View assigned tickets, update diagnosis/repair status, submit cost estimate |
| **Technician 2** | `carlo.tech@example.test` | `password` | Technician Portal: Secondary technician account for multi-tech assignment demos |
| **Customer 1** | `alex.sample@example.test` | `password` | Customer Portal: Book appointments, view device/repair progress, cancel pending requests |
| **Customer 2** | `jamie.example@example.test` | `password` | Customer Portal: Second customer account for isolation/notification demos |

> **Backup Admin Creation:** If demo accounts were wiped and you need an immediate Admin login during defense:
>
> ```bash
> docker compose exec app php artisan tinker --execute="\App\Models\User::updateOrCreate(['email' => 'demo.admin@example.test'], ['name' => 'Demo Admin', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'admin', 'is_active' => true]);"
> ```

## 6. Defense-Day Debugging Cheatsheet (Symptoms → Immediate Fix)

Use this lookup table if anything breaks during live testing or panel presentation:

### A. Docker & Permission Errors

1. **`permission denied while trying to connect to the docker API at unix:///var/run/docker.sock`**
   * **When it happens:** Fresh WSL/Linux setup before your user is added to the `docker` group, or Docker Desktop isn't open.
   * **Fix:**
     ```bash
     sudo usermod -aG docker $USER && newgrp docker
     ```
     *(If on Windows, also ensure Docker Desktop is open and WSL Integration is enabled.)*

2. **`docker: invalid reference format`**
   * **When it happens:** Current directory path contains spaces (e.g., `/mnt/c/Users/First Last/...`) or a broken multi-line copy-paste.
   * **Fix:** Move the repository to `~/IT14_Kim_Apple_Tech` (no spaces) and run single-line Docker commands.

3. **Port `8000` is already in use (`Bind for 0.0.0.0:8000 failed: port is already allocated`)**
   * **When it happens:** Another local server or old container is occupying port `8000`.
   * **Fix:**
     ```bash
     docker compose down
     docker compose up -d
     ```

### B. Application & Environment Errors

4. **`file_get_contents(/var/www/html/.env): Failed to open stream: No such file or directory`**
   * **When it happens:** Right after `docker compose up -d --build` if `.env` was not copied into the container yet.
   * **Fix:**
     ```bash
     cp -n .env.example .env && docker compose exec app cp -n .env.example .env
     ```

5. **`ERROR Unable to set application key. APP_KEY is already present in the environment.`**
   * **When it happens:** Running `php artisan key:generate` when `docker-compose.yml` already injects `APP_KEY` via environment variables.
   * **Fix:** **Ignore it**—your `APP_KEY` is already active and valid. Do not force-overwrite it unless sessions/cookies are broken.

6. **Unstyled page / Missing CSS or JS (`Vite manifest not found at: /var/www/html/public/build/manifest.json`)**
   * **When it happens:** Frontend assets were not compiled after cloning or editing Tailwind/Blade files.
   * **Fix:**
     ```bash
     docker compose up -d --build
     ```
     *(Or build assets directly via Node container: `docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html node:22-alpine sh -c "npm ci && npm run build"`)*

7. **Page shows old layout/routes or `500 Server Error` after `git pull`**
   * **When it happens:** Stale Laravel route, view, or config cache inside the container.
   * **Fix:**
     ```bash
     docker compose exec app php artisan optimize:clear
     ```

### C. Testing (`php artisan test`) Errors

8. **`ERROR Command "test" is not defined.`**
   * **When it happens:** The container was built with `composer install --no-dev`, stripping `nunomaduro/collision` and `phpunit/phpunit`.
   * **Fix:**
     ```bash
     docker compose exec app composer install
     docker compose exec -e APP_ENV=testing app php artisan test
     ```

9. **25 tests fail with `Expected response status code [201, ...] but received 419`**
   * **When it happens:** Running `php artisan test` without `-e APP_ENV=testing`, allowing Docker's `APP_ENV=local` to keep CSRF verification enabled during tests.
   * **Fix:**
     ```bash
     docker compose exec app php artisan config:clear
     docker compose exec -e APP_ENV=testing app php artisan test
     ```

10. **Tests pass (`PASS`) but show yellow `!` warnings (`WARN`)**
    * **When it happens:** `/var/www/html/.env` is missing inside the container while running tests.
    * **Fix:**
      ```bash
      docker compose exec app cp -n .env.example .env
      docker compose exec -e APP_ENV=testing app php artisan test
      ```

### D. Database & Seeding Reset (Clean Demo State)

11. **Database records look messy after panel testing and you need a clean slate**
    * **When it happens:** Between defense practice runs or before presenting to panelists.
    * **Fix (Wipes all tables, re-runs all migrations, and restores fresh demo accounts):**
      ```bash
      docker compose exec app php artisan migrate:fresh --seed
      ```

12. **Check if all migrations have been applied**
    * **When it happens:** Unsure if a newly pulled branch added new columns/tables.
    * **Fix:**
      ```bash
      docker compose exec app php artisan migrate:status
      ```

### E. Git Sync & Live Log Inspection

13. **`! [rejected] develop -> develop (fetch first)`**
    * **When it happens:** Remote `develop` has commits that aren't in your local branch yet.
    * **Fix:**
      ```bash
      git pull --rebase origin develop
      git push origin develop
      ```

14. **Inspect live container logs if a `500` error occurs during presentation**
    * **When it happens:** Any unexpected backend exception during live demo.
    * **Fix:**
      ```bash
      docker compose logs -n 50 app
      ```