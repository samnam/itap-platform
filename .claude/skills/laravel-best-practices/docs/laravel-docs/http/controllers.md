# Controllers

**Source:** [laravel.com/docs/master/controllers](https://laravel.com/docs/master/controllers) · [github.com/laravel/docs/master/controllers.md](https://raw.githubusercontent.com/laravel/docs/master/controllers.md) · Context7 `/websites/laravel_master`

## When to use

Move route closures into classes. Invokable (`__invoke`) for one complex action. Resource controllers for CRUD. Controllers do not have to extend a base class.

## Core API

| Command / method | Role |
| --- | --- |
| `php artisan make:controller UserController` | Basic |
| `make:controller ProvisionServer --invokable` | Single `__invoke` |
| `make:controller PhotoController --resource` | CRUD stubs |
| `--model=Photo --resource` | Type-hint the model |
| `--resource --requests` | Form requests for store/update |
| `--api` | No `create` / `edit` |
| `Route::get('/user/{id}', [UserController::class, 'show'])` | Method route |
| `Route::post('/server', ProvisionServer::class)` | Invokable (no method name) |
| `Route::resource('photos', PhotoController::class)` | Full resource |
| `Route::resources([...])` / `apiResource` / `apiResources` | Many / API |
| `Route::softDeletableResources([...])` | Many + `withTrashed` |
| `Route::singleton('profile', ProfileController::class)` | One instance, no ID |
| `Route::apiSingleton(...)` | Singleton without create/edit |

Resource actions:

| Verb | URI | Action | Name |
| --- | --- | --- | --- |
| GET | `/photos` | index | photos.index |
| GET | `/photos/create` | create | photos.create |
| POST | `/photos` | store | photos.store |
| GET | `/photos/{photo}` | show | photos.show |
| GET | `/photos/{photo}/edit` | edit | photos.edit |
| PUT/PATCH | `/photos/{photo}` | update | photos.update |
| DELETE | `/photos/{photo}` | destroy | photos.destroy |

## Usage

**Controller middleware.** Route: `->middleware('auth')`. Class: implement `HasMiddleware`, static `middleware()` returning aliases, `new Middleware('log', only: ['index'])`, `except:`, or a closure. Attributes: `Illuminate\Routing\Attributes\Controllers\Middleware` on the class and/or methods (`only` / `except`; method attrs merge with class).

**Partial / nested.** `->only([...])` / `->except([...])`. Nested: `Route::resource('photos.comments', ...)` → `/photos/{photo}/comments/{comment}`. Shallow: `->shallow()` so show/edit/update/destroy drop the parent ID. Scoped nested: `->scoped(['comment' => 'slug'])` → `{comment:slug}` + parent relationship `comments`.

**Resource extras.** `->names(['create' => 'photos.build'])`. `->parameters(['users' => 'admin_user'])`. `->missing(fn () => Redirect::route('photos.index'))`. `->withTrashed()` (default show/edit/update) or `->withTrashed(['show'])`. Localize verbs: `Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar'])` in `AppServiceProvider::boot`.

**Singleton.** `show` / `edit` / `update` only (no ID). Nested: `photos.thumbnail`. `->creatable()` adds create/store **and** destroy. `->destroyable()` adds DELETE only. API: `apiSingleton`; `->creatable()` adds store/destroy.

**Resource middleware.** `->middleware(['auth'])` all actions. `->middlewareFor('show', 'auth')` or `middlewareFor(['show','update'], [...])`. `->withoutMiddlewareFor('index', ['auth'])`.

**DI.** Constructor type-hints resolved by the container (`protected UserRepository $users`). Method injection: type-hint `Request`; list **route params after** other deps (`update(Request $request, string $id)`). Stubs: [Artisan stub publishing](https://laravel.com/docs/master/artisan#stub-customization).

**Attributes (master):**

```php
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth')]
#[Middleware('log', only: ['index'])]
class UserController
{
    #[Middleware('subscribed')]
    public function index() {}
}
```

## Tips and tricks

- Register extra routes (`/photos/popular`) **before** `Route::resource` so they are not shadowed.
- Keep resource controllers focused; extra actions → split the controller.
- `Route::controller(OrderController::class)->group(...)` in routing docs if every route shares one class.

## Pitfalls

- Invokable routes take the class only — do not pass `'__invoke'`.
- Controllers are not required to extend a base controller.
- Soft-deleted implicit binds 404 unless `withTrashed`.
- Attribute namespace is `Illuminate\Routing\Attributes\Controllers\Middleware` (master).

## Short examples

```php
Route::post('/server', ProvisionServer::class);
Route::resource('photos', PhotoController::class)->only(['index', 'show']);
Route::apiResource('photos', PhotoController::class);
Route::resource('photos.comments', CommentController::class)->shallow();
Route::resource('photos.comments', PhotoCommentController::class)
    ->scoped(['comment' => 'slug']);
Route::singleton('profile', ProfileController::class)->middleware('auth');
Route::resource('users', UserController::class)
    ->middlewareFor(['show', 'update'], ['auth', 'verified']);

class UserController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('log', only: ['index']),
            new Middleware('subscribed', except: ['store']),
        ];
    }
}
```
