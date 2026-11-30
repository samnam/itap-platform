# Cache

Source: [laravel.com/docs/master/cache](https://laravel.com/docs/master/cache) · [raw cache.md](https://raw.githubusercontent.com/laravel/docs/master/cache.md)

## When to use

Store expensive reads, counters, and distributed locks. Default store in master is `database` (`CACHE_STORE`). Drivers: database, file, Memcached, Redis, DynamoDB, MongoDB, `array`/`null` for tests, `failover`.

## Core API

| Method | Role |
| --- | --- |
| `Cache::store($name)` | Named store from `config/cache.php` |
| `get` / `has` / `pull` | Read; `has` is false for `null` values |
| `put` / `add` / `forever` | Write; `add` only if missing |
| `remember` / `rememberForever` | Get or compute |
| `flexible([$fresh, $stale], fn)` | Stale-while-revalidate |
| `increment` / `decrement` | Integer counters |
| `touch($key, $ttl)` | Extend TTL; false if missing |
| `forget` / `flush` / `flushLocks` | Delete |
| `memo([$store])` | Per-request/job in-memory layer |
| `Cache::tags([...])` | Group keys; flush by tag |
| `Cache::lock($name, $seconds)` | Atomic lock |
| `withoutOverlapping` / `funnel` | Concurrency limits on lock stores |
| `cache()` helper | `cache('k')`, `cache(['k'=>'v'], $ttl)`, `cache()->remember` |

## Usage

```php
Cache::store('redis')->put('bar', 'baz', 600);
$value = Cache::get('key', fn () => DB::table(/* ... */)->get());
$value = Cache::remember('users', $seconds, fn () => DB::table('users')->get());
$value = Cache::rememberForever('users', fn () => DB::table('users')->get());
$value = Cache::flexible('users', [5, 10], fn () => DB::table('users')->get());
Cache::add('key', 0, now()->plus(hours: 4));
Cache::increment('key'); Cache::decrement('key', $amount);
Cache::touch('key', 3600);
Cache::forever('key', 'value');
Cache::forget('key'); Cache::flush();
```

`put` without TTL stores indefinitely. Zero/negative TTL removes the key.

**Tags** (not `file`, `dynamodb`, or `database`):

```php
Cache::tags(['people', 'artists'])->put('John', $john, $seconds);
$john = Cache::tags(['people', 'artists'])->get('John'); // same ordered tags
Cache::tags(['people', 'authors'])->flush();
Cache::tags('authors')->flush();
```

**Locks** (memcached, redis, dynamodb, database, file, array; shared cache across servers):

```php
$lock = Cache::lock('foo', 10);
if ($lock->get()) { /* ... */ $lock->release(); }
Cache::lock('foo', 10)->get(function () { /* auto-release */ });
Cache::lock('foo', 10)->block(5, function () { /* wait up to 5s */ });
ProcessPodcast::dispatch($podcast, $lock->owner());
Cache::restoreLock('processing', $this->owner)->release();
Cache::lock('processing')->forceRelease();
```

`block` throws `LockTimeoutException`. Cross-process: pass `$lock->owner()` into a job, then `Cache::restoreLock('processing', $this->owner)->release()`.

Funnel (max N concurrent; store must implement `LockProvider`):

```php
Cache::funnel('foo')->limit(3)->releaseAfter(60)->block(10)->then(
    fn () => /* acquired */,
    fn () => /* timed out */,
);
```

Omit the failure closure to throw `LimiterTimeoutException`. `Cache::store('redis')->funnel('foo')` pins the store.

## Tips and tricks

- Database: `make:cache-table` if the default cache migration is missing.
- `memo()` first `get` hits the store; later `get`s in the same request/job are in-memory. Mutating (`put`, `increment`, `remember`) forgets the memo and writes through.
- Failover store: `'driver' => 'failover', 'stores' => ['database', 'array']` then `CACHE_STORE=failover`. Dispatches `CacheFailedOver`.
- DynamoDB needs TTL attribute `expires_at` and AWS SDK.

## Pitfalls

- Tags unsupported on file/dynamodb/database — do not assume flush-by-tag.
- `flush()` ignores cache prefix and wipes the whole backend (dangerous on shared Redis).
- Memcached `forever` items can still be evicted at size limit.
- Locks and `funnel` require `LockProvider`; otherwise `BadMethodCallException`.
- `has('key')` is false when the stored value is `null`.

## Short examples

```php
cache(['key' => 'value'], now()->plus(minutes: 10));
$value = Cache::memo()->get('key');
Cache::withoutOverlapping('foo', function () { /* wait 10s by default */ }, lockFor: 120, waitFor: 5);
```
