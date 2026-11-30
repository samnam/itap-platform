# Architecture Concepts

**Source:** [Laravel master — Architecture Concepts](https://laravel.com/docs/master)

Master is the upcoming-release branch; APIs can still change.

These notes compress the four official Architecture Concepts pages. Read only the file for the surface you are changing.

| File | Official page | Use when |
| --- | --- | --- |
| [lifecycle.md](lifecycle.md) | [Request Lifecycle](https://laravel.com/docs/master/lifecycle) | Tracing a request from `public/index.php` through `bootstrap/app.php`, kernels, providers, routing, and the response |
| [container.md](container.md) | [Service Container](https://laravel.com/docs/master/container) | Binding, resolving, contextual binding, `make()`, scoped/singleton lifetimes |
| [providers.md](providers.md) | [Service Providers](https://laravel.com/docs/master/providers) | `register` vs `boot`, `bootstrap/providers.php`, deferred providers |
| [facades.md](facades.md) | [Facades](https://laravel.com/docs/master/facades) | Facade proxies, real-time facades, helpers vs DI, when not to use facades |

## Boot path (cross-page)

1. Web server sends the request to `public/index.php`.
2. Composer autoloader loads; `bootstrap/app.php` creates the application / container (`Application::configure(...)->create()`).
3. `handleRequest` or `handleCommand` sends work to the HTTP or console kernel.
4. Kernel bootstrappers run (errors, logging, environment).
5. Providers in `bootstrap/providers.php` (plus framework providers): every `register()`, then every `boot()`.
6. Router + middleware run; controller/route returns a response.
7. Response walks back out middleware; `send()` writes it to the client.

Configure routing, middleware, and exceptions on the application builder in `bootstrap/app.php` (`withRouting`, `withMiddleware`, `withExceptions`). Register **your** providers in `bootstrap/providers.php`. Bind services in a provider `register()` method. Resolve them with type-hints, `make()`, or a facade.

## Related official pages (not in this folder)

- [Directory structure](https://laravel.com/docs/master/structure) — `bootstrap/` holds `app.php` and generated cache files
- [Routing](https://laravel.com/docs/master/routing) — `withRouting` in `bootstrap/app.php`
- [Middleware](https://laravel.com/docs/master/middleware) — `withMiddleware` in `bootstrap/app.php`
- [Error handling](https://laravel.com/docs/master/errors) — `withExceptions` in `bootstrap/app.php`
- [Contracts](https://laravel.com/docs/master/contracts) — interfaces behind many container bindings / facades
