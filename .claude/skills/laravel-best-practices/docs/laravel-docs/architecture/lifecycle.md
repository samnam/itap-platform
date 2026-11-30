# Request Lifecycle

**Source:** https://laravel.com/docs/master/lifecycle  
Raw: https://raw.githubusercontent.com/laravel/docs/master/lifecycle.md  
Also: [structure](https://laravel.com/docs/master/structure), [routing](https://laravel.com/docs/master/routing) (`bootstrap/app.php`), [middleware](https://laravel.com/docs/master/middleware), [errors](https://laravel.com/docs/master/errors)

## When to use

Read this when a request, Artisan command, or middleware order does not match what you expect. Use it to place bootstrap code in the right file: `bootstrap/app.php` for routing / middleware / exceptions, `bootstrap/providers.php` for providers, a provider `boot()` for listeners and composers.

## Core API

| Piece | Role |
| --- | --- |
| `public/index.php` | HTTP entry. Web server (Apache / Nginx) sends every request here. Loads Composer autoloader. |
| `bootstrap/app.php` | Builds the application / [service container](https://laravel.com/docs/master/container). `Application::configure(basePath:)` then `withRouting`, `withMiddleware`, `withExceptions`, `create()`. |
| `handleRequest` / `handleCommand` | Application methods that send work to the HTTP kernel or console kernel. |
| `Illuminate\Foundation\Http\Kernel` | HTTP kernel. Bootstrappers, then middleware, then `handle(Request): Response`. |
| Bootstrappers | Error handling, logging, [environment detection](https://laravel.com/docs/master/configuration#environment-configuration). Internal Laravel config. |
| [Service providers](https://laravel.com/docs/master/providers) | Bootstrap database, queue, validation, routing, and your app. Listed for user/third-party code in `bootstrap/providers.php`. |
| Router | After providers: match a route or controller; run route middleware. |
| `Response::send()` | Called by `handleRequest` after the kernel returns. Writes the response to the browser. |

## Usage

1. `public/index.php` loads Composer, then gets the app from `bootstrap/app.php`. Laravel’s first action is creating the application / container.
2. Incoming work goes to the HTTP kernel (`handleRequest`) or console kernel (`handleCommand`). Both kernels are the central path for all requests.
3. HTTP kernel bootstrappers run **before** the request is handled.
4. The kernel runs the middleware stack: HTTP session, maintenance mode, CSRF, and more. Treat `handle` as a black box: `Request` in, `Response` out.
5. Providers are instantiated. **Every** `register()` runs first. **Then** every `boot()` runs, so `boot()` can use any container binding.
6. The request goes to the router. Global middleware (example: `PreventRequestsDuringMaintenance`) runs for all routes; other middleware is per route or group. If the user is unauthenticated, auth middleware can redirect; otherwise the request continues.
7. The route or controller return value travels back out through route middleware. The kernel returns the response to `handleRequest`, which calls `send()`.

`bootstrap/app.php` is the application builder. Default routing load (from the routing docs):

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )->create();
```

`withRouting` can take `then` (extra route files) or `using` (you register **all** HTTP routes; the framework registers none). `withMiddleware` appends/prepends global middleware, groups, aliases, and priority. `withExceptions` configures reporting and rendering.

## Tips and tricks

- Service providers are the key to bootstrap: create the app, register providers, hand the request to the bootstrapped app.
- User-defined providers live in `app/Providers`. Default `AppServiceProvider` is nearly empty — put app bindings and bootstrapping there. Split into several providers when the app grows.
- Framework internals use dozens of providers. Your list of user-defined / third-party providers is `bootstrap/providers.php`.
- `bootstrap/` also holds a `cache/` directory for generated route and services cache files ([structure](https://laravel.com/docs/master/structure)).
- Middleware can run **before** `$next($request)` or **after** capturing the response. Terminable middleware `terminate()` runs after the response is sent (FastCGI).
- Pre-render a maintenance view with `php artisan down --render=` so the 503 page is returned before full bootstrap ([configuration](https://laravel.com/docs/master/configuration)).

## Pitfalls

- Do not put event listeners, routes, or other work in `register()`. Only container bindings. `boot()` is after all providers have registered.
- `using:` on `withRouting` disables framework HTTP route registration. You must register web/api yourself.
- `withoutMiddleware()` only removes **route** middleware, not global middleware.
- Kernel bootstrappers are not an application customization layer. Routing, middleware, and exceptions belong on the `bootstrap/app.php` builder.

## Short examples

```php
// bootstrap/app.php — builder used after index.php loads the app
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\EnsureTokenIsValid::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates();
    })->create();
```

```php
// bootstrap/providers.php — user and third-party providers
return [
    App\Providers\AppServiceProvider::class,
];
```
