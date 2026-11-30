# Views

Source: [laravel.com/docs/master/views](https://laravel.com/docs/master/views) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/views.md) · Context7 `/websites/laravel_master`

## When to use

Put HTML in `resources/views` instead of returning document strings from routes or controllers. Views separate application logic from presentation. Laravel templates are usually Blade (`.blade.php`). For React, Svelte, or Vue UIs, the Views page points to [Inertia](https://inertiajs.com/) and the official starter kits.

## Core API

| API | Role |
| --- | --- |
| `php artisan make:view greeting` | Create a view file |
| `view('greeting', ['name' => 'James'])` | Render by name; second arg is key/value data |
| `View::make('greeting', $data)` | Same via `Illuminate\Support\Facades\View` |
| `view('admin.profile', $data)` | Nested path: `resources/views/admin/profile.blade.php` (dot notation) |
| `View::first(['custom.admin', 'admin'], $data)` | First existing view in the list (overrides / packages) |
| `View::exists('admin.profile')` | `true` if the view exists |
| `view('greeting')->with('name', 'Victoria')` | Chain extra data; `with` returns the view instance |
| `View::share('key', 'value')` | Bind data to **every** rendered view (provider `boot`) |
| `View::composer($views, $callbackOrClass)` | Run when a view is **about to render** |
| `View::creator('profile', ProfileCreator::class)` | Run when the view is **instantiated** |
| `php artisan view:cache` / `view:clear` | Precompile all views / clear compiled views |

## Usage

Create `resources/views/greeting.blade.php` (or `make:view`) and return it:

```php
Route::get('/', function () {
    return view('greeting', ['name' => 'James']);
});
```

**Share vs composers.** `View::share` is a global key/value for all views; put it in a service provider `boot` (often `AppServiceProvider`). Composers are callbacks or class methods invoked **each time listed views render**. Use a composer when the same view is returned from many routes/controllers and always needs the same data. Laravel has no default composer directory; `app/View/Composers` is the documented example.

```php
use Illuminate\Support\Facades\View;

public function boot(): void
{
    View::share('key', 'value');

    View::composer('profile', \App\View\Composers\ProfileComposer::class);
    View::composer('welcome', function (\Illuminate\View\View $view) { /* ... */ });
    View::composer(['profile', 'dashboard'], MultiComposer::class);
    View::composer('*', function (\Illuminate\View\View $view) { /* all views */ });
}
```

Class composers are container-resolved. Type-hint constructor deps; implement `compose(View $view): void` and `$view->with(...)`.

**Creators** are like composers but run immediately after the view is instantiated, not just before render: `View::creator('profile', ProfileCreator::class)`.

Blade compiles on demand (recompile if the source is newer). `view:cache` in deploy avoids that cost; `view:clear` drops the cache.

## Tips and tricks

- Nested views use dots, not slashes: `admin.profile` → `resources/views/admin/profile.blade.php`.
- `View::first` is for apps/packages that let consumers override a view (`custom.admin` then fallback `admin`).
- `with` is for adding pieces of data without building the full array up front.
- Wildcard composer `*` binds data everywhere; prefer named views unless you truly need all views.
- Composers can be closures for tiny bindings; use a class when you need repositories or other container services.

## Pitfalls

- View **directory names must not contain `.`** (dot notation would be ambiguous).
- Share is not a composer: it does not run per-view logic and is a poor place for queries that only some pages need.
- Composers fire on **render**, creators on **instantiate**. Do not assume they are interchangeable if you inspect the view object before it is returned.
- Compiling during the request has a small performance cost; production deploys should run `view:cache`.
- Passing data must be a key/value array (or `with`). Access in the template by those keys.

## Short examples

```php
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewContract;
use App\View\Composers\ProfileComposer;
use App\Repositories\UserRepository;

return View::make('greeting', ['name' => 'James']);
return view('greeting')->with('name', 'Victoria')->with('occupation', 'Astronaut');

if (View::exists('admin.profile')) {
    return view('admin.profile', $data);
}

class ProfileComposer
{
    public function __construct(protected UserRepository $users) {}

    public function compose(ViewContract $view): void
    {
        $view->with('count', $this->users->count());
    }
}
```
