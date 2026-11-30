# Redis

Source: [Laravel master — Redis](https://laravel.com/docs/master/redis) · [raw](https://raw.githubusercontent.com/laravel/docs/master/redis.md)

## When to use

Talking to Redis as a data-structure server (strings, hashes, lists, sets, sorted sets) through the `Redis` facade — not the Cache store wrapper. Prefer the **PhpRedis** extension (PECL; already in Sail). Fall back to `composer require predis/predis` if you cannot install the extension. Config lives under `redis` in `config/database.php`.

## Core API

| Surface | Role |
| --- | --- |
| `Redis::get` / `set` / `lrange` / … | Magic methods: any Redis command, args forwarded |
| `Redis::command('lrange', [$key, 5, 10])` | Explicit command + args array |
| `Redis::connection($name?)` | Named server from config; no arg = `default` |
| `Redis::transaction(fn (Redis $r) => …)` | `MULTI`/`EXEC` atomic batch — **no reads inside** |
| `Redis::eval($lua, $numKeys, ...$keysAndArgs)` | Lua script; can read keys during the atomic op |
| `Redis::pipeline(fn (Redis $pipe) => …)` | Many commands, one round trip; still ordered |
| `Redis::subscribe(['channel'], fn ($msg))` | Blocking listener (run in Artisan) |
| `Redis::publish($channel, $payload)` | Publish |
| `Redis::psubscribe(['users.*'], fn ($msg, $channel))` | Wildcard channels |

**Config keys (typical):** `client` (`phpredis` default via `REDIS_CLIENT`), `options.cluster` (`redis` = native clustering), `options.prefix`, connections `default` and `cache` (`REDIS_DB` vs `REDIS_CACHE_DB`). Each server needs name/host/port **or** a `url` (`tcp://…` / `tls://…`). TLS: `'scheme' => 'tls'`. Unix socket: `REDIS_HOST=/run/redis/redis.sock` and `REDIS_PORT=0`.

**Clusters:** define `clusters.default` as a list of nodes. Native Redis cluster handles failover. Predis client-side sharding does **not** failover — cache-only. To use sharding, omit `options.cluster`.

**PhpRedis extras:** `name`, `persistent`, `persistent_id`, `prefix`, `read_timeout`, `retry_interval`, `max_retries`, `backoff_algorithm` (`default`, `decorrelated_jitter`, `equal_jitter`, `exponential`, `uniform`, `constant`), `backoff_base`, `backoff_cap`, `timeout`, `context` (auth / stream SSL). Serializers: `SERIALIZER_NONE` (default), `PHP`, `JSON`, `IGBINARY`, `MSGPACK`. Compression: `NONE`, `LZF`, `ZSTD`, `LZ4`.

**Predis:** `REDIS_CLIENT=predis`. Extra connection params allowed (e.g. `read_write_timeout`). Predis ≥ 3.4.0: `'retry' => new Retry(new ExponentialBackoff(...), $maxRetries)` (`NoBackoff`, `EqualBackoff`, `ExponentialBackoff`).

## Usage

Default connections (`default` + `cache` DBs). URL form is valid: `tcp://127.0.0.1:6379?database=0`.

```php
'redis' => [
    'client' => env('REDIS_CLIENT', 'phpredis'),
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        'serializer' => Redis::SERIALIZER_MSGPACK,
        'compression' => Redis::COMPRESSION_LZ4,
    ],
    'default' => [
        'url' => env('REDIS_URL'),
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', '6379'),
        'database' => env('REDIS_DB', '0'),
        'max_retries' => env('REDIS_MAX_RETRIES', 3),
        'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
    ],
    'cache' => [/* same host, REDIS_CACHE_DB=1 */],
],
```

```php
Redis::set('name', 'Taylor');
$values = Redis::lrange('names', 5, 10);
$values = Redis::command('lrange', ['name', 5, 10]);
$redis = Redis::connection('cache');
```

Transactions vs pipeline: transaction is atomic (`MULTI`/`EXEC`); pipeline only batches network. Lua `eval` when the atomic unit must **read** keys (transaction closures cannot).

Pub/sub: `subscribe` is long-running — put it in a command. Publish JSON (or any string) from HTTP, queues, or other languages.

## Tips and tricks

- Default prefix is `{slug(APP_NAME)}_database_` — keys are namespaced per app.
- Keep cache Redis DB (`REDIS_CACHE_DB=1`) separate from `default` (`0`) so `FLUSHDB` on cache does not wipe sessions/queues.
- PhpRedis + msgpack/lz4 in `options` cuts payload size for heavy hash/list use.
- Unix sockets beat TCP when Redis is on the same host.

## Pitfalls

- `transaction()`: do not `get` / read inside the closure — commands run only after the closure finishes.
- Predis client-side sharding has no failover.
- `subscribe` blocks the process; do not run it in a web request.
- PhpRedis vs Predis retry config differs (`backoff_*` vs Predis `Retry` class).
- Cluster key `clusters` is **not** in the default config file — you must add it.
- Package install of Predis does nothing until `REDIS_CLIENT=predis`.

## Short examples

```php
Facades\Redis::transaction(function (Redis $redis) {
    $redis->incr('user_visits', 1);
    $redis->incr('total_visits', 1);
});

Facades\Redis::pipeline(function (Redis $pipe) {
    for ($i = 0; $i < 1000; $i++) {
        $pipe->set("key:$i", $i);
    }
});

$value = Redis::eval(<<<'LUA'
    local counter = redis.call("incr", KEYS[1])
    if counter > 5 then redis.call("incr", KEYS[2]) end
    return counter
LUA, 2, 'first-counter', 'second-counter');

Redis::subscribe(['test-channel'], fn (string $message) => print($message));
Redis::publish('test-channel', json_encode(['name' => 'Adam Wathan']));
Redis::psubscribe(['users.*'], fn (string $message, string $channel) => print($message));
```
