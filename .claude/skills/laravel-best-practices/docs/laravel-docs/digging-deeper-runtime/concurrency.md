# Concurrency

Source: [laravel.com/docs/master/concurrency](https://laravel.com/docs/master/concurrency) · [raw concurrency.md](https://raw.githubusercontent.com/laravel/docs/master/concurrency.md)

## When to use

Several slow, independent closures (counts, HTTP, reports) that can run in parallel. Not for shared mutable in-process state. Prefer queues for durable background work.

## Core API

| Surface | Role |
| --- | --- |
| `Concurrency::run([...])` | Serialize closures, run in child PHP processes, return results in order |
| `Concurrency::defer([...])` | Same, after the HTTP response is sent; ignore return values |
| `Concurrency::driver('process'\|'fork'\|'sync')` | Per-call driver |
| `php artisan config:publish concurrency` | Change default driver |

Drivers: **process** (default), **fork** (faster, CLI only, needs `spatie/fork`), **sync** (sequential in parent — tests).

## Usage

```php
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

[$userCount, $orderCount] = Concurrency::run([
    fn () => DB::table('users')->count(),
    fn () => DB::table('orders')->count(),
]);

$results = Concurrency::driver('fork')->run(/* ... */);
```

Defer until after the response:

```php
Concurrency::defer([
    fn () => Metrics::report('users'),
    fn () => Metrics::report('orders'),
]);
```

```shell
composer require spatie/fork
php artisan config:publish concurrency
```

How it works: Laravel serializes the given closures and dispatches them to a hidden Artisan CLI command, which unserializes each closure and invokes it in its own PHP process. The return value is serialized back to the parent. Change the default driver in the published `concurrency` config `default` key.

`defer` does **not** run immediately. Laravel runs those closures concurrently after the HTTP response has been sent to the user.

## Tips and tricks

- Use `sync` in tests so assertions stay in-process and deterministic (`Concurrency::driver('sync')` or set config `default` to `sync`).
- `run` returns values in the same order as the closure array; destructure like `[$userCount, $orderCount]`.
- `defer` is for fire-and-forget metrics/logging, not for data the current response needs.
- `fork` is faster than `process` but requires `composer require spatie/fork` and a CLI SAPI.

## Pitfalls

- `fork` is **CLI only** — PHP does not support forking during web requests.
- Closures and return values must serialize. Bound `$this` and unserializable resources fail.
- Each task is a full PHP process (process driver): boot cost vs true threads. Do not use for tiny CPU work.
- Hidden Artisan command must be available in the environment (same app, autoload, `.env`).
- Child processes do not share in-memory parent state (static caches, open PDO from the parent, etc.).

## Short examples

```php
use Illuminate\Support\Facades\Concurrency;

[$userCount, $orderCount] = Concurrency::run([
    fn () => DB::table('users')->count(),
    fn () => DB::table('orders')->count(),
]);

$results = Concurrency::driver('fork')->run([
    fn () => Http::get('https://a.test')->json(),
    fn () => Http::get('https://b.test')->json(),
]);

Concurrency::driver('sync')->run([fn () => 1, fn () => 2]);

Concurrency::defer([
    fn () => Metrics::report('users'),
    fn () => Metrics::report('orders'),
]);
```
