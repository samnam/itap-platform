# Laravel Pulse

**Source:** [laravel.com/docs/master/pulse](https://laravel.com/docs/master/pulse) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/pulse.md) · Context7 `/websites/laravel_master`

## When to use

At-a-glance **performance and usage**: slow requests/jobs/queries/HTTP, exceptions, queues, cache hits, top users, server CPU/RAM. For **one event’s** stack trace and dumps, use **[Telescope](telescope.md)**. Not a replacement for Horizon’s Redis worker UI.

## Core API

Storage: **MySQL, MariaDB, or PostgreSQL** (first-party). Other app DBs need a separate Pulse database.

```shell
composer require laravel/pulse
php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider"
php artisan migrate
php artisan vendor:publish --tag=pulse-config
php artisan vendor:publish --tag=pulse-dashboard
php artisan pulse:check
php artisan pulse:work
php artisan pulse:restart
```

Dashboard: `/pulse`. Gate: `viewPulse` (local only by default). Config: `config/pulse.php` + env (`PULSE_DB_CONNECTION`, `PULSE_INGEST_DRIVER`, `PULSE_REDIS_CONNECTION`, `PULSE_SERVER_NAME`, slow thresholds).

Facade: `Pulse::user(...)`, `Pulse::filter(...)`, `Pulse::handleExceptionsUsing(...)`. Recorders in `config/pulse.php` `recorders`.

Cards (Livewire, publish dashboard to customize): `pulse.servers`, `pulse.usage`, `pulse.exceptions`, `pulse.queues`, `pulse.slow-requests`, `pulse.slow-jobs`, `pulse.slow-queries`, `pulse.slow-outgoing-requests`, `pulse.cache`.

## Usage

After migrate, open `/pulse`. Production: `Gate::define('viewPulse', fn (User $user) => $user->isAdmin())` in `AppServiceProvider`.

Layout: publish `resources/views/vendor/pulse/dashboard.blade.php`. `<x-pulse full-width cols="16">`. Cards: `cols`, `rows`, `expand`. Usage types: `type="requests|slow_requests|jobs"`. Servers: `ignore-after="3 hours"`. Slow queries: `without-highlighting` if giant SQL stalls the UI.

Users: Pulse stores **IDs**; dashboard resolves `name`/`email`/Gravatar. Override `Pulse::user(fn ($user) => ['name', 'extra', 'avatar'])`. Full custom: bind `ResolvesUsers`.

Most recorders listen to framework events. **Servers** (and some third-party cards) need `pulse:check` on **each** server (Supervisor). Deploy: `pulse:restart` (uses **cache** for the signal). Unique server name: `PULSE_SERVER_NAME` (default `gethostname()`).

Recorders: CacheInteractions, Exceptions, Queues, SlowJobs, SlowOutgoingRequests, SlowQueries, SlowRequests, Servers, UserJobs, UserRequests. Typical knobs: `sample_rate`, ignore patterns, `threshold` (`default` + regex map), `groups` regex rewrite (cache keys / URLs).

Filter any entry: `Pulse::filter(function (Entry|Value $entry) { ... })` (e.g. skip admins).

### Performance

- Dedicated DB: `PULSE_DB_CONNECTION=pulse`.
- Redis ingest (Redis **6.2+**, phpredis/predis): `PULSE_INGEST_DRIVER=redis`. **Different Redis connection than queues.** Then run `pulse:work` to drain the stream (Supervisor + `pulse:restart` on deploy).
- Sampling (e.g. `0.1` ≈ 10%); dashboard scales with `~`.
- Trimming: lottery after the dashboard window; tune in config.

Pulse **swallows** capture exceptions by default so the app stays up; log them with `handleExceptionsUsing`.

Custom cards: Livewire component extending `Laravel\Pulse\Livewire\Card`, `#[Lazy]`.

## Tips and tricks

- Per-job/path/SQL thresholds via regex in recorder config.
- Reverb can register Pulse recorders for connections/messages.
- High traffic: sample + Redis ingest + separate DB together.

## Pitfalls

- SQLite-only apps cannot use first-party Pulse storage as-is.
- Redis ingest on the **queue** Redis connection is unsupported.
- `pulse:check` / `pulse:work` are long-lived — restart on deploy or they run old code.
- Restart needs a working **cache** driver.
- Dashboard is public in non-production if the gate is missing.

## Short examples

```php
Gate::define('viewPulse', fn (User $user) => $user->isAdmin());

Pulse::filter(fn (Entry|Value $entry) => Auth::user()->isNotAdmin());
```

```blade
<x-pulse>
    <livewire:pulse.servers ignore-after="3 hours" />
    <livewire:pulse.usage cols="4" rows="2" />
    <livewire:pulse.slow-queries expand />
</x-pulse>
```
