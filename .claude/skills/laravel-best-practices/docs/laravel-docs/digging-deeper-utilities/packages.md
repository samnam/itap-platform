# Package Development

Source: https://laravel.com/docs/master/packages

Raw: https://raw.githubusercontent.com/laravel/docs/master/packages.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Building a **Laravel-specific** package (routes, views, config, migrations).
- Registering a provider/facade so `composer require` just works (**discovery**).
- Publishing config, views, assets, or migrations for the host app.

Stand-alone PHP packages (Carbon, Pest) only need Composer. This page is for Laravel integration.

## Core API

Provider: extend `Illuminate\Support\ServiceProvider` (`register` + `boot`). Depend on `illuminate/support`. Tests: Orchestral Testbench (packages do not get full app test helpers).

### Discovery

In the **package** `composer.json`:

```json
"extra": {
    "laravel": {
        "providers": ["Barryvdh\\Debugbar\\ServiceProvider"],
        "aliases": { "Debugbar": "Barryvdh\\Debugbar\\Facade" }
    }
}
```

Host app opt-out:

```json
"extra": { "laravel": { "dont-discover": ["barryvdh/laravel-debugbar"] } }
```

`dont-discover: ["*"]` disables all package discovery.

### Load vs publish

| Resource | Load (always) | Publish (optional copy) |
| --- | --- | --- |
| Config | `mergeConfigFrom($path, 'courier')` in **`register`** | `publishes([$path => config_path('courier.php')])` in `boot` |
| Routes | `loadRoutesFrom` (skips if routes cached) | — |
| Views | `loadViewsFrom($path, 'courier')` → `courier::dashboard` | `resource_path('views/vendor/courier')` |
| Lang | `loadTranslationsFrom($path, 'courier')` → `courier::messages.welcome`; `loadJsonTranslationsFrom` | `langPath('vendor/courier')` |
| Migrations | — | `publishesMigrations` (rewrites timestamps) |
| Assets | — | `publishes([… => public_path('vendor/courier')], 'public')` |
| Commands | `$this->commands([...])` when `runningInConsole()` | — |

Tags: second argument to `publishes` / `publishesMigrations` (`courier-config`). Users: `php artisan vendor:publish --tag=courier-config` or `--provider="Your\Package\ServiceProvider"`. Force assets: `--tag=public --force`.

Views: Laravel checks `resources/views/vendor/{package}` **first**, then the package directory.

Components: `Blade::component('package-alert', AlertComponent::class)` or `Blade::componentNamespace('Nightshade\\Views\\Components', 'nightshade')` → `<x-nightshade::calendar />`. Anonymous: `components/` under the views path → `<x-courier::alert />`.

Also: `AboutCommand::add('My Package', fn () => ['Version' => '1.0.0'])`, `$this->optimizes(optimize: 'package:optimize', clear: 'package:clear-optimizations')`, `$this->reloads('package:reload')` so `optimize` / `reload` invoke package commands.

## Usage

```php
public function register(): void
{
    $this->mergeConfigFrom(__DIR__.'/../config/courier.php', 'courier');
}

public function boot(): void
{
    $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    $this->loadViewsFrom(__DIR__.'/../resources/views', 'courier');
    $this->publishes([
        __DIR__.'/../config/courier.php' => config_path('courier.php'),
    ], 'courier-config');
    $this->publishesMigrations([
        __DIR__.'/../database/migrations' => database_path('migrations'),
    ], 'courier-migrations');
}
```

## Tips and tricks

- Discover providers so users never edit `bootstrap/providers.php`.
- Tag publish groups so config is not tied to public assets.
- `publishesMigrations` so timestamps do not collide with the app.
- Register Artisan commands only when `runningInConsole()`.

## Pitfalls

- **No closures in published config** — `config:cache` cannot serialize them.
- `mergeConfigFrom` merges **only the first level**. Partial nested arrays in the app config will not pick up package defaults for missing nested keys.
- Facades vs contracts: package tests lack app helpers unless you use Testbench.
- Forgetting discovery means the provider never boots.

## Short examples

```shell
php artisan vendor:publish --tag=courier-config
php artisan vendor:publish --tag=public --force
```
