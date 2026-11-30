# HTTP Session

**Source:** [laravel.com/docs/master/session](https://laravel.com/docs/master/session) · [github.com/laravel/docs/master/session.md](https://raw.githubusercontent.com/laravel/docs/master/session.md) · Context7 `/websites/laravel_master`

## When to use

Store per-user data across requests (`web` group starts the session). Flash status messages. Regenerate IDs against fixation. Block concurrent writes when two endpoints both mutate the session.

## Core API

Config: `config/session.php`. Default driver: **`database`**. `SESSION_DRIVER` / `driver` selects the store.

| Driver | Store |
| --- | --- |
| `file` | `storage/framework/sessions` |
| `cookie` | Encrypted cookies |
| `database` | Relational `sessions` table |
| `memcached` / `redis` | Cache stores |
| `dynamodb` | AWS DynamoDB |
| `array` | In-memory, not persisted (tests) |

**Database:** default users migration usually includes `sessions`; else `php artisan make:session-table` then `migrate`. **Redis:** PhpRedis PECL or `predis/predis` ~1.0; connection via `SESSION_CONNECTION` / `connection`.

Access: `$request->session()` or global `session('key')` / `session(['key' => 'value'])`. Both are testable with `assertSessionHas`.

| Method | Role |
| --- | --- |
| `get($key, $default\|Closure)` | Read |
| `all()` / `only([...])` / `except([...])` | Subset |
| `has` | Present and not `null` |
| `exists` | Present even if `null` |
| `missing` | Absent |
| `put` / `session([...])` | Write |
| `push('user.teams', $v)` | Append to array value |
| `pull($key, $default)` | Get and delete |
| `increment` / `decrement` | Integers (`$by` optional) |
| `flash` | This request + next, then gone |
| `reflash` / `keep([...])` | Keep flash longer / selected keys |
| `now` | Flash for **this** request only |
| `forget($key\|[])` / `flush()` | Delete |
| `regenerate()` | New ID (fixation) |
| `invalidate()` | New ID + wipe data |
| `cache()->get/put/remember/forget` | Per-session cache (expires with session) |

## Usage

Starter kits and Fortify regenerate the session on login. Manual logout pattern (auth docs): `Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();`.

**Session cache.** Isolated per session, cleaned up when the session dies. Good for short-lived per-user data (form drafts, temp calculations), not permanent storage:

```php
$request->session()->cache()->put('discount', 10, now()->plus(minutes: 5));
```

**Session blocking.** Concurrent requests sharing a session can overwrite each other. `->block($lockSeconds = 10, $waitSeconds = 10)` on the route acquires a lock; others wait. Timeout → `LockTimeoutException`. Needs a cache driver with **atomic locks**: `memcached`, `dynamodb`, `redis`, `mongodb` (official package), `database`, `file`, `array`. **Cannot** use the `cookie` session driver.

**Custom driver.** Implement `SessionHandlerInterface` (`open`, `close`, `read`, `write`, `destroy`, `gc`). Laravel serializes for you — `read`/`write` strings only. Register: `Session::extend('mongo', fn (Application $app) => new MongoSessionHandler)` in a provider `boot`, then `SESSION_DRIVER=mongo`. `gc($lifetime)` is a UNIX timestamp; no-op for Redis/Memcached.

## Tips and tricks

- `flash` for one-shot status; `now` if you will display it on the **same** response.
- `has` vs `exists`: `has` is false for stored `null`.
- Prefer `$request->session()` in controllers; helper is fine in closures/views.

## Pitfalls

- `array` driver does not persist — tests only.
- Blocking is useless (and unsupported) with the `cookie` driver.
- Two AJAX writes without `block` can drop session keys.
- `invalidate()` wipes everything; use `regenerate()` if you only need a new ID.
- Cookie driver stores the whole session client-side — size limits apply.

## Short examples

```php
$value = $request->session()->get('key', fn () => 'default');
$request->session()->put('key', 'value');
session(['key' => 'value']);
$request->session()->push('user.teams', 'developers');
$request->session()->flash('status', 'Task was successful!');
$request->session()->now('status', 'Task was successful!');
$request->session()->forget(['name', 'status']);
$request->session()->regenerate();
$request->session()->invalidate();

Route::post('/profile', fn () => /* ... */)->block(10, 10);
Route::post('/order', fn () => /* ... */)->block();

Session::extend('mongo', fn (Application $app) => new MongoSessionHandler);
```
