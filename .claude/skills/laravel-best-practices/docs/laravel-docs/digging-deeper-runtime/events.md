# Events

Source: [laravel.com/docs/master/events](https://laravel.com/docs/master/events) · [raw events.md](https://raw.githubusercontent.com/laravel/docs/master/events.md)

## When to use

Decouple side effects (mail, Slack, indexing) from the code that caused them. One event, many independent listeners. Use queued listeners for slow work.

## Core API

| Surface | Role |
| --- | --- |
| `make:event` / `make:listener --event=` | Generate classes |
| Discovery | Scan `Listeners`; methods `handle*` / `__invoke` type-hint the event |
| `withEvents(discover: [...])` | Extra listener dirs (`*` wildcards OK) |
| `Event::listen` / `queueable()` | Manual / queued closure listeners |
| `Dispatchable` `::dispatch` / `dispatchIf` / `dispatchUnless` | Fire |
| `ShouldQueue` on listener | Queue the listener |
| `ShouldQueueAfterCommit` | Wait for DB commit |
| `ShouldBeUnique` / `ShouldBeUniqueUntilProcessing` | Unique queued listeners |
| `ShouldDispatchAfterCommit` on event | Defer the event until commit |
| `Event::defer(fn, $events?)` | Buffer events until the closure finishes |
| `event:list` / `event:cache` / `event:clear` | Inspect / cache discovery |
| Subscribers | One class, `subscribe($events)` |

## Usage

**Discovery** — Laravel registers `handle` / `__invoke` from the `Listeners` directory:

```php
class SendPodcastNotification
{
    public function handle(PodcastProcessed $event): void { /* ... */ }
}

public function handle(PodcastProcessed|PodcastPublished $event): void { /* union types */ }
```

```php
->withEvents(discover: [
    __DIR__.'/../app/Domain/Orders/Listeners',
    __DIR__.'/../app/Domain/*/Listeners',
])
```

Cache listeners in production: `optimize` or `event:cache`.

**Queued listeners:**

```php
class SendShipmentNotification implements ShouldQueue { /* ... */ }

#[Connection('sqs')]
#[Queue('listeners')]
#[Delay(60)]
class SendShipmentNotification implements ShouldQueue {}
```

Runtime: `viaConnection()`, `viaQueue()`, `withDelay()`. Skip queueing: `shouldQueue($event): bool`. Closures: `Event::listen(queueable(function (PodcastProcessed $event) { /* ... */ }));`. Attach job middleware via `middleware()`. Unique: `ShouldBeUnique` + `uniqueId()` / `#[UniqueFor]`. Failed: `failed($event, $exception)` plus `Tries` like jobs.

**Dispatch:**

```php
OrderShipped::dispatch($order);
OrderShipped::dispatchIf($condition, $order);
```

Implement `ShouldDispatchAfterCommit` on the event to wait for the transaction. `Event::defer(function () { /* creates */ });` fires listeners after the block (discarded on exception).

## Tips and tricks

- `make:event` / `make:listener` with no args prompts for names.
- Wildcard: `Event::listen('event.*', function (string $eventName, array $data) {})`.
- Encrypted queued listeners: `ShouldBeEncrypted`.
- `Event::fake()` / scoped fakes for tests (see testing section of the official page).

## Pitfalls

- Queued listeners dispatched inside a transaction can run before commit — use `ShouldQueueAfterCommit` or `after_commit`.
- Unique listeners need a lock-capable **shared** cache.
- `event:cache` must run on deploy or discovery is slow / stale.
- Discovery only sees `handle*` / `__invoke` type-hints — other method names are ignored.

## Short examples

```php
Event::listen(PodcastProcessed::class, SendPodcastNotification::class);

class RewardGiftCard implements ShouldQueue
{
    public function shouldQueue(OrderCreated $event): bool
    {
        return $event->order->subtotal >= 5000;
    }
}

Event::defer(function () {
    $user = User::create(['name' => 'Victoria Otwell']);
    $user->posts()->create(['title' => 'My first post!']);
}, ['eloquent.created: '.User::class]);
```
