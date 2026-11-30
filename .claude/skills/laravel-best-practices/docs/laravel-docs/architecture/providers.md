# Service Providers

**Source:** https://laravel.com/docs/master/providers  
Raw: https://raw.githubusercontent.com/laravel/docs/master/providers.md  
Also: [request lifecycle](https://laravel.com/docs/master/lifecycle)

## When to use

Providers are the central place to bootstrap the app: container bindings, event listeners, middleware, and routes. Use a provider when you need to register a service, a view composer, a macro, or package bootstrapping. Use `AppServiceProvider` for small apps. Split into several providers when bootstrapping grows. Defer a provider only when it **only** registers container bindings.

## Core API

| API | Purpose |
| --- | --- |
| `Illuminate\Support\ServiceProvider` | Base class. `$this->app` is the container. |
| `register(): void` | Bind into the container **only**. No listeners, routes, or other work. |
| `boot(): void` | Runs after **all** providers have `register()`ed. Safe to use any bound service. |
| `boot(ResponseFactory $response)` | `boot` parameters are injected by the container. |
| `public $bindings` | Array of `abstract => concrete` registered as `bind`. |
| `public $singletons` | Array of `abstract => concrete` registered as `singleton`. |
| `bootstrap/providers.php` | Array of user-defined and third-party provider classes. |
| `php artisan make:provider Name` | Generates the class and **appends** it to `bootstrap/providers.php`. |
| `DeferrableProvider` + `provides(): array` | Load this provider only when one of its bindings is resolved. |

Lifecycle order ([lifecycle](https://laravel.com/docs/master/lifecycle)): instantiate each provider → call `register` on all → call `boot` on all. That order is why `boot` may depend on other providers’ bindings.

## Usage

**`register`:** only container bindings (`bind`, `singleton`, `scoped`, interface maps). If you register listeners or routes here, you can resolve a service whose provider has not loaded yet.

**`boot`:** view composers, event listeners, macros, gates, anything that needs other services. Example from the docs: `View::composer(...)`.

**Registration:** `bootstrap/providers.php` returns class names:

```php
return [
    App\Providers\AppServiceProvider::class,
];
```

`make:provider` adds the class automatically. If you create the class by hand, add it to that array yourself.

Laravel itself uses dozens of providers (mailer, queue, cache, …). Many framework providers are deferred: they load only when their services are needed.

User-defined providers live in `app/Providers`. Default `AppServiceProvider` is the documented place for application bindings and bootstrap.

## Tips and tricks

- Prefer `$bindings` / `$singletons` when many mappings are a class name to a class name (no factory closure).
- Type-hint `boot()` instead of calling `$this->app->make()` for services you need while booting.
- Defer only binding-only providers: implement `Illuminate\Contracts\Support\DeferrableProvider` and return every abstract you bind from `provides()`. Laravel compiles that map and loads the provider on first resolve.
- One provider per concern in large apps (lifecycle docs): granular bootstrap instead of one giant `AppServiceProvider`.

## Pitfalls

- **`register` is not `boot`.** Listeners, routes, `View::`, `Gate::`, and similar belong in `boot`. Using them in `register` can hit a provider that has not loaded.
- A deferred provider that also registers routes or listeners is wrong: deferral is for binding-only providers. If you `boot` side effects, do not defer.
- `provides()` must list **every** binding the deferred provider registers, or resolve will miss the provider.
- Hand-written providers that are missing from `bootstrap/providers.php` never run. `make:provider` is the path that auto-registers.
- `register` all-then-`boot` all is global. You cannot assume your `boot` runs before another provider’s `boot`; you **can** assume every `register` has finished.

## Short examples

```php
namespace App\Providers;

use App\Services\Riak\Connection;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class RiakServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Connection::class, function (Application $app) {
            return new Connection(config('riak'));
        });
    }
}
```

```php
use App\Contracts\DowntimeNotifier;
use App\Contracts\ServerProvider;
use App\Services\DigitalOceanServerProvider;
use App\Services\PingdomDowntimeNotifier;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public $bindings = [
        ServerProvider::class => DigitalOceanServerProvider::class,
    ];

    public $singletons = [
        DowntimeNotifier::class => PingdomDowntimeNotifier::class,
    ];
}
```

```php
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Support\Facades\View;

public function boot(ResponseFactory $response): void
{
    View::composer('view', function () {
        // ...
    });

    $response->macro('serialized', function (mixed $value) {
        // ...
    });
}
```

```php
use App\Services\Riak\Connection;
use Illuminate\Contracts\Support\DeferrableProvider;

class RiakServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton(Connection::class, function ($app) {
            return new Connection($app['config']['riak']);
        });
    }

    public function provides(): array
    {
        return [Connection::class];
    }
}
```

```php
// bootstrap/providers.php
return [
    App\Providers\AppServiceProvider::class,
    App\Providers\ComposerServiceProvider::class,
];
```
