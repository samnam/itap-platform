# Routing

**Source:** [laravel.com/docs/master/routing](https://laravel.com/docs/master/routing) · [github.com/laravel/docs/master/routing.md](https://raw.githubusercontent.com/laravel/docs/master/routing.md) · Context7 `/websites/laravel_master`

## When to use

Map HTTP URIs to closures or controllers. Use groups for shared middleware/prefix/name. Use implicit binding instead of `findOrFail` on IDs. Cache routes in production.

## Core API

| Method | Role |
| --- | --- |
| `Route::get/post/put/patch/delete/options` | Single verb |
| `Route::match(['get','post'], $uri, $cb)` | Several verbs |
| `Route::any($uri, $cb)` | All verbs |
| `Route::redirect($from, $to, $status = 302)` | Shortcut redirect |
| `Route::permanentRedirect($from, $to)` | 301 |
| `Route::view($uri, $view, $data = [])` | Return a view |
| `Route::fallback($cb)` | Last-match 404 handler (`web` middleware still applies) |
| `->name()` / `->middleware()` / `->where()` | Name, middleware, regex |
| `->whereNumber/Alpha/AlphaNumeric/Uuid/Ulid/In` | Constraint helpers |
| `Route::middleware()->prefix()->name()->domain()->controller()->group()` | Groups |
| `Route::pattern('id', '[0-9]+')` | Global param pattern (`AppServiceProvider::boot`) |
| `php artisan route:list [-v\|-vv] [--path=] [--except-vendor]` | Inspect |
| `php artisan route:cache` / `route:clear` | Production cache |

Loaded from `bootstrap/app.php`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    api: __DIR__.'/../routes/api.php',      // after install:api
    apiPrefix: 'api',
    then: function () { /* extra Route::group files */ },
    // using: function () { /* you register ALL HTTP routes */ },
)
```

`routes/web.php` gets the `web` group (session + CSRF). `install:api` adds Sanctum + `routes/api.php` (`api` group, `/api` prefix). `using:` skips default HTTP registration.

Inspect: `route:list`, `-v` middleware names, `-vv` expand groups, `--path=api`, `--except-vendor` / `--only-vendor`. Current request: `Route::current()`, `currentRouteName()`, `currentRouteAction()`.

## Usage

**Parameters.** `{id}` required; `{name?}` optional (give the PHP arg a default). Injected **by order**, not by argument name. List container deps **before** route params. Encoded `/` only in the **last** segment (`->where('search', '.*')`). `whereIn('category', CategoryEnum::cases())`. Unmatched constraint → 404.

**Named routes.** Names must be unique. `route('profile', ['id' => 1])`; extra keys become query string. `redirect()->route()` / `to_route()`. `$request->route()->named('profile')`.

**Groups.** Nested groups merge middleware/`where`; names and prefixes **append**. `controller(OrderController::class)` then pass only method names. `name('admin.')` — include the trailing `.`.

**Implicit binding.** Type-hint Eloquent whose variable name matches the segment: `{user}` + `User $user` → model by ID, else 404. Custom key: `{post:slug}` or `getRouteKeyName()`. Soft deletes: `->withTrashed()`. Nested custom key auto-scopes via parent relationship (plural of child param). Force: `->scopeBindings()` / `Route::scopeBindings()->group()`. Disable: `->withoutScopedBindings()`. Missing: `->missing(fn () => Redirect::route(...))`. String-backed enums: invalid value → 404.

**Explicit binding.** `Route::model('user', User::class)` or `Route::bind('user', fn ($v) => ...)`. Or `resolveRouteBinding` / `resolveChildRouteBinding` on the model.

**Rate limiting.** Define in `AppServiceProvider::boot`:

```php
RateLimiter::for('api', fn (Request $r) =>
    Limit::perMinute(60)->by($r->user()?->id ?: $r->ip())
);
RateLimiter::for('uploads', fn (Request $r) =>
    $r->user()?->vipCustomer() ? Limit::none() : Limit::perHour(10)
);
```

Attach `->middleware(['throttle:uploads'])`. Redis: `$middleware->throttleWithRedis()`. Multiple limits: return an array; prefix `by()` keys if the same segmenter (`'minute:'.$id`). Count only some statuses: `->after(fn (Response $res) => $res->status() === 404)`. Over limit → 429 (`->response()` to customize).

**CORS.** Global `HandleCors`; publish with `php artisan config:publish cors`.

## Tips and tricks

- Define `get/post/put/patch/delete/options` **before** `any` / `match` / `redirect` on the same URI.
- Extra route file: `then:` with `middleware('api')->prefix('webhooks')->name('webhooks.')->group(...)`.
- `route:list -vv` expands middleware groups.
- Only `route:cache` on deploy; new routes need a fresh cache.

## Pitfalls

- `web` HTML forms need `@csrf` or the request is rejected.
- Redirect reserved params: `destination`, `status`. View reserved: `view`, `data`, `status`, `headers`.
- Implicit binding 404s on missing/soft-deleted models unless `withTrashed` / `missing`.
- Fallback still runs `web` middleware.
- Encoded slashes only work in the last segment.

## Short examples

```php
Route::get('/greeting', fn () => 'Hello World');
Route::match(['get', 'post'], '/', fn () => /* ... */);
Route::any('/', fn () => /* ... */);

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', fn () => /* /admin/users, name admin.users */)->name('users');
});

Route::get('/users/{user}', fn (User $user) => $user->email);
Route::get('/posts/{post:slug}', fn (Post $post) => $post);
Route::get('/users/{user}/posts/{post}', fn (User $user, Post $post) => $post)->scopeBindings();

Route::controller(OrderController::class)->group(function () {
    Route::get('/orders/{id}', 'show');
    Route::post('/orders', 'store');
});

Route::get('/user/{id}', function (Request $request, string $id) {
    return 'User '.$id;
})->whereNumber('id')->name('users.show');

Route::fallback(function () { /* web middleware still runs */ });
```

```blade
<form action="/example" method="POST">@method('PUT') @csrf</form>
```
