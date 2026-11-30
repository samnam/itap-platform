# Laravel Folio

Source: https://laravel.com/docs/master/folio

Raw: https://raw.githubusercontent.com/laravel/docs/master/folio.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Page-based routing: a Blade file in `resources/views/pages` **is** the route.
- Prefer Folio for content/marketing/admin pages where the template *is* the endpoint.
- Prefer `routes/web.php` for APIs, complex controllers, or non-Blade responses.
- Not a Livewire/Volt replacement; Folio only maps files → URLs (you can still use Livewire inside pages).

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/folio` then `php artisan folio:install` |
| Default path | `resources/views/pages` (override in Folio service provider) |
| Make page | `php artisan folio:page user/profile` |
| List | `php artisan folio:list` |
| Mount | `Folio::path(...)->uri(...)->middleware(...)`; `Folio::domain(...)` |
| In-page | `name()`, `middleware()`, `render()`, `withTrashed()` (`Laravel\Folio` functions) |
| Cache | Always use Laravel `route:cache`; Folio listens and caches page names |

## Usage (compressed)

```shell
composer require laravel/folio
php artisan folio:install
php artisan folio:page greeting   # pages/greeting.blade.php → /greeting
php artisan folio:page index      # / 
php artisan folio:page users/index
```

Multiple trees:

```php
use Laravel\Folio\Folio;

Folio::path(resource_path('views/pages/guest'))->uri('/');

Folio::path(resource_path('views/pages/admin'))
    ->uri('/admin')
    ->middleware(['*' => ['auth', 'verified']]);

Folio::domain('admin.example.com')
    ->path(resource_path('views/pages/admin'));

Folio::domain('{account}.example.com')
    ->path(resource_path('views/pages/admin'));
```

### Parameters and binding

Square brackets in the filename: `pages/users/[id].blade.php` → `/users/1`, variable `$id`. Variadic: `[...ids]` injects an array.

Eloquent: `users/[User].blade.php` → `$user` (camelCase). Custom key: `[Post:slug].blade.php`. **Windows:** `[Post-slug].blade.php`. FQCN: `[.App.Models.User]`. Default model dir: `app/Models`. Soft deletes: `withTrashed()` in the page.

```php
<?php

use function Laravel\Folio\{withTrashed, name, middleware, render};

name('users.show');
middleware(['auth', 'verified']);
withTrashed();

render(function (\Illuminate\View\View $view, \App\Models\Post $post) {
    if (! auth()->user()->can('view', $post)) {
        return response('Unauthorized', 403);
    }

    return $view->with('photos', $post->author->photos);
});
?>
```

`route('users.show', ['user' => $user])` works once named. Path-level middleware keys are URL patterns (`admin/*`); closures allowed.

## Tips and tricks

- `folio:list` before debugging “missing” routes.
- `render` can return a full HTTP response, not only extra view data.
- Subdomain `{account}` is injected into the page like a route parameter.

## Pitfalls

- Forgetting `route:cache` in production (Folio hooks it for names/definitions).
- Windows colon in filenames — use `-` for `[Model-key]`.
- Soft-deleted models 404 unless `withTrashed()`.
- Folio pages are Blade, not `routes/api.php`.

## Short examples

```shell
php artisan folio:page "users/[id]"
# pages/users/[id].blade.php → /users/1
```

```blade
<div>User {{ $id }}</div>
```
