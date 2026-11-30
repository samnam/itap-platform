# Laravel Sanctum

Source: https://laravel.com/docs/master/sanctum

Raw: https://raw.githubusercontent.com/laravel/docs/master/sanctum.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- First-party **SPA** (cookie session), **mobile**, or simple **personal access tokens**.
- **Need OAuth2** (third-party apps, authorization codes) → [Passport](passport.md).
- Sanctum does **not** register login/register/reset. Pair with [Fortify](fortify.md) or a starter kit / manual `web` login.
- You may use **only** tokens or **only** SPA cookies; you do not have to use both.

How it authenticates: cookie (stateful, own SPA) first, then `Authorization: Bearer` token.

## Core API / commands

| Item | Rule |
| --- | --- |
| Install | `php artisan install:api` |
| Trait | `Laravel\Sanctum\HasApiTokens` |
| Guard | `auth:sanctum` (web + api routes) |
| SPA | Same top-level domain; `stateful` domains; `$middleware->statefulApi()` |
| CSRF | `GET /sanctum/csrf-cookie` then login (`web` guard) |
| Tokens | `createToken($name, $abilities = ['*'], $expiresAt = null)` → `plainTextToken` **once** |
| Abilities | `tokenCan` / `tokenCant`; middleware `abilities` (all) / `ability` (any) |
| Expire | `config/sanctum.php` `expiration` minutes, or 3rd arg to `createToken`; `sanctum:prune-expired` |
| Tests | `Sanctum::actingAs($user, ['view-tasks'])`; `['*']` = all abilities |
| Model | `Sanctum::usePersonalAccessTokenModel(...)` |

## Usage (compressed)

### API tokens

Do **not** use tokens to auth your own first-party SPA — use SPA cookies.

```php
$token = $request->user()->createToken($request->token_name);
return ['token' => $token->plainTextToken];

$user->createToken('token-name', ['server:update']);
$user->tokens()->delete();
$request->user()->currentAccessToken()->delete();
```

Tokens hashed SHA-256 in DB. `tokenCan` is **always true** for first-party SPA cookie requests (still enforce policies).

```php
$middleware->alias([
    'abilities' => CheckAbilities::class,
    'ability' => CheckForAnyAbility::class,
]);

Route::get('/orders', fn () => /* … */)
    ->middleware(['auth:sanctum', 'abilities:check-status,place-orders']);
```

Default tokens never expire unless `expiration` or per-token TTL is set.

### SPA cookies

SPA and API must share a **top-level domain** (subdomains OK). Send `Accept: application/json` and `Referer` or `Origin`. Include the port in stateful domains (`127.0.0.1:8000`). Helpers: `Sanctum::currentApplicationUrlWithPort()`, `Sanctum::currentRequestHost()`.

```php
$middleware->statefulApi();
```

CORS: publish `config/cors.php`, `supports_credentials` true. Axios: `withCredentials` + `withXSRFToken`. Session `domain` => `.domain.com`.

1. `axios.get('/sanctum/csrf-cookie')` (sets `XSRF-TOKEN`; send decoded as `X-XSRF-TOKEN`).
2. `POST /login` using **session** `web` guard (Fortify or manual). Later 401/419 → SPA login page.

Private broadcasts: `withBroadcasting(..., ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']])` and a custom Echo `authorizer` using that Axios instance.

### Mobile

`POST /sanctum/token` with email, password, `device_name` → store `plainTextToken`, send Bearer. Revoke from account UI via `tokens` relation.

## Tips and tricks

- Protect both `web` and `api` with `auth:sanctum` so `tokenCan` always exists.
- Schedule `sanctum:prune-expired --hours=24`.
- Device name should be human-readable (“Nuno's iPhone 12”).

## Pitfalls

- Token-auth’ing a first-party SPA (XSS leaks tokens; docs forbid it).
- Login endpoint not using the `web` session guard.
- Cross-subdomain auth failing: CORS credentials, cookie domain, missing port, missing Origin/Referer.
- Displaying `plainTextToken` later — it is only returned at creation.

## Short examples

```js
axios.get('/sanctum/csrf-cookie').then(() => {
    // POST /login
});
```

```php
Sanctum::actingAs(User::factory()->create(), ['view-tasks']);
```
