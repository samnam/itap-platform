# Authorization

Source: [Authorization](https://laravel.com/docs/master/authorization) · [raw](https://raw.githubusercontent.com/laravel/docs/master/authorization.md)

## When to use

The user is already authenticated; you need to know whether they may perform an action. Gates are closures for ad-hoc checks (admin dashboard). Policies group methods around a model (like controllers around routes). Most apps mix both.

## Core API

| API | Behavior |
| --- | --- |
| `Gate::define('ability', $callback)` | Register a gate; first arg is always `User` |
| `Gate::allows` / `denies` / `check` | Boolean; current user is injected |
| `Gate::authorize('ability', $args)` | Throws `AuthorizationException` → HTTP 403 |
| `Gate::any` / `none` | Several abilities |
| `Gate::forUser($user)` | Check a user other than the current one |
| `Gate::inspect` | Full `Illuminate\Auth\Access\Response` (message, not just bool) |
| `Gate::allowIf` / `denyIf` | Inline; skips `before`/`after` hooks; 403 if denied or guest |
| `Gate::before` / `after` | Global interceptors |
| `$user->can` / `cannot` | User model helpers; policy if registered, else matching gate |
| `can:update,post` middleware / `->can()` | Authorize before the controller |
| `@can` / `@cannot` / `@canany` | Blade |

Policies: `php artisan make:policy PostPolicy --model=Post`. Discovery: `Post` → `PostPolicy` in `app/Policies` or `app/Models/Policies`. Override with `Gate::policy`, `Gate::guessPolicyNamesUsing`, or `#[UsePolicy(OrderPolicy::class)]`.

## Usage

**Gates vs policies.** Gates: simple closures in `AppServiceProvider::boot`, good for actions with no model. Policies: one class per resource (`viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete` when generated with `--model`). You do not have to pick only one.

**Authorizing.** Prefer `Gate::authorize('update', $post)` in controllers — it throws and Laravel turns that into 403. `allows` is for branching. For `create` (no instance), pass the class: `Gate::authorize('create', Post::class)`. Extra context is an array: `Gate::authorize('update', [$post, $category])` — first element selects the policy, the rest are extra method args.

**Responses.** Return `Response::allow()`, `deny('message')`, `denyWithStatus(404)`, or `denyAsNotFound()` from a gate or policy. `allows` still returns bool; `inspect` exposes `allowed()` / `message()`. `authorize` puts the deny message on the HTTP response.

**Guests.** Gates and policies return `false` for guests unless the user argument is `?User $user` or defaults to `null`.

**Inertia.** Authorization stays on the server. Starter kits can share booleans in `HandleInertiaRequests::share` (for example `'create' => $request->user()->can('create', Post::class)`).

## Tips and tricks

- `Gate::define('update-post', [PostPolicy::class, 'update'])` points a gate at a policy method.
- Policies are container-resolved; type-hint constructor dependencies.
- `before` on a policy: `true` allows all, `false` denies all, `null` falls through. It is **not** called if the policy has no method named after the ability.
- Global `Gate::before` returning non-null wins. `Gate::after` only overrides when the gate/policy returned `null`.
- `->can('update', 'post')` is the fluent form of `can:update,post` (route parameter `post`).
- `@can` is sugar for `Auth::user()->can(...)`.

## Pitfalls

- For robust apps, prefer policies over a pile of `Gate::define` closures.
- Do not pass the current user into `allows` / `authorize`; Laravel injects it.
- Guest type-hints are required if guests should ever pass.
- Policy `before` is skipped when the ability method is missing.
- Frontend permission flags are UX only — always authorize on the server.

## Short examples

```php
Gate::define('update-post', function (User $user, Post $post) {
    return $user->id === $post->user_id;
});

Gate::authorize('update-post', $post); // or abort via allows:
if (! Gate::allows('update-post', $post)) {
    abort(403);
}
```

```php
class PostPolicy
{
    public function before(User $user, string $ability): bool|null
    {
        return $user->isAdministrator() ? true : null;
    }

    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}

Gate::authorize('update', $post);
Gate::authorize('create', Post::class);

Route::put('/post/{post}', fn (Post $post) => /* ... */)->can('update', 'post');
```

```blade
@can('update', $post)
    {{-- form --}}
@elsecan('create', App\Models\Post::class)
    {{-- create --}}
@endcan
```
