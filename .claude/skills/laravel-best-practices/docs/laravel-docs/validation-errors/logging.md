# Logging

Source: https://laravel.com/docs/master/logging — raw: https://raw.githubusercontent.com/laravel/docs/master/logging.md

## When to use

Write application logs through Monolog-backed **channels**. Configure `config/logging.php`, log with the `Log` facade, fan out via **stacks**, customize format with **tap**, attach **context**, and tail with Pail.

## Core API

Default channel is `stack` (aggregates other channels). Drivers in every app:

| Driver | Role |
| --- | --- |
| `stack` | Fan-out to its `channels` list; `ignore_exceptions` |
| `single` | One file (`StreamHandler`); `path`, `level` |
| `daily` | Rotating file; `days` / `LOG_DAILY_DAYS` (default 14) |
| `slack` | Incoming webhook; `LOG_SLACK_WEBHOOK_URL`; often `critical+` |
| `syslog` / `errorlog` | Syslog / PHP `error_log` |
| `papertrail` | `PAPERTRAIL_URL` + `PAPERTRAIL_PORT` |
| `monolog` | Any Monolog handler via `handler` + `handler_with` |
| `custom` | Factory class in `via` |

`single` / `daily` extras: `bubble` (default `true`), `locking` (`false`), `permission` (`0644`). Optional channel `name` (Monolog channel; default is the environment name, e.g. `production`).

**Write:** `Log::emergency|alert|critical|error|warning|notice|info|debug($message, $context = [])`. RFC 5424, most severe first: emergency → alert → critical → error → warning → notice → info → debug. A channel’s `level` is the **minimum** severity it records.

| API | Role |
| --- | --- |
| `Log::channel('slack')` | Named channel from config |
| `Log::stack(['single', 'slack'])` | On-demand stack |
| `Log::build(['driver' => 'single', 'path' => ...])` | On-demand channel (not in config) |
| `Log::withContext([...])` | Context for subsequent writes on **this** channel |
| `Log::shareContext([...])` | Context for **all** channels (current and later) |
| Channel config `tap` | Classes `__invoke(Logger $logger)` after Monolog is built |
| `monolog` `formatter` / `processors` | Handler formatter; Monolog processors |
| `LOG_DEPRECATIONS_CHANNEL` | Deprecation channel (`null` by default); or a channel named `deprecations` |
| `php artisan pail` | Tail any driver (`composer require --dev laravel/pail`; needs PCNTL) |

Env: `LOG_LEVEL`, `LOG_SLACK_WEBHOOK_URL` / `USERNAME` / `EMOJI`, `LOG_SYSLOG_FACILITY`, `LOG_DAILY_DAYS`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_DEPRECATIONS_TRACE`.

## Usage

A production `stack` often writes everything to syslog and only `critical+` to Slack. `Log::debug(...)` then hits syslog, not Slack; `Log::emergency(...)` hits both.

Context: `Log::info('User {id} failed to login.', ['id' => $user->id])` (PSR placeholders when `replace_placeholders` is true). Request-wide: `Log::withContext(['request-id' => $id])` in middleware; all channels: `Log::shareContext([...])`. Queued jobs: share context via job middleware.

**Tap.** List classes on the channel; each `__invoke` receives `Illuminate\Log\Logger` (proxies Monolog). Typical: set a `LineFormatter` on every handler. Taps are container-resolved.

**monolog driver.** `handler` class + `handler_with` constructor args. Formatter defaults to `LineFormatter`; set `formatter` / `formatter_with`, or `formatter => 'default'` if the handler ships its own. Processors: class names or `['processor' => ..., 'with' => [...]]`.

**custom driver.** `'via' => App\Logging\CreateCustomLogger::class` with `__invoke(array $config): \Monolog\Logger`.

On-demand: `Log::build([...])->info(...)`; include that logger in `Log::stack(['slack', $channel])`.

Pail: `php artisan pail` (`-v`, `-vv` for traces). Filters: `--filter=QueryException`, `--message="User created"`, `--level=error`, `--user=1`. Stop with `Ctrl+C`.

## Tips and tricks

- Put `tap` on `single` / `daily` (or stack children) to customize format without a `custom` factory.
- `Log::stack(['slack', $channel])` mixes config names with `Log::build(...)` instances.
- Deprecations: a channel named `deprecations`, or `LOG_DEPRECATIONS_CHANNEL` + `trace`.
- Slack `level` is independent of `LOG_LEVEL` on other channels — keep it high in production.
- `shareContext` for request IDs; `withContext` when only the default channel should carry extra keys.
- Change Monolog’s channel name with the `name` option when aggregators group by that field.

## Pitfalls

- Default Slack channel is often **critical**; info/debug never arrive unless you lower `level`.
- Stack members each apply their own `level` — debug on a stack still skips a critical-only child.
- Pail requires the **PCNTL** extension (typically not available on Windows).
- `withContext` is not global; use `shareContext` if other channels (or later-created ones) must see the keys.
- `custom` `via` must return a **Monolog** `Logger`, not Laravel’s wrapper.
- Pointing the default log channel at `single` instead of `stack` drops Slack/syslog fan-out.

## Short examples

```php
Log::info('Showing the user profile for user: {id}', ['id' => $id]);
Log::channel('slack')->info('Something happened!');
Log::stack(['single', 'slack'])->info('Something happened!');
Log::withContext(['request-id' => $requestId]);
Log::shareContext(['request-id' => $requestId]);

'single' => [
    'driver' => 'single',
    'tap' => [App\Logging\CustomizeFormatter::class],
    'path' => storage_path('logs/laravel.log'),
    'level' => env('LOG_LEVEL', 'debug'),
    'replace_placeholders' => true,
],

public function __invoke(Logger $logger): void
{
    foreach ($logger->getHandlers() as $handler) {
        $handler->setFormatter(new LineFormatter(
            '[%datetime%] %channel%.%level_name%: %message% %context% %extra%'
        ));
    }
}
```
