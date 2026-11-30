# Laravel Pennant

Source: https://laravel.com/docs/master/pennant

Raw: https://raw.githubusercontent.com/laravel/docs/master/pennant.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Feature flags: incremental rollout, A/B, trunk-based release.
- Stored, **scoped** values (usually the authenticated user) — not a one-off `config()` toggle.
- Custom drivers exist; default is `database`. Use `array` for in-memory / tests.

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/pennant` |
| Publish | `php artisan vendor:publish --provider="Laravel\Pennant\PennantServiceProvider"` |
| Table | `features` (database driver); then `migrate` |
| Config | `config/pennant.php` — default store `database` or `array` |
| Define | `Feature::define('name', fn (User $user) => …)` or `php artisan pennant:feature NewApi` |
| Check | `Feature::active`, `inactive`, `allAreActive`, `someAreActive`, `when`, `unless` |
| Scope | `Feature::for($user)`; default = current user |
| Mutate | `activate`, `deactivate`, `forget`, `activateForEveryone`, `purge` |
| Artisan | `pennant:purge`, `--except`, `--except-registered` |
| HTTP | `EnsureFeaturesAreActive::using(...)` — **400** if inactive |
| Blade | `@feature`, `@featureany` |
| Discover | `Feature::discover()` so `all()` includes class features |

## Usage (compressed)

```php
Feature::define('new-api', fn (User $user) => match (true) {
    $user->isInternalTeamMember() => true,
    $user->isHighTrafficCustomer() => false,
    default => Lottery::odds(1 / 100),
});

Feature::define('site-redesign', Lottery::odds(1, 1000));
```

First check stores the result; later checks skip the closure. Class features: `resolve(User $user)` in `app/Features`; `#[Name('new-api')]` to decouple storage name. Classes are container-resolved.

```php
Feature::active('new-api');
Feature::for($user)->active('new-api');
Feature::active(NewApi::class);
Feature::when(NewApi::class, fn () => $new, fn () => $legacy);
```

`HasFeatures` on a model: `$user->features()->active('new-api')`, `value()`, `values()`. Rich values (e.g. button color) via `Feature::value` / `activate('purchase-button', 'seafoam-green')`.

Outside HTTP (jobs/commands): pass `Feature::for($scope)` or set a default scope. Nullable scope is documented for guests.

```php
Feature::activate('new-api');
Feature::for($user->team)->deactivate('billing-v2');
Feature::forget('purchase-button'); // re-resolve from definition
Feature::activateForEveryone('new-api');
Feature::purge('new-api');
```

Bulk methods update **stored** rows only — also change the definition. Eager load to avoid N+1 on `database`: `Feature::for($users)->load(['notifications-beta'])` / `loadMissing` / `loadAll`.

Tests: redefine the feature or `Feature::activate` for the test user. Custom driver: implement the driver contract and register it; features may be defined externally.

## Tips and tricks

- `Lottery::odds` for percentage rollouts; stored so a user does not flip every request.
- Intercept checks (see docs) to force values without rewriting definitions.
- In-memory cache is per-request; `load` is for many scopes.
- `pennant:purge` in deploy when a flag is removed or the definition changed globally.

## Pitfalls

- Checking flags in a queue without a scope → wrong/missing user.
- `Feature::all()` omits class features never checked unless `discover()`.
- `activateForEveryone` does not replace the PHP definition.
- Middleware returns **400**, not 403.
- Purging in production without updating definitions re-rolls lotteries.

## Short examples

```php
Route::get('/api/servers', fn () => /* … */)
    ->middleware(EnsureFeaturesAreActive::using('new-api', 'servers-api'));
```

```blade
@feature('site-redesign')
    {{-- active --}}
@else
    {{-- inactive --}}
@endfeature
```
