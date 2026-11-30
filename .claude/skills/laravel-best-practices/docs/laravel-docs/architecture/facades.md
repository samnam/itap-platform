# Facades

**Source:** https://laravel.com/docs/master/facades  
Raw: https://raw.githubusercontent.com/laravel/docs/master/facades.md

## When to use

Facades are static proxies to container objects. Use them for short, memorable calls (`Cache::get`, `Route::get`) without injecting long class names. They stay mockable in tests (`shouldReceive`). Helpers (`view()`, `response()`, `cache()`, `config()`, `url()`) are equivalent to their facades and use the same tests.

**When not to use facades:** if a class keeps growing and pulls in many facades, stop. Facades hide constructor size, so scope creep is easy. Dependency injection gives visual feedback that the class is too large — split it. Prefer constructor / method injection on services, jobs, and listeners that already have several collaborators. Do not treat facades as true PHP statics; true statics cannot be mocked the way Laravel facades can.

## Core API

| API | Purpose |
| --- | --- |
| `Illuminate\Support\Facades\*` | Built-in facades. Import from this namespace. |
| `Illuminate\Support\Facades\Facade` | Base class. `__callStatic` forwards to the container instance. |
| `getFacadeAccessor(): string` | Return the container binding key (`'cache'`, `'db'`, …). |
| `Facades\Your\Class` import | Real-time facade: resolve `Your\Class` from the container. |
| `Facade::shouldReceive(...)` | Mockery-style test double for a facade or real-time facade. |
| Helpers (`view`, `cache`, `response`, …) | Same underlying object as the matching facade. |

Common accessors (full table is on the official page): `App` → `app`; `Auth` → `auth` / instance `auth.driver`; `Cache` → `cache` / instance `cache.store`; `Config` → `config`; `DB` → `db` / instance `db.connection`; `Event` → `events`; `Gate`; `Log` → `log`; `Queue` → `queue`; `Request` → `request`; `Route` → `router`; `Storage` → `filesystem` / instance `filesystem.disk`; `View` → `view`.

## Usage

```php
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/cache', function () {
    return Cache::get('key');
});
```

`Cache` has no static `get`. `getFacadeAccessor()` returns `'cache'`. Laravel resolves that binding and calls `get` on the real cache manager.

Helpers: `View::make('profile')` and `view('profile')` are the same. `cache('key')` calls `get` on the class behind the `Cache` facade, so `Cache::shouldReceive('get')` still works.

**Real-time facades:** prefix the imported class or interface with `Facades\`. Laravel resolves the remainder of the name from the container. You do not pass the dependency into the method, but you can still `shouldReceive` in tests.

```php
use Facades\App\Contracts\Publisher;

public function publish(): void
{
    $this->update(['publishing' => now()]);
    Publisher::publish($this);
}
```

## Tips and tricks

- Facade tests use the same `shouldReceive` / `with` / `andReturn` chain as a mock of an injected object.
- Real-time facades are useful on Eloquent models where injecting a collaborator into every `publish()` call is noisy, but tests still need a mock.
- To see the real API, open the class column on the official facade reference — not the facade class itself.
- Custom facades: extend `Facade`, implement `getFacadeAccessor()`, bind that key in a provider.
- `App` facade and `app()` helper are the documented ways to `bind` / `make` outside a provider ([container](https://laravel.com/docs/master/container)).

## Pitfalls

- **Scope creep** is the documented primary danger. Many facades in one class means the class is doing too much. Split it; use injection so the constructor shows the dependency count.
- Mock the facade that owns the method (`Cache`), even if production code called the helper (`cache('key')`).
- Real-time facade import is `Facades\App\Contracts\Publisher`, not `Illuminate\Support\Facades\Publisher`. The `Facades\` prefix is a virtual namespace.
- `getFacadeAccessor()` must return a binding that exists. A typo yields a resolution error at call time, not at import time.
- Manager vs instance: `Cache` is `CacheManager`; `Cache` “instance” in the reference is `Repository` (`cache.store`). `DB` vs `db.connection`, `Auth` vs `auth.driver` — call the API on the object you actually resolved.

## Short examples

```php
use Illuminate\Support\Facades\Cache;

test('basic example', function () {
    Cache::shouldReceive('get')->with('key')->andReturn('value');

    $this->get('/cache')->assertSee('value');
});
```

```php
use App\Models\Podcast;
use Facades\App\Contracts\Publisher;

public function test_podcast_can_be_published(): void
{
    $podcast = Podcast::factory()->create();

    Publisher::shouldReceive('publish')->once()->with($podcast);

    $podcast->publish();
}
```

```php
use Illuminate\Support\Facades\Facade;

class Cache extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'cache';
    }
}
```

```php
// Helper and facade — no practical difference
return Illuminate\Support\Facades\View::make('profile');
return view('profile');

Route::get('/users', function () {
    return response()->json([/* ... */]);
});
```
