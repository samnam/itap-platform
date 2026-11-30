# HTTP — Laravel master (The Basics)

Compressed skill references for Laravel’s HTTP layer. Master is the upcoming-release branch; APIs can still change.

**Sources:** [laravel.com/docs/master](https://laravel.com/docs/master), [github.com/laravel/docs/master](https://github.com/laravel/docs/blob/master), Context7 `/websites/laravel_master`.

Read only the file for the surface you are changing.

| Page | Official doc | Use when |
| --- | --- | --- |
| [routing.md](routing.md) | [Routing](https://laravel.com/docs/master/routing) | Verbs, groups, implicit binding, rate limits, cache |
| [middleware.md](middleware.md) | [Middleware](https://laravel.com/docs/master/middleware) | Aliases/groups in `bootstrap/app.php`, params, terminate |
| [csrf.md](csrf.md) | [CSRF Protection](https://laravel.com/docs/master/csrf) | `@csrf`, except URIs, origin-only, SPA tokens |
| [controllers.md](controllers.md) | [Controllers](https://laravel.com/docs/master/controllers) | Invokable, resource/API/singleton, controller middleware |
| [requests.md](requests.md) | [HTTP Requests](https://laravel.com/docs/master/requests) | Input helpers (not Form Requests), uploads, proxies |
| [responses.md](responses.md) | [HTTP Responses](https://laravel.com/docs/master/responses) | Redirects, JSON, downloads, streamed / SSE |
| [urls.md](urls.md) | [URL Generation](https://laravel.com/docs/master/urls) | `url` / `route` / signed URLs, `Uri`, defaults |
| [session.md](session.md) | [HTTP Session](https://laravel.com/docs/master/session) | Drivers, flash, regenerate, blocking, session cache |

## Bootstrap vs route files

| Concern | Where |
| --- | --- |
| Load `web` / `api` / extra route files | `bootstrap/app.php` `withRouting(...)` |
| Global / group / alias middleware | `bootstrap/app.php` `withMiddleware(...)` |
| CSRF except / origin-only | `$middleware->preventRequestForgery(...)` |
| Route definitions | `routes/web.php`, `routes/api.php` (after `install:api`) |

## Default middleware groups (master)

| Group | Applied to | Includes |
| --- | --- | --- |
| `web` | `routes/web.php` | cookies, session, errors, `PreventRequestForgery`, `SubstituteBindings` |
| `api` | `routes/api.php` (`/api` prefix) | `SubstituteBindings` (stateless) |

## Cross-page notes

- HTML `POST`/`PUT`/`PATCH`/`DELETE` in `web` need `@csrf`. Spoof verbs with `@method`.
- Implicit binding: type-hint + matching `{param}` name, or 404.
- Form Request validation lives in [validation](https://laravel.com/docs/master/validation), not `requests.md`.
- Signed URLs: generate in `urls.md`, validate with `signed` middleware or `$request->hasValidSignature()`.
- Master CSRF class is `PreventRequestForgery` (not `VerifyCsrfToken`). Aliases/except live in `bootstrap/app.php`, not `Kernel.php`.
- Default session driver is `database`.
- `now()->plus(minutes: 30)` is the master Carbon style used in signed URLs and session cache TTL.
