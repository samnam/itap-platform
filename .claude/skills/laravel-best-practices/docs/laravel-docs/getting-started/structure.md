# Directory Structure

Source: https://laravel.com/docs/master/structure

## When to use

Find where a class, route, view, asset, or generated file belongs. Laravel does not require these folders; Composer autoload is the only hard rule. Default layout is the usual starting point.

## Core API / commands / config

| Command | Creates / uses |
| --- | --- |
| `php artisan list make` | All `make:*` generators |
| `php artisan make:command` | `app/Console` |
| `php artisan make:channel` | `app/Broadcasting` |
| `php artisan make:event` / `event:generate` | `app/Events` |
| `php artisan make:exception` | `app/Exceptions` |
| `php artisan make:job` | `app/Jobs` |
| `php artisan make:listener` / `event:generate` | `app/Listeners` |
| `php artisan make:mail` | `app/Mail` |
| `php artisan make:notification` | `app/Notifications` |
| `php artisan make:policy` | `app/Policies` |
| `php artisan make:rule` | `app/Rules` |
| `php artisan install:api` | `routes/api.php` |
| `php artisan install:broadcasting` | `routes/channels.php` |
| `php artisan storage:link` | `public/storage` → `storage/app/public` |
| `php artisan test` | Run tests (pretty output) |
| `/vendor/bin/pest` or `/vendor/bin/phpunit` | Run tests directly |

`app/` is namespace `App`, PSR-4 via Composer. Default contents: `Http`, `Models`, `Providers`. Other `app/*` folders appear when you generate classes.

## Usage (compressed)

**Root**

| Path | Role |
| --- | --- |
| `app/` | Application classes |
| `bootstrap/` | `app.php` bootstrap; `cache/` for route/services cache |
| `config/` | Config files |
| `database/` | Migrations, factories, seeders; optional SQLite file |
| `public/` | Web root: `index.php`, compiled assets |
| `resources/` | Views and raw CSS/JS |
| `routes/` | Route files |
| `storage/` | Logs, compiled Blade, file sessions/cache, app files |
| `tests/` | Pest or PHPUnit; class names end with `Test` |
| `vendor/` | Composer packages |

**Routes:** default `routes/web.php` (`web` group: session, CSRF, cookie encryption) and `routes/console.php` (closure Artisan commands and the schedule). Optional `routes/api.php` (stateless, token auth, no session) and `routes/channels.php` (broadcast channels).

**Storage:** `storage/app` (your files), `storage/framework` (framework caches), `storage/logs`. Public user files go in `storage/app/public`; link them with `storage:link`.

**`app/` (Http and Console are entry APIs, not the home of domain logic)**

| Path | Role |
| --- | --- |
| `Broadcasting/` | Broadcast channel classes (`make:channel`) |
| `Console/` | Custom Artisan commands (`make:command`) |
| `Events/` | Event classes |
| `Exceptions/` | Custom exceptions |
| `Http/` | Controllers, middleware, form requests |
| `Jobs/` | Queueable or sync jobs (`make:job`) |
| `Listeners/` | Event listeners |
| `Mail/` | Mailable classes (`Mail::send`) |
| `Models/` | Eloquent models |
| `Notifications/` | Multi-channel notifications |
| `Policies/` | Authorization policies |
| `Providers/` | Service providers; fresh apps include `AppServiceProvider` |
| `Rules/` | Custom validation rule objects |

You may put classes anywhere Composer can autoload them.

## Tips and tricks

- Run `php artisan list make` when you forget a generator.
- Keep user uploads in `storage/app/public` and only expose them via `storage:link`.
- Put HTTP work in `Http/`, CLI work in `Console/`, and keep models/jobs/events as the application core.
- `php artisan test` is the usual way to run Pest or PHPUnit in a Laravel app.

## Pitfalls

- Serving from project root instead of `public/` exposes `.env` and source.
- Forgetting `storage:link` makes avatar/upload URLs 404.
- `api.php` and `channels.php` do not exist until `install:api` / `install:broadcasting`.
- Test classes must end with `Test` or the runner will skip them.
- Many `app/` folders are missing until the first `make:*`; that is normal.

## Short examples

```shell
php artisan list make
php artisan make:command SendInvoices
php artisan install:api
php artisan storage:link
php artisan test
```

```text
routes/web.php       # session + CSRF
routes/console.php   # Artisan closures + schedule
routes/api.php       # after install:api
routes/channels.php  # after install:broadcasting
public/storage  -->  storage/app/public
```
