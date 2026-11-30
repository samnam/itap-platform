# Laravel Passport

Source: https://laravel.com/docs/master/passport

Raw: https://raw.githubusercontent.com/laravel/docs/master/passport.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change. This page assumes you know OAuth2.

## When to use

- Your app **must be an OAuth2 server** (third-party clients, authorization codes, device flow, client credentials).
- **SPA, mobile, or first-party API tokens → [Sanctum](sanctum.md).** Sanctum is not OAuth2; it is simpler. Docs say: if you mainly issue personal access tokens, use Sanctum.
- **Social login (GitHub/Google) → [Socialite](socialite.md)** (OAuth *client*), not Passport.
- Pair with [Fortify](fortify.md) only if you also need login/register UI routes; Passport does not provide those.

## Core API / commands

| Item | Rule |
| --- | --- |
| Install | `php artisan install:api --passport` (migrations + encryption keys) |
| User | `HasApiTokens` + `OAuthenticatable` |
| Guard | `config/auth.php` `api` driver `passport` |
| Deploy | `php artisan passport:keys` (not in git); or `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` |
| Lifetimes | `Passport::tokensExpireIn` / `refreshTokensExpireIn` / `personalAccessTokensExpireIn` (default access ≈ 1 year) |
| Clients | `passport:client` (`--public` PKCE, `--password`, `--implicit`, `--client`, `--personal`) |
| Routes | `/oauth/authorize`, `/oauth/token` (already registered); `Passport::ignoreRoutes()` to replace |
| Protect | `auth:api`; client-credentials → `EnsureClientIsResourceOwner` **not** `auth:api` |
| Scopes | `Passport::tokensCan`, `defaultScopes`; token `can` / middleware |
| Purge | `php artisan passport:purge` (`--hours`, `--revoked`, `--expired`) |
| SPA cookie | `CreateFreshApiToken` **last** on `web` group → `laravel_token` cookie |

`expires_at` DB columns are **display-only**. Invalidation = revoke. Review [upgrade guide](https://github.com/laravel/passport/blob/master/UPGRADE.md) on majors.

## Usage (compressed)

```php
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
}
```

```php
'guards' => [
    'api' => ['driver' => 'passport', 'provider' => 'users'],
],
```

```php
Passport::loadKeysFrom(__DIR__.'/../secrets/oauth');
Passport::tokensExpireIn(CarbonInterval::days(15));
```

Authorization view: `Passport::authorizationView(...)`. Approve POST `passport.authorizations.approve`, deny DELETE `passport.authorizations.deny` (`state`, `client_id`, `auth_token`).

### Grants (pick one)

**Authorization code** — default third-party. Create client: `passport:client` or `ClientRepository::createAuthorizationCodeGrantClient(...)`. Redirect to `/oauth/authorize` with `client_id`, `redirect_uri`, `response_type=code`, `scope`, `state`, optional `prompt` (`none` / `consent` / `login`). Callback: verify `state`, POST `/oauth/token` `grant_type=authorization_code`. Refresh: `grant_type=refresh_token`. `skipsAuthorization()` on a custom Client for first-party skip (unless `prompt` set).

**PKCE** — SPA/mobile when the secret cannot be stored. `passport:client --public`. Code verifier/challenge instead of secret.

**Device** — TVs/CLI. Device-code grant client + poll `/oauth/token` until not `authorization_pending` / `slow_down`.

**Password / implicit** — **no longer recommended**. Password needs `Passport::enablePasswordGrant()` + `--password`. Implicit: `enableImplicitGrant()` + `--implicit`, `response_type=token`.

**Client credentials** — machine-to-machine. `--client`. POST `grant_type=client_credentials`. Protect with `EnsureClientIsResourceOwner`.

**Personal access** — `$user->createToken('My Token', ['user:read'])->accessToken`. Prefer Sanctum if this is all you need. `passport:client --personal` (skipped if `passport:install` already ran).

Revoke: `$token->revoke()` and `$token->refreshToken?->revoke()`. Schedule `passport:purge`.

### Scopes, SPA, tests

```php
Passport::tokensCan([
    'user:read' => 'Retrieve the user info',
    'orders:create' => 'Place orders',
]);
Passport::defaultScopes(['user:read']);
```

Consumers send `Authorization: Bearer …`. Check `$request->user()->tokenCan('orders:create')`. `*` scope only on password / client_credentials.

```php
use Laravel\Passport\Http\Middleware\CheckToken;
use Laravel\Passport\Http\Middleware\CheckTokenForAnyScope;

Route::get('/orders', fn () => /* all listed */)
    ->middleware(['auth:api', CheckToken::using('orders:read', 'orders:create')]);

Route::get('/orders', fn () => /* any listed */)
    ->middleware(['auth:api', CheckTokenForAnyScope::using('orders:read', 'orders:create')]);
```

`Passport::scopeIds()`, `scopes()`, `scopesFor([...])`, `hasScope('orders:create')`.

SPA consuming *your* API: append `CreateFreshApiToken` last on `web`. Cookie JWT lifetime = `session.lifetime`. Still send CSRF (`X-XSRF-TOKEN`). `Passport::cookie('custom_name')`.

Events: `AccessTokenCreated`, `AccessTokenRevoked`, `RefreshTokenCreated`. Tests: `Passport::actingAs($user, ['orders:create'])`; `Passport::actingAsClient($client, ['servers:read'])` for client-credentials routes.

## Tips and tricks

- Multiple guards (`api-customers`) when providers differ.
- `prompt=consent` always shows the approve screen.
- Copy Passport’s `routes/web.php` after `ignoreRoutes()`.
- Confidential clients send `client_secret`; public PKCE clients do not.

## Pitfalls

- Choosing Passport for a first-party SPA — Sanctum is the documented default.
- Password/implicit grants enabled “because they are in the docs” — they are discouraged.
- Treating `expires_at` as the source of truth (it is not).
- `auth:api` on client-credentials routes.
- `CreateFreshApiToken` not last → cookie not set.
- Keys missing on deploy (`passport:keys` or env PEMs).
- `redirect_uri` must match the client record.

## Short examples

```php
$response = Http::asForm()->post('https://passport-app.test/oauth/token', [
    'grant_type' => 'authorization_code',
    'client_id' => 'your-client-id',
    'client_secret' => 'your-client-secret',
    'redirect_uri' => 'https://third-party-app.com/callback',
    'code' => $request->code,
]);
```

```php
Route::get('/user', fn () => /* … */)->middleware('auth:api');
```
