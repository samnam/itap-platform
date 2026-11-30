# Digging Deeper — runtime

Source: [Laravel master docs](https://laravel.com/docs/master) · GitHub [`laravel/docs` master](https://github.com/laravel/docs/tree/master)

Compressed skill references for Laravel **runtime** surfaces: CLI, background work, cache, events, and broadcast. Master is the upcoming-release branch; APIs can still change.

Read only the file for the surface you are changing.

| Page | Official docs | Use when |
| --- | --- | --- |
| [artisan.md](artisan.md) | [Artisan](https://laravel.com/docs/master/artisan) | Custom commands, signatures, prompting, isolation, Tinker |
| [broadcasting.md](broadcasting.md) | [Broadcasting](https://laravel.com/docs/master/broadcasting) | Reverb/Echo, `ShouldBroadcast`, private/presence channels |
| [cache.md](cache.md) | [Cache](https://laravel.com/docs/master/cache) | Store APIs, `remember`, locks, tags, memo, failover |
| [concurrency.md](concurrency.md) | [Concurrency](https://laravel.com/docs/master/concurrency) | Run independent closures in child processes |
| [context.md](context.md) | [Context](https://laravel.com/docs/master/context) | Trace IDs, log metadata, request→job context |
| [contracts.md](contracts.md) | [Contracts](https://laravel.com/docs/master/contracts) | Type-hint framework interfaces vs facades |
| [events.md](events.md) | [Events](https://laravel.com/docs/master/events) | Discovery, dispatch, queued listeners |
| [queues.md](queues.md) | [Queues](https://laravel.com/docs/master/queues) | Jobs, retries, middleware, unique jobs, batching |
| [rate-limiting.md](rate-limiting.md) | [Rate limiting](https://laravel.com/docs/master/rate-limiting) | Limit any action (not HTTP middleware) |
| [scheduling.md](scheduling.md) | [Scheduling](https://laravel.com/docs/master/scheduling) | Cron-in-code, `onOneServer`, hooks, frequencies |

Related: [queues](queues.md) + [events](events.md) + [broadcasting](broadcasting.md) share `ShouldQueue` / after-commit rules. Locks used by unique jobs, isolatable commands, and `onOneServer` live in [cache.md](cache.md).
