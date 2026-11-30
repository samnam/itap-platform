# HTTP Client

Source: https://laravel.com/docs/master/http-client

Raw: https://raw.githubusercontent.com/laravel/docs/master/http-client.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Call external HTTP APIs from Laravel (Guzzle wrapper).
- Retry flaky calls, send concurrent requests (`pool` / `batch`).
- Fake outgoing HTTP in tests and assert what was sent.

## Core API

Facade: `Illuminate\Support\Facades\Http`. Verbs: `head`, `get`, `post`, `put`, `patch`, `delete`. Returns `Illuminate\Http\Client\Response`.

| Concern | API |
| --- | --- |
| Body | JSON by default on POST/PUT/PATCH; `asForm()`, `withBody($raw, $type)`, `attach(...)` |
| Query | Second arg to `get()`, or `withQueryParameters` |
| Headers | `withHeaders`, `replaceHeaders`, `accept` / `acceptJson` |
| Auth | `withBasicAuth`, `withDigestAuth`, `withToken` |
| Time | `timeout` (default **30s**), `connectTimeout` (default **10s**) → `ConnectionException` |
| Retry | `retry($times, $sleepMs)` — see below |
| Errors | Does **not** throw on 4xx/5xx; use `successful` / `failed` / `throw()` |
| Options | `withOptions([...])`, `globalOptions` in `AppServiceProvider` |
| Macros | `Http::macro('github', fn () => Http::baseUrl(...))` |

Response: `body()`, `json($key)`, `object()`, `collect()`, `status()`, `successful()`, `failed()`, `clientError()`, `serverError()`, `ok()` (200), `created()`, `notFound()`, … plus `ArrayAccess` for JSON.

### Retry

```php
Http::retry(3, 100)->post(/* ... */);
Http::retry([100, 200])->post(/* ... */);
Http::retry(3, 100, fn (Throwable $e, PendingRequest $request) => $e instanceof ConnectionException);
Http::retry(3, 100, throw: false)->post(/* ... */);
```

After all attempts fail → `RequestException`. `throw: false` returns the last response, but **connection failures still throw `ConnectionException`**. The retry predicate can mutate `$request` (e.g. refresh a token on 401).

### Pool / batch

```php
$responses = Http::pool(fn (Pool $pool) => [
    $pool->as('first')->get('http://localhost/first'),
    $pool->get('http://localhost/second'),
], concurrency: 5);

$responses['first']->ok();
```

**Cannot** chain `withHeaders` onto `Http::pool(...)`. Set headers on each `$pool` request.

`Http::batch(...)` adds `before` / `progress` / `then` / `catch` / `finally`, then `send()`. `defer()` runs the batch after the HTTP response is sent. Adding requests after `send()` throws `BatchInProgressException`.

## Usage

```php
$response = Http::withToken($token)
    ->acceptJson()
    ->timeout(3)
    ->post('http://example.com/users', ['name' => 'Steve']);

return $response->throw()->json();
```

Tests — **fakes**:

```php
Http::fake(); // empty 200 for every URL
Http::fake([
    'github.com/*' => Http::response(['foo' => 'bar'], 200),
    'github.com/*' => Http::failedConnection(),
    '*' => Http::response('Hello World', 200),
]);
Http::fake(['github.com/*' => Http::sequence()->push('Hello', 200)->pushStatus(404)]);
Http::preventStrayRequests(); // unmatched URLs throw instead of hitting the network
```

Assert: `assertSent`, `assertNotSent`, `assertSentCount`, `assertNothingSent`. `recorded()` returns `[Request, Response]` pairs.

## Tips and tricks

- Unlike Guzzle, 4xx/5xx are normal responses. Call `throw()` when you want exceptions.
- `Http::dd()->get(...)` dumps the outgoing request and dies.
- URI templates: `withUrlParameters([...])->get('{+endpoint}/{page}')`.
- Global User-Agent: `Http::globalRequestMiddleware` in `boot`.
- Sequence exhausted → exception unless `whenEmpty(Http::response())`.
- Allow a local sidecar while faking everything else: `allowStrayRequests(['http://127.0.0.1:5000/*'])`.

## Pitfalls

- Unfaked URLs in tests **really execute**. Use `preventStrayRequests()` or a `*` fallback.
- `retry(..., throw: false)` does not swallow connection errors.
- Pool options are per-request, not on the `Http::pool()` call.
- Default POST content type is JSON, not form-urlencoded (`asForm()`).
- `RequestException` messages truncate at 120 chars unless `truncateAt` / `dontTruncate` / `truncateExceptionsAt`.

## Short examples

```php
Http::fake();
Http::withHeaders(['X-First' => 'foo'])->post('http://example.com/users', [
    'name' => 'Taylor',
]);
Http::assertSent(fn (Request $request) =>
    $request->url() === 'http://example.com/users' && $request['name'] === 'Taylor'
);
```
