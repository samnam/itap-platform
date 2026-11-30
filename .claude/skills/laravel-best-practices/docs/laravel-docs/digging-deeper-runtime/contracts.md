# Contracts

Source: [laravel.com/docs/master/contracts](https://laravel.com/docs/master/contracts) · [raw contracts.md](https://raw.githubusercontent.com/laravel/docs/master/contracts.md)

## When to use

Type-hint Laravel service **interfaces** instead of facades when you want explicit constructor dependencies. Required for packages that talk to Laravel without requiring concrete framework implementations (`illuminate/contracts` on GitHub). Most apps can use facades without issue. Contracts and facades are not mutually exclusive.

## Core API

Contracts live in `Illuminate\Contracts\*`. The container injects the bound implementation when you type-hint the interface on a container-resolved class (controllers, listeners, middleware, jobs, route closures).

How to use: type-hint the contract; do not `new` an implementation.

```php
use Illuminate\Contracts\Redis\Factory;

class CacheOrderInformation
{
    public function __construct(protected Factory $redis) {}

    public function handle(OrderWasPlaced $event): void { /* ... */ }
}
```

## Usage

Each contract has a framework implementation. Facades are a static proxy to the same services; most facades have an equivalent contract.

**High-traffic contracts → facade**

| Contract | Facade |
| --- | --- |
| `Cache\Factory` | `Cache` |
| `Cache\Repository` | `Cache::driver()` |
| `Cache\Lock` / `LockProvider` / `Store` | — |
| `Queue\Factory` / `Queue` / `ShouldQueue` | `Queue` / `Queue::connection()` |
| `Bus\Dispatcher` | `Bus` |
| `Events\Dispatcher` | `Event` |
| `Broadcasting\Factory` / `ShouldBroadcast` / `ShouldBroadcastNow` | `Broadcast` |
| `Console\Kernel` | `Artisan` |
| `Container\Container` / `Foundation\Application` | `App` |
| `Mail\Mailer` / `MailQueue` | `Mail` / `Mail::queue()` |
| `Notifications\Factory` | `Notification` |
| `Redis\Factory` | `Redis` |
| `Filesystem\Factory` / `Filesystem` / `Cloud` | `Storage` / `disk()` / `cloud()` |
| `Routing\ResponseFactory` / `UrlGenerator` | `Response` / `URL` |
| `Validation\Factory` / `Validator` | `Validator` / `Validator::make()` |
| `View\Factory` / `View` | `View` / `View::make()` |
| `Auth\Factory` / `Guard` / `Access\Gate` | `Auth` / `Auth::guard()` / `Gate` |
| `Hashing\Hasher` / `Encryption\Encrypter` | `Hash` / `Crypt` |
| `Session\Session` | `Session::driver()` |
| `Config\Repository` | `Config` |
| `Translation\Translator` | `Lang` |
| `Pagination\Paginator` / `LengthAwarePaginator` | — |
| `Pipeline\Pipeline` | `Pipeline` |
| `Cookie\Factory` / `QueueingFactory` | `Cookie` / `Cookie::queue()` |
| `Support\Arrayable` / `Jsonable` / `Responsable` / `Renderable` | — |
| `Auth\PasswordBrokerFactory` | `Password` |

Also: `Auth\Authenticatable`, `UserProvider`, `CanResetPassword`; `Queue\Job`, `QueueableEntity`; `Validation\ValidationRule`; `View\Engine`. Full table: official contract reference.

## Tips and tricks

- Package authors: depend on `illuminate/contracts` instead of `laravel/framework`.
- Prefer contracts in library-style classes; facades in controllers/closures is documented as fine.
- Keep class responsibilities focused — then contract vs facade is mostly taste.
- Controllers, listeners, middleware, jobs, and route closures are container-resolved, so constructor type-hints work there.

## Pitfalls

- Type-hinting a contract only works if the class is resolved from the container.
- Do not bind your own implementation unless you intend to replace the core service.
- `ShouldQueue` / `ShouldBroadcast` are marker contracts, not services you inject.
- Facades do not require constructor injection; mixing both in one class is allowed.

## Short examples

```php
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

public function __construct(protected Repository $cache) {}

class ProcessPodcast implements ShouldQueue { /* ... */ }
```
