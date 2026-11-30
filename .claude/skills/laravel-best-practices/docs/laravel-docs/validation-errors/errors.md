# Error Handling

Source: https://laravel.com/docs/master/errors — raw: https://raw.githubusercontent.com/laravel/docs/master/errors.md

## When to use

Configure how exceptions are **reported** (logs, Sentry, Flare) and **rendered** (HTML or JSON). Use `bootstrap/app.php` `withExceptions()`, `report` / `render` on the exception class, `dontReport` / `ShouldntReport`, and `abort()` for HTTP status responses.

## Core API

`$exceptions` in `->withExceptions(function (Exceptions $exceptions): void { ... })` is `Illuminate\Foundation\Configuration\Exceptions`.

| API | Role |
| --- | --- |
| `$exceptions->report(fn (Type $e) => ...)` | Extra reporting; type from the closure hint. Still logs unless `->stop()` or `return false` |
| `$exceptions->render(fn (Type $e, Request $r) => Response)` | Custom HTTP response; no return → default render |
| `$exceptions->dontReport([Type::class])` | Never report; **render still runs** |
| `$exceptions->dontReportWhen(fn (Throwable $e) => bool)` | Conditional ignore |
| `Illuminate\Contracts\Debug\ShouldntReport` | Mark the exception class as never reported |
| `$exceptions->stopIgnoring(HttpException::class)` | Re-enable types Laravel already ignores (404, CSRF 419, origin 403) |
| `$exceptions->level(PDOException::class, LogLevel::CRITICAL)` | Log level for a type |
| `$exceptions->context(fn () => [...])` | Extra fields on every exception log (authenticated user id is added automatically) |
| `$exceptions->dontReportDuplicates()` | `report($e)` logs a given **instance** only once |
| `$exceptions->shouldRenderJsonWhen(fn (Request, Throwable) => bool)` | Override HTML vs JSON (default: `Accept` / `expectsJson()`) |
| `$exceptions->respond(fn (Response $r) => Response)` | Tweak the final response (e.g. 419 flash) |
| `$exceptions->throttle(fn (Throwable $e) => Lottery\|Limit)` | Sample (`Lottery::odds(1, 1000)`) or rate-limit (`Limit::perMinute(300)`) reports |
| `report($e)` helper | Report without rendering an error page |
| Exception `report()` / `render(Request)` / `context()` | Class-level hooks; the container injects `report()` dependencies |
| `abort($code, $message, $headers)` | Throw an HTTP exception (404, 403, …) |

Config: `config/app.php` `debug` follows `APP_DEBUG`. Local `true`; production **must** be `false`.

## Usage

**Report** = log or send to an error tracker. **Render** = turn the exception into an HTTP response. Closures in `bootstrap/app.php` match by type-hint.

On the exception class (called automatically if present):

```php
class InvalidOrderException extends Exception
{
    public function report(): void { /* tracker or extra log */ }
    public function render(Request $request): Response { return response(/* ... */); }
    public function context(): array { return ['order_id' => $this->orderId]; }
}
```

Return `false` from `render()` to keep the parent/default response when extending a renderable exception. Return `false` from `report()` to fall through to default reporting.

`dontReport([InvalidOrderException::class])` or `implements ShouldntReport` skips reporting only. `dontReportWhen` for reason-specific ignores. Laravel already ignores 404, CSRF **419**, and some origin-mismatch **403**s; `stopIgnoring(HttpException::class)` if those must hit logs.

HTTP: `abort(404)` or `abort(403, 'Unauthorized.', $headers)`. Custom pages: `resources/views/errors/{code}.blade.php`. The view receives `$exception` (`HttpException`). Publish defaults: `php artisan vendor:publish --tag=laravel-errors`. Fallbacks `errors/4xx.blade.php` and `5xx.blade.php` do **not** replace Laravel’s dedicated 404, 500, and 503 pages.

Throttle floods: return `Lottery` (sample) or `Limit` (cap). Default limit key is the exception class; `Limit::perMinute(300)->by($e->getMessage())` if you need a finer key. Mix with `match` and `Limit::none()`.

JSON vs HTML follows the `Accept` header. `shouldRenderJsonWhen` if a path (e.g. `admin/*`) should always JSON. `respond()` rewrites the already-built response (common: 419 → `back()->with(['message' => '...'])`).

## Tips and tricks

- Custom `report()` callbacks **still log** unless you `->stop()` or `return false`.
- `dontReport` / `ShouldntReport` do not skip `render()`.
- `report($e)` inside `catch` lets the request continue after logging.
- `dontReportDuplicates()` dedupes by **instance**, not by class or message.
- Exception `context()` merges into that exception’s log entry; `$exceptions->context()` is global.
- `level()` matters when a channel’s `level` would otherwise drop the exception.
- Type-hint services on exception `report()`; they are resolved from the container.

## Pitfalls

- `APP_DEBUG=true` in production dumps config and secrets to users.
- Returning nothing from a `render()` closure uses the default; returning a response replaces it.
- Fallback `4xx` / `5xx` views never apply to 404, 500, or 503 — define those files yourself.
- Throttle `Limit` keys by class by default; a chatty, message-varying exception can still flood unless you `->by(...)`.
- Duplicate suppression only works after `dontReportDuplicates()` and only for the same object passed to `report()`.

## Short examples

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->dontReport([InvalidOrderException::class]);
    $exceptions->report(function (InvalidOrderException $e) { /* tracker */ })->stop();
    $exceptions->render(function (NotFoundHttpException $e, Request $request) {
        if ($request->is('api/*')) {
            return response()->json(['message' => 'Record not found.'], 404);
        }
    });
    $exceptions->context(fn () => ['foo' => 'bar']);
    $exceptions->respond(function (Response $response) {
        if ($response->getStatusCode() === 419) {
            return back()->with(['message' => 'The page expired, please try again.']);
        }
        return $response;
    });
    $exceptions->throttle(fn (Throwable $e) => match (true) {
        $e instanceof BroadcastException => Limit::perMinute(300),
        $e instanceof ApiMonitoringException => Lottery::odds(1, 1000),
        default => Limit::none(),
    });
});

class PodcastProcessingException extends Exception implements ShouldntReport {}

abort(404);
```
