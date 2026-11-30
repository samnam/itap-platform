# CSRF Protection

**Source:** [laravel.com/docs/master/csrf](https://laravel.com/docs/master/csrf) · [github.com/laravel/docs/master/csrf.md](https://raw.githubusercontent.com/laravel/docs/master/csrf.md) · Context7 `/websites/laravel_master`

## When to use

Protect `POST` / `PUT` / `PATCH` / `DELETE` from cross-site request forgery. Always include a token on `web` HTML forms. Exclude only machine callers that cannot send a token (webhooks). SPAs: Sanctum.

## Core API

Middleware: `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` (in the default `web` group).

Two layers:

1. **Origin** — browser `Sec-Fetch-Site` same-origin → allow immediately (no token).
2. **Token** — if origin check fails (old browser, non-HTTPS), validate session CSRF token.

Token lives in the session and changes when the session is regenerated.

| Helper | Role |
| --- | --- |
| `csrf_token()` / `$request->session()->token()` | Current token |
| `@csrf` | Hidden `_token` field |
| Header `X-CSRF-TOKEN` | AJAX (meta tag) |
| Cookie `XSRF-TOKEN` → header `X-XSRF-TOKEN` | Axios / Angular (encrypted cookie on every response) |

`bootstrap/app.php`:

```php
$middleware->preventRequestForgery(
    except: ['stripe/*', 'http://example.com/foo/*'],
    originOnly: true,   // no token fallback; fail origin → 403 (not 419)
    allowSameSite: true, // also allow same-site (subdomains)
);
```

## Usage

Every `web` HTML form that is not GET:

```blade
<form method="POST" action="/profile">
    @csrf
    {{-- <input type="hidden" name="_token" value="{{ csrf_token() }}" /> --}}
</form>
```

AJAX (legacy JS):

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
```

```js
$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});
```

Axios in `resources/js/bootstrap.js` sends `X-XSRF-TOKEN` from the cookie automatically.

**Except URIs.** Prefer putting webhooks **outside** `web` (e.g. `api` / custom group). Or `preventRequestForgery(except: ['stripe/*', 'paddle/*'])`. Tests: CSRF middleware is disabled automatically.

**Origin-only.** `originOnly: true` skips token fallback. Failures are **403**, not the usual **419**. `Sec-Fetch-Site` is sent by browsers only over **HTTPS**; without HTTPS, origin verification is unavailable and token fallback is used (unless origin-only, which then fails).

**Same-site subdomains.** `allowSameSite: true` so `dashboard.example.com` can accept requests from `example.com`.

SPA API backend: see Sanctum, not this page.

## Tips and tricks

- `@csrf` is enough for Blade forms; pair with `@method('PUT')` for spoofed verbs.
- Stream POST from `@laravel/stream-react` / `stream-vue` also needs a CSRF token (meta tag).
- On logout, starter kits / Fortify regenerate the session; if you log out by hand, `invalidate()` + `regenerateToken()`.

## Pitfalls

- Missing token on `web` mutating forms → **419** (Page Expired), unless origin-only → **403**.
- Excepting URIs disables CSRF for those paths — only for callers that cannot send a token.
- Origin check does not run on HTTP; do not assume `originOnly` works without TLS.
- Malicious sites cannot read the session token; never put the token in a GET query string.

## Short examples

```php
Route::get('/token', function (Request $request) {
    $token = $request->session()->token();
    $token = csrf_token();
});

->withMiddleware(function (Middleware $middleware): void {
    $middleware->preventRequestForgery(except: [
        'stripe/*',
        'http://example.com/foo/bar',
        'http://example.com/foo/*',
    ]);
})
```
