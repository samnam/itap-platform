# Laravel Telescope

**Source:** [laravel.com/docs/master/telescope](https://laravel.com/docs/master/telescope) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/telescope.md) · Context7 `/websites/laravel_master`

## When to use

Local (or tightly gated) **debugger**: incoming requests, exceptions, logs, queries, jobs, mail, notifications, cache, schedule, dumps, HTTP client, gates, views. For **aggregates** (slow endpoints, top users) use **[Pulse](pulse.md)**. For Redis worker ops use **[Horizon](horizon.md)**.

## Core API

```shell
composer require laravel/telescope
php artisan telescope:install
php artisan migrate
php artisan telescope:publish          # after upgrades
php artisan telescope:prune            # schedule daily
php artisan telescope:prune --hours=48
```

Local-only:

```shell
composer require laravel/telescope --dev
```

Then **remove** `TelescopeServiceProvider` from `bootstrap/providers.php`, register both providers in `AppServiceProvider::register` when `environment('local')` and the class exists, and add `laravel/telescope` to Composer `extra.laravel.dont-discover`.

Dashboard: **`/telescope`**. Config: `config/telescope.php` (`enabled` / `TELESCOPE_ENABLED`, `watchers`). Gate: `viewTelescope` in `TelescopeServiceProvider` (non-local).

API: `Telescope::filter`, `filterBatch`, `tag`, `avatar`.

## Usage

Watchers in `config/telescope.php`: Batch, Cache, Command, Dump, Event, Exception, Gate, HTTP Client, Job, Log, Mail, Model, Notification, Query, Redis, Request, Schedule, View. Toggle bool or array (`enabled`, extra keys).

| Watcher | Notable options |
| --- | --- |
| Command | `ignore` e.g. `key:generate` |
| Gate | `ignore_abilities` |
| Log | `level` (default **error+**; set `debug` if needed) |
| Model | `events` (`eloquent.created*`), `hydrations` |
| Query | `slow` ms (default **100**, tagged `slow`) |
| Request | `size_limit` KB (default 64) |

Dump watcher only records while the Dump tab is **open** in a browser.

Default `filter`: **all** entries in `local`; elsewhere only reportable exceptions, failed jobs, scheduled tasks, slow queries, monitored tags. `filterBatch` keeps/drops a whole request/command. `tag` merges extra tags (e.g. `status:500`). Avatars: default Gravatar; `Telescope::avatar(fn (?string $id, ?string $email) => ...)`.

Prune: `Schedule::command('telescope:prune')->daily()` (default retain 24h). Without it, `telescope_entries` grows fast.

Upgrade: read Telescope `UPGRADE.md`; `telescope:publish`. Keep assets fresh with Composer `post-update-cmd`: `vendor:publish --tag=laravel-assets --ansi --force`.

## Tips and tricks

- `--dev` + dont-discover so production Composer autoload never boots Telescope.
- Tag requests by status for “show me 5xx”.
- Query `slow` 50ms if you are hunting N+1s locally.

## Pitfalls

- If `APP_ENV` is not `production`, the dashboard is **open** unless the gate denies it. Docs warn this explicitly.
- Local-only install fails if the package is still auto-discovered.
- Unscheduled prune fills the database.
- Dump tab closed = silent `dump()` (easy to think dumps are broken).
- Recording everything in production is expensive; keep the default non-local filter.
- `hideSensitiveRequestDetails()` is in the stock provider — do not strip it.

## Short examples

```php
if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
    $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
    $this->app->register(TelescopeServiceProvider::class);
}

Telescope::filter(function (IncomingEntry $entry) {
    return $this->app->environment('local')
        || $entry->isReportableException()
        || $entry->isFailedJob()
        || $entry->hasMonitoredTag();
});
```

```php
Watchers\QueryWatcher::class => [
    'enabled' => env('TELESCOPE_QUERY_WATCHER', true),
    'slow' => 50,
],
```
