# Installation

Source: https://laravel.com/docs/master/installation

## When to use

Create a new Laravel app on macOS, Windows, or Linux. Install PHP, Composer, the Laravel installer, Node/Bun, Herd, or Laravel Boost. Set the first database and web-root rules.

## Core API / commands / config

| Command | Purpose |
| --- | --- |
| `php.new` install (PHP 8.4) | Install PHP, Composer, and the Laravel installer |
| `composer global require laravel/installer` | Installer only, if PHP and Composer already exist |
| `laravel new example-app` | Create the app; prompts for tests, database, starter kit |
| `npm install && npm run build` | Install and compile frontend assets |
| `composer run dev` | Local server + queue worker + Vite |
| `php artisan migrate` | Run migrations (needed if not using the default SQLite file) |
| `composer require laravel/boost --dev` | Add Boost (Laravel 10–12, PHP 8.1+) |
| `php artisan boost:install` | Interactive Boost setup (IDE / agents) |
| `herd open` | Open the current app in Herd |

**php.new (restart the terminal after):**

```shell
# macOS
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.4)"

# Windows PowerShell (run as administrator)
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.4'))

# Linux
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.4)"
```

Re-run the same command to update PHP, Composer, and the installer.

**Needs:** PHP, Composer, Laravel installer, plus Node and NPM or Bun for assets.

**Config / `.env`:** files live in `config/`. Review `config/app.php` (`url`, `locale`). Default DB is SQLite at `database/database.sqlite` (created and migrated during `laravel new`).

| `.env` key | Typical MySQL value |
| --- | --- |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `laravel` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | (empty or your password) |

**Directories:** `config/`, `database/database.sqlite`, `.ai/guidelines/*` (custom Boost rules). Herd parked dirs: `~/Herd` (macOS), `%USERPROFILE%\Herd` (Windows). Apps are served on `.test`.

**Herd CLI:** `php`, `composer`, `laravel`, `expose`, `node`, `npm`, `nvm`. Herd Pro: local MySQL, Postgres, Redis, mail, logs. Local MySQL/Postgres/Redis: Herd Pro or DBngin.

## Usage (compressed)

Laravel is a progressive, scalable, agent-ready PHP framework (DI, Eloquent, queues, tests, Redis). `laravel new` scaffolds the app. Then build assets and run `composer run dev`. The app is at http://localhost:8000.

Do not commit `.env`. Each machine and server needs its own values. Serve the app from the web server’s document root (`public/`), never from a subdirectory of that root.

**Herd:** native PHP + Nginx on macOS/Windows. Parked apps auto-serve on `{folder}.test`. macOS uses dnsmasq; Windows onboarding is in the tray UI.

**Boost:** MCP tools (packages, DB, docs, browser logs, tests, Tinker), 17,000+ versioned docs, Laravel-maintained guidelines. Add `.blade.php` or `.md` under `.ai/guidelines/*`; they join Boost guidelines on `boost:install`. Boost does not force style rules by default.

**IDEs:** VS Code or Cursor + official Laravel extension (Eloquent, routes, middleware, assets, config, Inertia, Artisan). PhpStorm for Blade and deep Laravel nav. Firebase Studio for browser-based work.

**Next reads:** request lifecycle, configuration, directory structure, frontend, container, facades.

- Full stack: Blade or Inertia, routing, views, Eloquent, Livewire/Inertia, Vite.
- API backend: routing, Sanctum, Eloquent (auth and data for Next.js or mobile).

## Tips and tricks

- Prefer Herd if you want a GUI PHP stack instead of `php.new`.
- Use a starter kit at create time if you want auth scaffolding.
- Custom Boost rules go in `.ai/guidelines/*`, not in generated `CLAUDE.md` by hand.
- Herd Pro or DBngin beats installing MySQL/Postgres/Redis by hand on macOS/Windows.

## Pitfalls

- Serving Laravel from a subdirectory can expose secrets. Document root must be `public/`.
- `.env` in git exposes credentials. Keep it local (or encrypt it; see configuration).
- Non-SQLite DBs are not created for you. Create the database, then `php artisan migrate`.
- Skip the terminal restart after `php.new` and `laravel` / `php` may be missing from PATH.
- Windows `php.new` must run as administrator.
- Boost is `--dev`. Do not ship it as a production dependency.

## Short examples

```shell
laravel new example-app
cd example-app
npm install && npm run build
composer run dev
```

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=
```

```shell
cd ~/Herd
laravel new my-app
cd my-app
herd open
```

```shell
composer require laravel/boost --dev
php artisan boost:install
```
