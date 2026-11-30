# URL Generation

**Source:** [laravel.com/docs/master/urls](https://laravel.com/docs/master/urls) · [github.com/laravel/docs/master/urls.md](https://raw.githubusercontent.com/laravel/docs/master/urls.md) · Context7 `/websites/laravel_master`

## When to use

Build links, redirects, and signed public URLs without hardcoding paths. `url` uses the current request scheme/host. `route` stays valid if the URI changes.

## Core API

| Helper | Role |
| --- | --- |
| `url("/posts/{$id}")` | Arbitrary path, current scheme/host |
| `url()->query($path, $params)` | Query string (existing keys overwritten; arrays encoded) |
| `url()->current()` / `full()` | Current without / with query |
| `url()->previous()` / `previousPath()` | Previous request |
| `URL::current()` | Same via facade |
| `route('post.show', ['post' => 1])` | Named route; extra keys → query |
| `action([HomeController::class, 'index'], $params)` | Controller action URL |
| `URL::signedRoute('unsubscribe', ['user' => 1], absolute: false)` | Signed (optional relative) |
| `URL::temporarySignedRoute('unsubscribe', now()->plus(minutes: 30), [...])` | Expiring signed |
| `$request->hasValidSignature()` | Validate (else you `abort(401)`) |
| `hasValidSignatureWhileIgnoring(['page', 'order'])` | Ignore listed query keys |
| `->middleware('signed')` / `'signed:relative'` | 403 if invalid |
| `URL::defaults(['locale' => ...])` | Request-wide param defaults |
| `Uri::of/to/route/signedRoute/temporarySignedRoute/action` | Fluent `Illuminate\Support\Uri` |

Session: `$request->session()->previousUri()` (fluent URI), `previousRoute()` (name). `$request->uri()` is the current request URI.

## Usage

**Named routes.** Pass Eloquent models; `route` extracts the route key. Extra array keys become the query string (`?search=rocket`).

**Signed URLs.** Hash in the query proves the URL was not changed. Use for public unsubscribe (etc.). `absolute: false` omits the domain from the hash — then validate with `signed:relative`. Temporary signed URLs encode expiry; Laravel rejects elapsed timestamps.

Invalid/expired signed visits → generic **403**. Customize in `bootstrap/app.php`:

```php
$exceptions->render(function (InvalidSignatureException $e) {
    return response()->view('errors.link-expired', status: 403);
});
```

**Fluent URI.** `Uri::of('https://example.com')->withScheme('http')->withHost('test.com')->withPort(8000)->withPath('/users')->withQuery(['page' => 2])->withFragment('section-1')`. Also `Uri::route`, `Uri::signedRoute`, `Uri::action(InvokableController::class)`. See Helpers → URI for more.

**Defaults.** For `{locale}` on many routes, set `URL::defaults(['locale' => $request->user()->locale])` from middleware so `route()` need not pass `locale` every time.

**Priority.** Defaults can break implicit model binding. Run that middleware **before** `SubstituteBindings`:

```php
$middleware->prependToPriorityList(
    before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
    prepend: \App\Http\Middleware\SetDefaultLocaleForUrls::class,
);
```

## Tips and tricks

- Prefer `route('name')` over concatenated paths in Blade and JSON.
- `url()->query` merges onto an existing query and overwrites duplicate keys.
- Behind a TLS terminator, trust proxies (requests docs) or generated URLs stay `http://`.

## Pitfalls

- `hasValidSignatureWhileIgnoring` lets anyone change those query keys.
- Relative signed URLs **must** use `signed:relative` or validation fails.
- Expired signed links are 403, not 404 — render `InvalidSignatureException` if you need a friendlier page.
- URL defaults middleware must run before `SubstituteBindings`.

## Short examples

```php
echo url("/posts/{$post->id}");
echo url()->query('/posts', ['search' => 'Laravel']);
echo route('post.show', ['post' => $post, 'search' => 'rocket']);

return URL::signedRoute('unsubscribe', ['user' => 1]);
return URL::temporarySignedRoute('unsubscribe', now()->plus(minutes: 30), ['user' => 1]);

Route::get('/unsubscribe/{user}', function (Request $request) {
    if (! $request->hasValidSignature()) {
        abort(401);
    }
})->name('unsubscribe')->middleware('signed');

$uri = Uri::of('https://example.com')
    ->withScheme('http')->withHost('test.com')->withPort(8000)
    ->withPath('/users')->withQuery(['page' => 2]);
$uri = Uri::route('users.show', ['user' => 1]);
$uri = $request->session()->previousUri();
```
