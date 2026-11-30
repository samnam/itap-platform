# Queues

Source: [laravel.com/docs/master/queues](https://laravel.com/docs/master/queues) · [raw queues.md](https://raw.githubusercontent.com/laravel/docs/master/queues.md)

## When to use

Move slow work (CSV, mail, HTTP) off the request. Connections (Redis, SQS, database, …) vs queues (named stacks on a connection). Default connection in new apps is `database`. Horizon is the Redis dashboard.

## Core API

| Surface | Role |
| --- | --- |
| `make:job` / `ShouldQueue` + `Queueable` | Async job class |
| `::dispatch` / `dispatchIf` / `dispatchUnless` / `dispatchSync` | Push or run now |
| `delay` / `withoutDelay` / `afterCommit` / `beforeCommit` | When it becomes available |
| `onQueue` / `onConnection` / `Queue::route` | Routing |
| `#[Tries]` / `tries()` / `retryUntil()` / `#[MaxExceptions]` | Retries |
| `#[Timeout]` / `#[FailOnTimeout]` / `#[Backoff]` | Time limits / backoff |
| `middleware()` | `RateLimited`, `WithoutOverlapping`, `ThrottlesExceptions`, `Skip`, `FailOnException`, `SkipIfBatchCancelled` |
| `ShouldBeUnique` / `ShouldBeUniqueUntilProcessing` / `#[UniqueFor]` / `uniqueId()` | Dedup dispatch via cache lock |
| `Bus::chain` / `catch` | Sequential jobs |
| `Bus::batch` + `Batchable` | Parallel group; `then` / `catch` / `finally` / `progress` |
| `queue:work` / `queue:listen` / `queue:retry` / `queue:failed` | Workers and failures |

## Usage

```php
class ProcessPodcast implements ShouldQueue
{
    use Queueable;
    public function __construct(public Podcast $podcast) {}
    public function handle(AudioProcessor $processor): void { /* ... */ }
}

ProcessPodcast::dispatch($podcast);
ProcessPodcast::dispatch($podcast)->delay(now()->plus(minutes: 10))->onQueue('emails');
ProcessPodcast::dispatchSync($podcast);
ProcessPodcast::dispatch($podcast)->afterCommit();
RecordDelivery::dispatch($order)->onConnection('deferred'); // after HTTP response, same process
RecordDelivery::dispatch($order)->onConnection('background'); // after response, child process
```

Eloquent models serialize by ID; use `withoutRelations()` / `#[WithoutRelations]`. Binary payloads: `base64_encode`. SQS delay max 15 minutes.

**Retries:** default is **one** attempt. `php artisan queue:work --tries=3 --backoff=3 --timeout=30`. Job wins over CLI:

```php
#[Tries(5)]
#[MaxExceptions(3)]
#[Timeout(120)]
#[FailOnTimeout]
#[Backoff(3)]
class ProcessPodcast implements ShouldQueue {}
```

`retryUntil(): DateTime` overrides `tries`. `backoff()` may return an int or `[1, 5, 10]`. `--tries=0` retries forever. Timeout must be **less than** `retry_after` and needs PCNTL.

**Unique jobs** (lock-capable cache; not applied inside batches):

```php
#[UniqueFor(3600)]
class UpdateSearchIndex implements ShouldQueue, ShouldBeUnique
{
    public function uniqueId(): string { return $this->product->id; }
    public function uniqueVia(): Repository { return Cache::driver('redis'); }
}
```

`ShouldBeUniqueUntilProcessing` releases the lock when handling starts. Overlap of *processing* (not dispatch): `WithoutOverlapping` middleware.

**Middleware:** `make:job-middleware`. Also attach to queued listeners/mail/notifications.

```php
public function middleware(): array
{
    return [
        new RateLimited('uploads'),
        new WithoutOverlapping($this->user->id),
        (new ThrottlesExceptions(10, 5 * 60))->backoff(5),
        new FailOnException([AuthorizationException::class]),
        Skip::when($condition),
        new SkipIfBatchCancelled,
    ];
}
```

`WithoutOverlapping`: `releaseAfter`, `dontRelease`, `expireAfter`, `shared()`. Needs lock drivers. Redis variants: `RateLimitedWithRedis`, `ThrottlesExceptionsWithRedis`.

**Batching** (`then` / `catch` / `finally`):

```php
class ImportCsv implements ShouldQueue { use Batchable, Queueable; }

$batch = Bus::batch([new ImportCsv(1, 100), new ImportCsv(101, 200)])
    ->before(fn (Batch $b) => /* created */)
    ->progress(fn (Batch $b) => /* one job OK */)
    ->then(fn (Batch $b) => /* all succeeded */)
    ->catch(fn (Batch $b, Throwable $e) => /* first failure */)
    ->finally(fn (Batch $b) => /* done */)
    ->name('Import CSV')->onQueue('imports')->dispatch();
```

Chains: `Bus::chain([...])->catch(fn (Throwable $e) => ...)->dispatch()`. Closures: `dispatch(fn () => ...)->catch(...)`. Do not use `$this` in serialized callbacks. `$this->delete()` does **not** stop a chain; only failure does.

Worker: `queue:work redis --queue=high,default`. Restart on deploy (`queue:restart`). `queue:listen` reloads code, slower. Failed jobs: `make:queue-failed-table`, `queue:failed`, `queue:retry`, `queue:retry-batch {uuid}`. Sync failures are **not** stored. `failed(Throwable $e)` on the job: `MaxAttemptsExceededException` vs `TimeoutExceededException`. `$this->release($seconds)` / `$this->fail($e)` from `handle`. Missing models: `#[DeleteWhenMissingModels]` quietly discards the job instead of throwing `ModelNotFoundException`.

## Tips and tricks

- Priority = worker `--queue=high,default` plus `onQueue`.
- `after_commit` on the connection also delays listeners, mail, notifications, broadcasts.
- `FailOnException` stops retries for persistent errors while keeping `Tries` for transient ones.
- FIFO SQS: `onGroup`, `deduplicationId()`.
- Failover connection in `config/queue.php`. Database driver: `make:queue-table`.

## Pitfalls

- Unique jobs and `WithoutOverlapping` need a **shared** lock store. Unique does not apply to batched jobs.
- Dispatch inside a transaction without `after_commit` / `afterCommit` races the worker.
- Default one try: RateLimited/WithoutOverlapping releases still count as attempts — raise `Tries`.
- `--timeout` ≥ `retry_after` can double-process. `FailOnTimeout` does not retry.
- Workers are long-lived; static state sticks until `queue:restart`.
- Redis queue driver does not support Redis `serializer` / `compression` options.
- Loaded relations inflate payloads; constraints are **not** reapplied on unserialize.

## Short examples

```php
Bus::chain([new ProcessPodcast, new OptimizePodcast, new ReleasePodcast])->dispatch();
dispatch(function () use ($podcast) { $podcast->publish(); })->name('Publish Podcast');
php artisan queue:work --tries=3 --backoff=3
php artisan queue:retry-batch 32dbc76c-4f82-4749-b610-a639fe0099b5
```
