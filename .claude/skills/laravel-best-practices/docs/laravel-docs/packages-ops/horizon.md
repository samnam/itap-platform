# Laravel Horizon

**Source:** [laravel.com/docs/master/horizon](https://laravel.com/docs/master/horizon) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/horizon.md) · Context7 `/websites/laravel_master`

## When to use

Redis-backed Laravel queues that need a **dashboard**, **versioned worker config**, auto-scaling, tags, wait alerts, and metrics. Learn [queues](https://laravel.com/docs/master/queues) first. Not a replacement for Pulse/Telescope; not for database/SQS-only queues.

## Core API

Requires `QUEUE_CONNECTION=redis`. **Not compatible with Redis Cluster.** Horizon reserves the Redis connection name `horizon`.

```shell
composer require laravel/horizon
php artisan horizon:install
```

Config: `config/horizon.php` (`environments`, `defaults`, supervisors, `waits`, `silenced`). Dashboard: `/horizon`. Gate: `viewHorizon` in `HorizonServiceProvider` (local open; production must allow users).

| Command | Role |
| --- | --- |
| `php artisan horizon` | Start all supervisors for `APP_ENV` |
| `horizon:pause` / `horizon:continue` | Pause / resume |
| `horizon:pause-supervisor` / `horizon:continue-supervisor {name}` | Per supervisor |
| `horizon:status` / `horizon:supervisor-status {name}` | Status |
| `horizon:terminate` | Finish in-flight jobs, then stop (deploy) |
| `horizon:listen` | Local auto-reload (`chokidar`; Docker/Vagrant: `--poll`) |
| `horizon:snapshot` | Metrics (schedule every five minutes) |
| `horizon:clear-metrics` | Wipe metrics |
| `horizon:forget {id}` / `--all` | Delete failed jobs |
| `horizon:clear` / `--queue=emails` | Purge queued jobs |

Balance: `auto` (default, scale by load), `simple` (fixed even split), `false` (strict list order, still scales).

## Usage

`environments` must include every env you run Horizon on (`production`, `local`, optional `*`). Each env has named supervisors (`supervisor-1`) merged with `defaults`.

`auto`: `minProcesses` (≥1 per queue), `maxProcesses` (total cap; `0` = spawn none), `autoScalingStrategy` `time` (ETA) or `size` (job count), `balanceMaxShift` / `balanceCooldown`. **Queue order is not priority** under `auto` — use **separate supervisors** with different `maxProcesses`.

`simple`: `processes` split evenly; use two supervisors for 10 vs 2 workers.

`false`: process queues in listed order (like `queue:work`).

Job options on supervisor: `tries` (default **1** unless job `$tries`; `0` = unlimited + `$maxExceptions`), `timeout` (kill worker), `backoff` (int or `[1, 5, 10]`), `force` (run in maintenance). Middleware like `WithoutOverlapping` consumes tries.

Silencing: `silenced` classes, `silenced_tags`, or `Laravel\Horizon\Contracts\Silenced`.

Auto tags from Eloquent models (`App\Models\Video:1`). Override with `tags(): array`. Listeners: `tags(Event $event)`.

Wait alerts: `Horizon::routeMailNotificationsTo` / `routeSlackNotificationsTo` / `routeSmsNotificationsTo` in `HorizonServiceProvider::boot`. Thresholds: `waits` (`redis:default` => 60; `0` disables).

Production: Supervisor on `php artisan horizon`; `stopwaitsecs` **> longest job**. Deploy: `horizon:terminate` so the monitor restarts with new code.

## Tips and tricks

- Heavy jobs: dedicated queue + low `maxProcesses`.
- Wildcard `*` env as fallback.
- `horizon:listen` `watch` list lives in `config/horizon.php`.

## Pitfalls

- Redis only; do not reuse connection name `horizon`.
- `auto` timeout must exceed job timeout; Horizon timeout a few seconds **shorter** than `retry_after` or jobs double-run. Scale-down kills “hanging” workers after Horizon timeout.
- Missing env key in `environments` → wrong/no workers.
- Dashboard is public if `APP_ENV` is not `production` and the gate is unset. IP-only auth: `function (User $user = null)`.
- `horizon:listen` needs Node + `chokidar`.

## Short examples

```php
'production' => [
    'supervisor-1' => [
        'connection' => 'redis',
        'queue' => ['default', 'notifications'],
        'balance' => 'auto',
        'autoScalingStrategy' => 'time',
        'minProcesses' => 1,
        'maxProcesses' => 10,
        'timeout' => 60,
        'tries' => 10,
    ],
],
```

```ini
[program:horizon]
command=php /home/forge/example.com/artisan horizon
stopwaitsecs=3600
```
