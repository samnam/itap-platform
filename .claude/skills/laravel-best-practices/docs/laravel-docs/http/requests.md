# HTTP Requests

**Source:** [laravel.com/docs/master/requests](https://laravel.com/docs/master/requests) · [github.com/laravel/docs/master/requests.md](https://raw.githubusercontent.com/laravel/docs/master/requests.md) · Context7 `/websites/laravel_master`

## When to use

Read path, method, headers, input, cookies, and uploads from `Illuminate\Http\Request`. **Not** Form Request validation (that is the Validation docs). Type-hint `Request` on a route or controller; container injects it. Route params go **after** `Request`.

## Core API

### Request inspection (not form validation)

| Method | Returns |
| --- | --- |
| `path()` | Path (`foo/bar`) |
| `is('admin/*')` | Path match (`*` wildcard) |
| `routeIs('admin.*')` | Named route |
| `url()` / `fullUrl()` | URL without / with query |
| `fullUrlWithQuery([...])` / `fullUrlWithoutQuery([...])` | Mutate query |
| `host()` / `httpHost()` / `schemeAndHttpHost()` | Host |
| `method()` / `isMethod('post')` | Verb |
| `header($name, $default)` / `hasHeader` / `bearerToken()` | Headers |
| `ip()` / `ips()` | Client IP (`ips()` original last). Treat as untrusted. |
| `getAcceptableContentTypes()` / `accepts` / `prefers` / `expectsJson()` | `Accept` |
| `cookie('name')` | Laravel cookies (encrypted + signed) |

PSR-7: `composer require symfony/psr-http-message-bridge nyholm/psr7`, type-hint `ServerRequestInterface`. Returning a PSR-7 response converts back to Laravel.

### Input helpers

`input` reads payload **and** query, any verb. `query` is query string only. JSON works when `Content-Type: application/json`. Dot notation: `products.0.name`, `products.*.name`. Dynamic `$request->name` checks payload then route params.

| Method | Role |
| --- | --- |
| `all()` / `collect([$key])` | Array / collection |
| `input($key, $default)` / `query($key, $default)` | Value |
| `string($key)` | `Stringable` |
| `integer($key)` | Int (or default) |
| `boolean($key)` | true for 1, "1", true, "true", "on", "yes" |
| `array($key)` | Always array (missing → `[]`) |
| `date($key, $format?, $tz?)` | Carbon; invalid format → `InvalidArgumentException` — validate first |
| `enum($key, Enum::class, $default?)` / `enums(...)` | Backed enums / array |
| `only` / `except` | Subset (`only` omits missing keys) |
| `has` / `hasAny` / `filled` / `isNotFilled` / `anyFilled` / `missing` | Presence |
| `whenHas` / `whenFilled` / `whenMissing` | Closures |
| `merge` / `mergeIfMissing` | Inject input |
| `flash` / `flashOnly` / `flashExcept` / `old($key)` | Old input |
| `redirect(...)->withInput()` | Flash then redirect |

Global `old('username')` in Blade. Global middleware `TrimStrings` + `ConvertEmptyStringsToNull`. Disable all: `$middleware->remove([ConvertEmptyStringsToNull::class, TrimStrings::class])`. Per-path:

```php
$middleware->trimStrings(except: [fn (Request $r) => $r->is('admin/*')]);
$middleware->convertEmptyStringsToNull(except: [fn (Request $r) => $r->is('admin/*')]);
```

## Usage

**Uploads.** `file('photo')` or `$request->photo` → `Illuminate\Http\UploadedFile` (extends `SplFileInfo`). `hasFile('photo')`, then `isValid()` (upload actually succeeded). `path()`, `extension()` (guessed from contents — may differ from the client name). `store('images')` / `store('images', 's3')` generates a unique filename; returned path is relative to the disk root. `storeAs('images', 'filename.jpg', 's3')` when you pick the name. See Filesystem docs for disks.

**Trusted proxies** (`bootstrap/app.php`): `$middleware->trustProxies(at: ['192.168.1.1', '10.0.0.0/8'])` or `at: '*'`. Headers: `Request::HEADER_X_FORWARDED_*` or `HEADER_X_FORWARDED_AWS_ELB` / `HEADER_FORWARDED`. Needed behind TLS-terminating load balancers so `url()` generates HTTPS.

**Trusted hosts:** `$middleware->trustHosts(at: ['^laravel\.test$'], subdomains: false)`. `at` may be a closure (`config('app.trusted_hosts')`). Non-matching `Host` rejected. Subdomains of `APP_URL` trusted unless `subdomains: false`.

## Tips and tricks

- `boolean` is for checkboxes; do not use it as a general parser.
- `flashExcept('password')` before redirect after validation errors (Form Requests often do this for you).
- Prefer `input` over dynamic properties when the key might collide with a Request method.

## Pitfalls

- `date()` throws on bad format — validate first.
- `only()` does not include keys that were not sent.
- IPs are user-controlled unless proxies are trusted correctly; `trustProxies(at: '*')` only when the balancer set is unknown.
- Empty strings become `null` unless you except those routes.

## Short examples

```php
public function store(Request $request): RedirectResponse
{
    $name = $request->input('name', 'Sally');
    $perPage = $request->integer('per_page');
    if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
        $path = $request->photo->store('images', 's3');
    }
    return redirect('/users');
}

$request->is('admin/*');
$request->routeIs('admin.*');
$request->expectsJson();
$request->bearerToken();
$request->mergeIfMissing(['votes' => 0]);
return redirect('/form')->withInput($request->except('password'));
```
