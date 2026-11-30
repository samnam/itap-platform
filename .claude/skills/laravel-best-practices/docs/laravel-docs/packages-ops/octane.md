# Laravel Octane

**Source:** [laravel.com/docs/master/octane](https://laravel.com/docs/master/octane) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/octane.md) · Context7 `/websites/laravel_master`

## When to use

Production (and local) HTTP serving where you boot Laravel **once**, keep it **in memory**, and reuse workers. Servers: **FrankenPHP**, **RoadRunner**, **Swoole**, **Open Swoole**. Not a queue runner (use Horizon). Concurrent tasks / ticks / Octane cache / tables need **Swoole**.

## Core API

```shell
composer require laravel/octane
php artisan octane:install
php artisan octane:start
php artisan octane:start --watch
php artisan octane:start --workers=4 --task-workers=6 --max-requests=250
php artisan octane:reload
php artisan octane:stop
php artisan octane:status
```

Config: `config/octane.php` (`server`, `https` / `OCTANE_HTTPS`, `max_execution_time` default 30, `0` = unlimited, `watch`, `tables`, Swoole `options`). Default bind: **port 8000**.

| Flag | Role |
| --- | --- |
| `--server=frankenphp\|roadrunner\|swoole` | Override config server |
| `--watch` | Restart on file change (Node + `chokidar`) |
| `--workers=N` | Request workers (default: CPU cores) |
| `--task-workers=N` | Swoole concurrent-task workers |
| `--max-requests=N` | Recycle worker (default 500) — leak fence |
| `--caddyfile=` | FrankenPHP custom Caddyfile |
| `--https` / Sail `443` | FrankenPHP TLS |

`Octane::concurrently([...])`, `Octane::tick($name, $fn)->seconds(10)->immediate()`, `Cache::store('octane')`, `Octane::table('example')`.

## Usage

FrankenPHP binary is downloaded on install. RoadRunner: first `octane:start` offers the `rr` binary (`spiral/roadrunner-cli` + `spiral/roadrunner-http` on Sail, then `./vendor/bin/rr get-binary`). Swoole: `pecl install swoole` (or `openswoole`). Sail includes Swoole; set `SUPERVISOR_PHP_COMMAND` on `laravel.test` and `sail build --no-cache`. FrankenPHP Sail: `octane:install --server=frankenphp` plus `XDG_CONFIG_HOME` / `XDG_DATA_HOME`; use `https://localhost` not `https://127.0.0.1`.

```yaml
environment:
  SUPERVISOR_PHP_COMMAND: "/usr/bin/php -d variables_order=EGPCS /var/www/html/artisan octane:start --server=swoole --host=0.0.0.0 --port='${APP_PORT:-80}'"
```

Production: Supervisor on `octane:start` (`stopwaitsecs=3600`). Nginx serves static files and `proxy_pass http://127.0.0.1:8000` (upgrade headers for WebSockets). After deploy: `octane:reload` so workers load new code. `OCTANE_HTTPS=true` so `url()`/`route()` are `https://`. Change `max_execution_time` then **restart**.

### Stateful caveats (the real cost)

Workers reuse the app. `register`/`boot` run **once per worker**, not per request. Octane resets first-party framework state; **your** globals are on you.

- **Do not** inject the container, `Request`, or config repository into **singleton** constructors — later requests see a **stale** instance (wrong headers/input; missing later bindings; old config).
- Safe: `app()`, `request()`, `config()`, `Container::getInstance()`, or a **resolver closure** `fn () => $app['request']`. Type-hint `Request` on **controller/route** methods — that is OK.
- Prefer `bind` over `singleton` if the object holds request/config.
- **Memory leaks:** do not append to `static $data[]` each request. Watch RSS locally. `--max-requests` is a backstop, not a fix.

Swoole extras: `concurrently` runs in **task workers** (max **1024** tasks per call). Tickers in a provider `boot`. Octane cache / tables: shared across workers, **wiped on server restart**. Table columns: `string`, `int`, `float` (`string:1000` size).

## Tips and tricks

- `--watch` directories: `config/octane.php` `watch`.
- FrankenPHP Docker: `dunglas/frankenphp` + `octane:frankenphp`.
- Structured JSON logs: pass `--log-level` to FrankenPHP `octane:start`.

## Pitfalls

- Route/file changes are invisible until reload/`--watch`.
- Stale Request in a singleton = “random” auth/input bugs.
- Swoole-only APIs crash on RoadRunner/FrankenPHP.
- Nginx must proxy WebSocket upgrade headers if you use them.
- `max_execution_time` edits need a process restart.

## Short examples

```php
$this->app->singleton(Service::class, function () {
    return new Service(fn () => Container::getInstance());
});

[$users, $servers] = Octane::concurrently([
    fn () => User::all(),
    fn () => Server::all(),
]);

Octane::tick('simple-ticker', fn () => ray('Ticking...'))->seconds(10)->immediate();
Cache::store('octane')->interval('random', fn () => Str::random(10), seconds: 5);
```
