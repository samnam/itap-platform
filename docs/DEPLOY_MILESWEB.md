# Deploying the iTap backend to MilesWeb (cPanel)

Target: `api-staging.itap.qa` first, then production (`app.itap.qa`) after testing with the apps.

## 1. Requirements to confirm on the plan

| Need | Why | Check in cPanel |
|---|---|---|
| PHP **8.3 or 8.4** | Locked dependencies need PHP ≥ 8.3 | *Select PHP Version* / *MultiPHP Manager* |
| PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd` or `imagick`, `zip`, `bcmath`, `intl`, `sodium` | Laravel, Excel import/export, images | *Select PHP Version → Extensions* |
| `proc_open` enabled | Apple Wallet pass signing (OpenSSL) | PHP *disable_functions* must not list it |
| `openssl` command-line tool | Wallet pass signing | ask support |
| MySQL 8 / MariaDB 10.6+ | Data | *MySQL Databases* |
| Cron jobs | Scheduler and queue | *Cron Jobs* |
| SSH / Terminal access | `composer`, `artisan` | *Terminal* |
| Redis | **Optional**: set `ANALYTICS_BUFFER=database` without it | — |

## 2. Layout on the server

```
/home/<account>/itap/            ← repository checkout (backend/ inside)
/home/<account>/itap/backend/public  ← document root of api-staging.itap.qa
```

In cPanel *Domains*, create `api-staging.itap.qa` with **document root** `itap/backend/public`. Never point a domain at `backend/` itself (that would expose `.env`).

## 3. First install

```bash
cd ~/itap/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env          # then edit, see section 4
php artisan key:generate
php artisan storage:link
```

Database: create a database and user in *MySQL Databases*, then load the structure and data:

```bash
# Fresh structure (matches production exactly) + newer migrations:
mysql -u USER -p DBNAME < database/schema/mysql-schema.sql
php artisan migrate --force
# Or, for the real data: import the production dump instead, then `php artisan migrate --force`.
```

## 4. `.env` settings

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api-staging.itap.qa

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

ANALYTICS_BUFFER=database      # no Redis needed
QUEUE_CONNECTION=database      # jobs (AI video, lead emails) run from cron, see 5
CACHE_DRIVER=file              # or database
CORS_ALLOWED_ORIGINS=https://itap.qa,https://admin.itap.qa,https://in.itap.qa,https://co.itap.qa,https://dashboard-staging.itap.qa

REVIEW_ACCOUNT_EMAIL=          # store review account, optional
REVIEW_ACCOUNT_OTP=
ALLOW_DEMO_DATA=false
AI_ANIMATIONS_PER_DAY=3
```

Plus the external services (mail, Firebase, Google/Apple sign-in, AI, Apple Wallet). Names are in `.env.example` and `docs/wallet-pass.md`. **Never commit real values.** Keep Wallet certificates under `storage/app/` (not web-accessible).

## 5. Cron jobs (cPanel → Cron Jobs)

cPanel can't keep a worker running, so both the scheduler and the queue run from cron every minute:

```
* * * * * cd ~/itap/backend && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd ~/itap/backend && php artisan queue:work --stop-when-empty --max-time=55 --timeout=660 >> /dev/null 2>&1
```

- The scheduler runs `analytics:process` every 30 seconds and the lead summary emails.
- AI video jobs can take up to ~10 minutes; `--timeout=660` allows that. Long jobs may overlap the next cron run, which is fine (each job is taken by one worker).

## 6. Security checklist after deploy

- `https://api-staging.itap.qa/.env` → must be **404/403**.
- `https://api-staging.itap.qa/_ignition/health-check` → **404** (`APP_DEBUG=false`).
- A file under `/storage/` ending in `.php` → **403** (rules in `public/.htaccess`).
- `php artisan itap:expire-default-passwords --dry-run` → see `docs/PHASE1_FINDINGS.md` before running it for real.

## 7. Updating

```bash
cd ~/itap && git pull
cd backend && composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 8. Switching production over (later)

1. Put the old server in read-only/maintenance, dump its database.
2. Import into MilesWeb, `php artisan migrate --force`, run the security checklist.
3. Point `app.itap.qa` (and `in.itap.qa`, `co.itap.qa`) DNS at MilesWeb; keep TTL low beforehand.
4. Existing app logins keep working: password hashes and login tokens are in the database.
