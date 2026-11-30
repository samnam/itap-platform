# Middleware

**Source:** [laravel.com/docs/master/middleware](https://laravel.com/docs/master/middleware) · [github.com/laravel/docs/master/middleware.md](https://raw.githubusercontent.com/laravel/docs/master/middleware.md) · Context7 `/websites/laravel_master`

## When to use

Inspect or filter HTTP requests before (or after) the route. Register globally, on routes/groups, or as aliases in `bootstrap/app.php`. Use terminable middleware for work after the response is sent (FastCGI).

## Core API

Create: `php artisan make:middleware EnsureTokenIsValid` → `app/Http/Middleware`.

```php
public function handle(Request $request, Closure $next): Response
{
    // before
    $response = $next($request); // pass onward
    // after
    return $response;
}
```

Resolved from the container — type-hint constructor deps.

| `bootstrap/app.php` (`withMiddleware`) | Role |
| --- | --- |
| `$middleware->append` / `prepend` | Global stack |
| `$middleware->use([...])` | Replace entire default global stack |
| `$middleware->alias(['subscribed' => EnsureUserIsSubscribed::class])` | Short names for routes |
| `$middleware->appendToGroup` / `prependToGroup` | Custom groups |
| `$middleware->web(append:/prepend:/replace:/remove:)` | Default `web` group |
| `$middleware->api(append:/prepend:/replace:/remove:)` | Default `api` group |
| `$middleware->group('web', [...])` | Redefine a group |
| `$middleware->priority([...])` | Force execution order |

**Route assignment:** `->middleware(EnsureTokenIsValid::class)` or `->middleware([First::class, Second::class])`. Exclude: `->withoutMiddleware([...])` (route middleware only, **not** global). Parameters: `EnsureUserHasRole::class.':editor,publisher'` (after `$next`).

**Terminable:** `terminate(Request $request, Response $response): void` after the response is sent — needs FastCGI. Laravel resolves a **fresh** instance unless you `$this->app->singleton(TerminatingMiddleware::class)` in `AppServiceProvider::register`.

## Usage

**Default `web` group** (auto on `routes/web.php`): `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession`, `PreventRequestForgery`, `SubstituteBindings`.

**Default `api` group** (auto on `routes/api.php`): `SubstituteBindings`.

**Default aliases:**

| Alias | Class |
| --- | --- |
| `auth` | `Authenticate` |
| `auth.basic` | `AuthenticateWithBasicAuth` |
| `auth.session` | `AuthenticateSession` |
| `cache.headers` | `SetCacheHeaders` |
| `can` | `Authorize` |
| `guest` | `RedirectIfAuthenticated` |
| `password.confirm` | `RequirePassword` |
| `precognitive` | `HandlePrecognitiveRequests` |
| `signed` | `ValidateSignature` |
| `subscribed` | Spark `VerifyBillableIsSubscribed` |
| `throttle` | `ThrottleRequests` (or Redis variant) |
| `verified` | `EnsureEmailIsVerified` |

Default global stack (when using `use([...])`): `InvokeDeferredCallbacks`, `TrustHosts` (commented), `TrustProxies`, `HandleCors`, `PreventRequestsDuringMaintenance`, `ValidatePostSize`, `TrimStrings`, `ConvertEmptyStringsToNull`.

## Tips and tricks

- `$middleware->web(append: [...])` / `api(prepend: [...])` instead of `appendToGroup('web', ...)`.
- Replace one entry: `$middleware->web(replace: [StartSession::class => StartCustomSession::class])`.
- Remove: `$middleware->web(remove: [StartSession::class])`.
- Before vs after: call `$next` first for post-response work; use `terminate` only after the browser has the response.

## Pitfalls

- `withoutMiddleware` cannot strip global middleware.
- Group middleware runs in array order; use `priority` when assignment order is not enough.
- `terminate` gets a **new** instance unless the class is a container singleton.
- Parameter syntax is `Class:arg1,arg2` — extra args come **after** `$next`.

## Short examples

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(EnsureTokenIsValid::class);

    $middleware->alias([
        'subscribed' => EnsureUserIsSubscribed::class,
    ]);

    $middleware->web(append: [EnsureUserIsSubscribed::class]);
    $middleware->api(prepend: [EnsureTokenIsValid::class]);
})

Route::get('/profile', fn () => /* ... */)->middleware('subscribed');

Route::middleware([EnsureTokenIsValid::class])->group(function () {
    Route::get('/profile', fn () => /* ... */)
        ->withoutMiddleware([EnsureTokenIsValid::class]);
});

Route::put('/post/{id}', fn (string $id) => /* ... */)
    ->middleware(EnsureUserHasRole::class.':editor');
```
