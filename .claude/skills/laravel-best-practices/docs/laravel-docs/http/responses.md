# HTTP Responses

**Source:** [laravel.com/docs/master/responses](https://laravel.com/docs/master/responses) · [github.com/laravel/docs/master/responses.md](https://raw.githubusercontent.com/laravel/docs/master/responses.md) · Context7 `/websites/laravel_master`

## When to use

Return strings, arrays, views, JSON, files, redirects, or streams from a route/controller. Laravel wraps strings as HTTP responses and arrays / Eloquent models / collections as JSON (respecting `$hidden`).

## Core API

| Helper | Role |
| --- | --- |
| `return 'Hello'` / `return [1,2,3]` / `return $user` | Auto response / JSON |
| `response($content, $status)->header()->withHeaders()->withoutHeader()` | Full `Illuminate\Http\Response` |
| `response()->view($name, $data, $status)` | View + status/headers |
| `response()->json($data)` / `->withCallback($cb)` | JSON / JSONP (`Content-Type` set) |
| `response()->download($path, $name?, $headers?)` | Force download (ASCII filename) |
| `response()->file($path, $headers?)` | Inline display |
| `response()->stream($cb, $status, $headers)` | Stream (Generator auto-flushes) |
| `response()->streamJson([...])` | Incremental JSON |
| `response()->eventStream($cb, endStreamWith:)` | SSE `text/event-stream` |
| `response()->streamDownload($cb, $filename, $headers?)` | Download without writing disk |
| `Response::macro('caps', fn ...)` | Reusable factory method |

Cookies: `->cookie($name, $value, $minutes, $path?, $domain?, $secure?, $httpOnly?)` / `Cookie::queue(...)` / `cookie()` helper (not sent until attached). Expire: `->withoutCookie('name')` / `Cookie::expire`. Encrypted by `EncryptCookies`; except: `$middleware->encryptCookies(except: ['cookie_name'])` — docs warn not to disable encryption in general.

Cache-Control group: `cache.headers:public;max_age=30;s_maxage=300;stale_while_revalidate=600;etag` (`etag` → MD5 of body).

## Usage

**Redirects** (`Illuminate\Http\RedirectResponse`):

| Call | Role |
| --- | --- |
| `redirect('/home/dashboard')` | Path |
| `back()->withInput()` | Previous URL (`web` session) |
| `redirect()->route('login')` / `to_route(...)` | Named route |
| `redirect()->route('profile', ['id' => 1])` | Params; pass Eloquent, uses route key |
| `redirect()->action([UserController::class, 'index'])` | Controller action |
| `redirect()->away('https://www.google.com')` | External, no encoding/validation |
| `redirect('/dashboard')->with('status', 'Profile updated!')` | Flash session |

Customize route key: `{id:slug}` or `getRouteKey()` on the model. Flash then show:

```blade
@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
```

**Streams.** `stream` closure can `echo` + `ob_flush`/`flush` (pass `['X-Accel-Buffering' => 'no']`), or `yield` from a `Generator` (Laravel flushes and disables Nginx buffering). `streamJson(['users' => User::cursor()])` for large JSON. `eventStream` yields chunks or `new StreamedEvent(event: 'update', data: ...)`. Frontend: npm `@laravel/stream-react` or `@laravel/stream-vue` — `useStream` / `useJsonStream` (JSON **POST**, CSRF required) and `useEventStream` (EventSource). `useStream` `send()` cancels the active connection then POSTs JSON. Shared stream: same `id` (`X-STREAM-ID`). Default end signal `</stream>`; override `endStreamWith`. Manual SSE: `new EventSource('/chat')`, close on `</stream>`.

## Tips and tricks

- Most response methods chain (`header` then `cookie`).
- `Cookie::queue` when you do not have the response yet.
- Eloquent returned from a route is JSON with hidden attributes applied.
- For named-route redirects prefer `to_route()` / `redirect()->route()` over hardcoded paths.

## Pitfalls

- `back()` needs the `web` session group.
- `away()` skips URL validation — only for trusted external URLs.
- `download` filenames must be ASCII (Symfony HttpFoundation).
- Do not disable cookie encryption except for cookies that must be readable by JS; it exposes tampering.
- `useStream` POST needs CSRF (meta tag).
- Leaving Nginx buffering on without `X-Accel-Buffering: no` hides stream chunks (Generator helper sets this).

## Short examples

```php
return response('Hello World', 200)->header('Content-Type', 'text/plain');
return redirect()->route('profile', [$user]);
return back()->withInput();
return redirect('/dashboard')->with('status', 'Profile updated!');
return response()->json(['name' => 'Abigail']);
return response()->download($pathToFile, $name, $headers);

return response()->stream(function (): Generator {
    foreach ($stream as $response) {
        yield $response->choices[0];
    }
});

return response()->streamJson(['users' => User::cursor()]);
return response()->eventStream(function () {
    foreach ($stream as $response) {
        yield new StreamedEvent(event: 'update', data: $response->choices[0]);
    }
});
return response()->streamDownload(function () {
    echo $contents;
}, 'laravel-readme.md');
```
