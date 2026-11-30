# Task Scheduling

Source: [laravel.com/docs/master/scheduling](https://laravel.com/docs/master/scheduling) · [raw scheduling.md](https://raw.githubusercontent.com/laravel/docs/master/scheduling.md)

## When to use

Define recurring work in source control (`routes/console.php` or `bootstrap/app.php` `withSchedule`) instead of many crontab lines. One cron: `* * * * * php artisan schedule:run`.

## Core API

| Surface | Role |
| --- | --- |
| `Schedule::call` / `command` / `job` / `exec` | Closure, Artisan, queued job, shell |
| Frequency methods | `everyMinute`, `hourly`, `dailyAt`, `cron`, sub-minute `everySecond`, … |
| `withoutOverlapping([$minutes])` | Skip if previous run still holds the cache lock (default 24h) |
| `onOneServer()` | Atomic lock so multi-server cron runs once |
| `runInBackground()` | Parallel `command`/`exec` (not closures/jobs) |
| `evenInMaintenanceMode()` | Run during `down` |
| `before` / `after` / `onSuccess` / `onFailure` | Hooks (`onFailure` = non-zero exit) |
| `pingBefore` / `thenPing` / `thenPingIf` / `pingOnSuccess` / `pingOnFailure` | URL pings (Envoyer) |
| `sendOutputTo` / `emailOutputTo` / `emailOutputOnFailure` | Output (`command`/`exec` only) |
| `group` / `name` / `timezone` / `useCache` | Shared options / lock store |
| `schedule:list` / `schedule:work` / `schedule:clear-cache` | Inspect, local runner, stuck locks |

There is no `then()` / `catch()` on the scheduler. Use `after` / `onSuccess` / `onFailure` and `thenPing*`. Job **batches** use `then`/`catch` — see [queues.md](queues.md).

## Usage

```php
Schedule::call(fn () => DB::table('recent_users')->delete())->daily();
Schedule::call(new DeleteRecentUsers)->daily();
Schedule::command('emails:send Taylor --force')->daily();
Schedule::command(SendEmailsCommand::class, ['Taylor', '--force'])->daily();
Schedule::job(new Heartbeat, 'heartbeats', 'sqs')->everyFiveMinutes();
Schedule::exec('node /home/forge/script.js')->daily();
```

Closure Artisan commands can chain `->purpose()->daily()` or `->schedule(['Taylor', '--force'])->daily()`.

**`onOneServer`** (cache must be `database`, `memcached`, `dynamodb`, or `redis`, shared):

```php
Schedule::command('report:generate')->fridays()->at('17:00')->onOneServer();
Schedule::useCache('database');

Schedule::job(new CheckUptime('https://laravel.com'))
    ->name('check_uptime:laravel.com') // required when the same job has different args
    ->everyFiveMinutes()
    ->onOneServer();

Schedule::call(fn () => User::resetApiRequestCount())
    ->name('reset-api-request-count')
    ->daily()
    ->onOneServer();
```

Hooks and pings:

```php
Schedule::command('emails:send')
    ->daily()
    ->before(fn () => /* about to run */)
    ->after(fn () => /* ran */)
    ->onSuccess(function (Stringable $output) { /* exit 0 */ })
    ->onFailure(function (Stringable $output) { /* non-zero */ })
    ->pingBefore($url)
    ->thenPing($url);
```

Cron on the server:

```shell
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

Local: `php artisan schedule:work`. Sub-minute tasks keep `schedule:run` alive until the minute ends — dispatch `Schedule::job` or `runInBackground()` so they do not block later ticks.

## Tips and tricks

- Group: `Schedule::daily()->onOneServer()->timezone('America/New_York')->group(function () { ... });`
- Frequencies include `hourlyAt`, `twiceDaily`, `weeklyOn`, `lastDayOfMonth`, `daysOfMonth`, `timezone()`.
- `withoutOverlapping(10)` expires the lock after 10 minutes; `schedule:clear-cache` if a task is stuck.
- Sub-minute: `everySecond` through `everyThirtySeconds`.

## Pitfalls

- `onOneServer` does **not** work with `file`/`array` cache. Closures/jobs need `->name()` when using `onOneServer`.
- `runInBackground` is **only** `command` and `exec`. Output/email helpers too.
- Tasks skip in maintenance mode unless `evenInMaintenanceMode()`.
- Overlap lock default 24h can block retries after a crash until expiry or `schedule:clear-cache`.
- Long sequential tasks delay later same-minute tasks — background or queue them.

## Short examples

```php
Schedule::command('analytics:report')->daily()->runInBackground();
Schedule::command('emails:send')->withoutOverlapping(10);
Schedule::command('emails:send')->evenInMaintenanceMode();
Artisan::command('delete:recent-users', function () { /* ... */ })
    ->purpose('Delete recent users')->daily();
```
