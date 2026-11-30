# Mocking

Source: https://laravel.com/docs/master/mocking

Raw: https://raw.githubusercontent.com/laravel/docs/master/mocking.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

Related (fakes are **not** on the Mocking page): [events](https://laravel.com/docs/master/events), [mail](https://laravel.com/docs/master/mail), [queues](https://laravel.com/docs/master/queues) (`Bus` / `Queue`), [HTTP client](https://laravel.com/docs/master/http-client).

## When to use

- Stop listeners, mail, jobs, or outbound HTTP during a Feature test and assert they were (or were not) invoked.
- Bind a Mockery double into the container, spy a facade, or freeze/travel time.

## Core API

### This page (Mockery + time)

| API | Role |
| --- | --- |
| `$this->instance($class, $mock)` / `$this->mock()` | Container mock |
| `$this->partialMock()` | Unmocked methods run for real |
| `$this->spy()` / `Cache::spy()` | Record calls; assert after |
| `Cache::expects('get')->with('key')->andReturn('value')` | Facade mock |
| `$this->travel(5)->days()` / `travelTo` / `travelBack` / `freezeTime` | Time |

Pest and PHPUnit tabs share the same helpers on the Feature test case.

### Facade fakes (related docs)

| Fake | Typical assertions |
| --- | --- |
| `Event::fake()` | `assertDispatched`, `assertNotDispatched`, `assertNothingDispatched` |
| `Mail::fake()` | `assertSent`, `assertQueued`, `assertNothingSent` |
| `Queue::fake()` | `assertPushed`, `assertNothingPushed` |
| `Bus::fake()` | Chains/batches: `assertChained`, `assertBatched` |
| `Http::fake()` | Stub HTTP client; `assertSent`, `preventStrayRequests` |
| `Notification::fake()` / `Storage::fake()` | Notifications / disk |

## Usage (compressed)

Container:

```php
$mock = $this->mock(Service::class, function (MockInterface $mock) {
    $mock->expects('process');
});
```

Facade mock vs spy:

```php
Cache::expects('get')->with('key')->andReturn('value');
$this->get('/users');

Cache::spy();
$this->get('/');
Cache::shouldHaveReceived('put')->with('name', 'Taylor', 10);
```

Time: `$this->travel(5)->days()`, `$this->travel(-5)->hours()`, `$this->travelTo(now()->minus(hours: 6))`, `$this->travelBack()`. Closures freeze for the callback then resume. `freezeTime` / `freezeSecond`.

**Events** — listeners do not run:

```php
Event::fake();
// … code under test …
Event::assertDispatched(OrderShipped::class);
Event::assertDispatched(OrderShipped::class, 2);
Event::assertNotDispatched(OrderFailedToShip::class);
```

Subset: `Event::fake([OrderCreated::class])` or `Event::fake()->except([...])`. `Event::fakeFor(fn () => …)` for a scoped block.

**Mail:**

```php
Mail::fake();
Mail::assertSent(OrderShipped::class);
Mail::assertSent(OrderShipped::class, 'example@laravel.com');
Mail::assertQueued(OrderShipped::class); // queued mailables, not assertSent
```

**Queue vs Bus:** `Queue::fake()` then `assertPushed(ShipOrder::class)`. Job **chains/batches** use `Bus::fake()` then `Bus::assertChained([ShipOrder::class, RecordShipment::class])` or `Bus::assertBatched(...)`.

**HTTP client:**

```php
Http::fake(); // empty 200s
Http::fake(['github.com/*' => Http::response(['foo' => 'bar'], 200)]);
Http::preventStrayRequests();
Http::assertSent(fn (Request $request) => $request->url() === 'http://example.com/users');
```

## Tips and tricks

- Fake first, then run the code, then assert — same pattern on Event, Mail, Queue, Http.
- Pass a closure to `assertDispatched` / `assertSent` / `assertPushed` for payload checks.
- `Http::fake(['*' => …])` stubs unmatched URLs; without `*`, unlisted URLs still hit the network.
- Test listener/job **handle** methods in their own cases; the fake only checks dispatch.

## Pitfalls

- **Do not mock `Request`.** Pass input to `get`/`post`. **Do not mock `Config`.** Use `Config::set`.
- Call `Event::fake()` **after** factories if models rely on `creating` events (e.g. UUIDs).
- Queued mail → `Mail::assertQueued`, not `assertSent`.
- `Bus::fake()` is for chains/batches; “was this job pushed?” is `Queue::fake()`.
- `Http::fake()` with no patterns still allows real requests to unfaked URLs unless you `preventStrayRequests()` or stub `*`.
- After `Event::fake()`, **no listeners run** — including ones your test setup needed.

## Short examples

```php
test('orders can be shipped', function () {
    Event::fake();
    Mail::fake();
    Bus::fake();
    Http::fake(['api.example.com/*' => Http::response(['ok' => true])]);

    // … ship order …

    Event::assertDispatched(OrderShipped::class);
    Mail::assertSent(OrderShipped::class);
    Bus::assertChained([ShipOrder::class, RecordShipment::class]);
    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.example.com'));
});
```
