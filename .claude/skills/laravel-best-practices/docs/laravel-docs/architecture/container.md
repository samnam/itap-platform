# Service Container

**Source:** https://laravel.com/docs/master/container  
Raw: https://raw.githubusercontent.com/laravel/docs/master/container.md

## When to use

Type-hint constructors on controllers, listeners, middleware, and job `handle()` methods first. Zero-configuration resolution builds concrete classes with no bindings. Manually use the container when you (1) type-hint an **interface** and must say which implementation to use, or (2) write a **package** that registers services for other apps.

## Core API

| Method / attribute | Lifetime / behavior |
| --- | --- |
| `bind($abstract, $concrete)` | New instance every resolve. Closure receives `Application $app`. |
| `bindIf(...)` | Bind only if that type is not already registered. |
| `singleton(...)` / `singletonIf(...)` | One instance for the whole container life. |
| `#[Singleton]` | Same as `singleton`, on the class or interface. |
| `scoped(...)` / `scopedIf(...)` | One instance per request / job lifecycle; flushed on a new lifecycle (Octane worker request, queue job). |
| `#[Scoped]` | Same as `scoped`. |
| `instance($abstract, $object)` | Always return this existing object. |
| `bind(Interface::class, Impl::class)` | Inject `Impl` wherever `Interface` is type-hinted. |
| `#[Bind(Impl::class)]` | Interface → implementation without a provider. Optional `environments:`. |
| `when($class)->needs($type)->give(...)` | Contextual binding. `give` can be a value, closure, or class list. |
| `giveTagged` / `giveConfig` | Inject all tagged bindings, or a config value. |
| `tag($abstracts, $tag)` / `tagged($tag)` | Group bindings; resolve the group. |
| `extend($abstract, fn ($service, $app))` | Decorate a resolved service; return the replacement. |
| `make($abstract)` | Resolve by class or interface name. |
| `makeWith($abstract, [...])` | Pass constructor args the container cannot resolve. |
| `bound($abstract)` | Whether that type was **explicitly** bound. |
| `App::call($callable)` | Invoke a method or closure and inject its type-hints. |
| `resolving` / `rebinding` | Callbacks when an object is built, or a binding is replaced. |

Outside a provider: `App::bind` / `App::make`, or `app($class)`. Type-hint `Illuminate\Container\Container` to receive the container. PSR-11: `ContainerInterface::get()` throws `NotFoundExceptionInterface` if never bound, `ContainerExceptionInterface` if bound but unresolvable.

## Usage

Register bindings in a [service provider](https://laravel.com/docs/master/providers) via `$this->app`. Closures receive the container so they can `make()` sub-dependencies. You may omit the abstract and let Laravel infer it from the closure return type.

Do **not** bind classes that only depend on concretes — reflection is enough.

Controllers, listeners, middleware, and similar types are always resolved from the container, so constructor type-hints work without `make()`. Same for job `handle()` parameters.

Contextual attributes avoid provider glue for drivers and config: `#[Storage('local')]`, `#[Auth('web')]`, `#[Cache('redis')]`, `#[Config('app.timezone')]`, `#[Context('uuid')]`, `#[DB('mysql')]`, `#[Give(Impl::class)]`, `#[Log('daily')]`, `#[RouteParameter('photo')]`, `#[Tag('reports')]`, `#[CurrentUser]`. Custom attributes implement `Illuminate\Contracts\Container\ContextualAttribute` and define `resolve()`.

## Tips and tricks

- `when([A::class, B::class])->needs(...)->give(...)` shares one contextual rule.
- Primitive constructor args: `->needs('$variableName')->give($value)`.
- Variadic `Filter ...$filters`: `when(Firewall::class)->needs(Filter::class)->give([NullFilter::class, ...])`.
- Combine `#[Bind(RedisEventPusher::class)]` with `#[Singleton]` or `#[Scoped]` on the interface.
- Multiple `#[Bind]` attributes: one implementation per environment list (`local`, `testing`, …).
- `extend` is the documented way to decorate a service after it is resolved.

## Pitfalls

- `singleton` survives across Octane requests and queue jobs on the same worker. Use `scoped` for per-request / per-job state (DB connections you must not leak, request-specific caches).
- `bound()` is false for a class that only uses zero-configuration resolution — it was never explicitly bound.
- `makeWith` keys are constructor parameter **names**.
- Registering `terminable` middleware as a `singleton` is required if `handle` and `terminate` must share the same instance ([middleware](https://laravel.com/docs/master/middleware)).
- PSR-11 `get()` on an unbound id is not the same as Laravel `make()` on a concrete class: `get()` can throw `NotFoundExceptionInterface`.

## Short examples

```php
use App\Services\PodcastParser;
use App\Services\Transistor;
use Illuminate\Contracts\Foundation\Application;

$this->app->bind(Transistor::class, function (Application $app) {
    return new Transistor($app->make(PodcastParser::class));
});

$this->app->singleton(Transistor::class, function (Application $app) {
    return new Transistor($app->make(PodcastParser::class));
});

$this->app->scoped(Transistor::class, function (Application $app) {
    return new Transistor($app->make(PodcastParser::class));
});

$this->app->instance(Transistor::class, new Transistor(new PodcastParser));
```

```php
use App\Contracts\EventPusher;
use App\Services\RedisEventPusher;

$this->app->bind(EventPusher::class, RedisEventPusher::class);

$transistor = $this->app->make(Transistor::class);
$transistor = $this->app->makeWith(Transistor::class, ['id' => 1]);
$transistor = app(Transistor::class);
```

```php
use App\Http\Controllers\PhotoController;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

$this->app->when(PhotoController::class)
    ->needs(Filesystem::class)
    ->give(fn () => Storage::disk('local'));

$this->app->when(PhotoController::class)
    ->needs('$timezone')
    ->giveConfig('app.timezone');
```
