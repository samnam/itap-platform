# Rate Limiting

Source: [laravel.com/docs/master/rate-limiting](https://laravel.com/docs/master/rate-limiting) · [raw rate-limiting.md](https://raw.githubusercontent.com/laravel/docs/master/rate-limiting.md)

## When to use

Limit **any** action (send message, start export) using the cache. This is not HTTP throttle middleware — for incoming requests see routing rate limiting.

## Core API

| Method | Role |
| --- | --- |
| `RateLimiter::attempt($key, $max, $callback, $decaySeconds = 60)` | Run callback if attempts remain |
| `tooManyAttempts($key, $max)` | Whether the key is exhausted |
| `remaining($key, $max)` | Attempts left |
| `increment($key, amount: 1)` | Count an attempt |
| `availableIn($key)` | Seconds until the window resets |
| `clear($key)` | Reset attempts |
| `cache.limiter` | Optional dedicated cache store |

`attempt` returns `false` when blocked; otherwise the callback’s result or `true`.

## Usage

```php
use Illuminate\Support\Facades\RateLimiter;

$executed = RateLimiter::attempt(
    'send-message:'.$user->id,
    $perMinute = 5,
    function () {
        // Send message...
    }
);

if (! $executed) {
    return 'Too many messages sent!';
}
```

Custom window (five attempts per two minutes):

```php
RateLimiter::attempt('send-message:'.$user->id, 5, function () { /* ... */ }, $decayRate = 120);
```

Manual:

```php
if (RateLimiter::tooManyAttempts('send-message:'.$user->id, 5)) {
    $seconds = RateLimiter::availableIn('send-message:'.$user->id);
    return 'You may try again in '.$seconds.' seconds.';
}
RateLimiter::increment('send-message:'.$user->id);
```

Or `remaining` then `increment`. Increment by more than one: `increment($key, amount: 5)`.

Reset when the action should be allowed again (e.g. message read):

```php
RateLimiter::clear('send-message:'.$message->user_id);
```

Dedicated store in `config/cache.php`:

```php
'default' => env('CACHE_STORE', 'database'),
'limiter' => 'redis',
```

## Tips and tricks

- Keys should include the actor: `'send-message:'.$user->id`.
- `attempt` is the usual API; manual methods when you need `availableIn` in the response.
- Job rate limits use `RateLimiter::for` plus `RateLimited` middleware — that lives in queues, not this page.

## Pitfalls

- Uses the **default cache** unless `limiter` is set. `array`/`null` stores will not share limits across processes.
- HTTP `throttle` middleware is a different system (`Illuminate\Routing\Middleware\ThrottleRequests`).
- `clear` is per key — it does not flush other actions for the same user.

## Short examples

```php
if (RateLimiter::remaining('send-message:'.$user->id, 5)) {
    RateLimiter::increment('send-message:'.$user->id);
    // Send message...
}
```
