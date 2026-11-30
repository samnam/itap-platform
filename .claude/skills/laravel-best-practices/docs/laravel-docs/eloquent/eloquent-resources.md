# Eloquent: API Resources

Source: https://laravel.com/docs/master/eloquent-resources

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-resources.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Shape Eloquent models into API JSON with more control than `toJson()`.
- Include relations only when already loaded (`whenLoaded`) to avoid N+1.
- Wrap collections, paginate, or add meta / links. Optional JSON:API resources.

For dump-the-model JSON, see [serialization](eloquent-serialization.md).

## Core API

| Item | Role |
| --- | --- |
| `php artisan make:resource UserResource` | `JsonResource` in `app/Http/Resources` |
| `make:resource User --collection` / `UserCollection` | `ResourceCollection` |
| `make:resource PostResource --json-api` | `JsonApiResource` |
| `toArray(Request $request): array` | Attributes returned as JSON |
| `new UserResource($model)` / `$model->toResource()` | Single resource |
| `UserResource::collection($models)` / `$models->toResourceCollection()` | Collection |
| `JsonResource::withoutWrapping()` | Disable outermost `data` wrap |
| `when` / `whenHas` / `whenNotNull` / `mergeWhen` | Conditional attributes |
| `whenLoaded` / `whenCounted` / `whenAggregated` / `whenPivotLoaded` | Conditional relations / counts / pivot |
| `with(Request)` / `additional([...])` | Top-level meta |
| `->response()->header(...)` / `withResponse` | Headers on the JSON response |

Discovery: `toResource()` looks for `{Model}Resource` under the nearest `Http\Resources` namespace; override with `#[UseResource]` or pass the class. Collections: name suffixed `Collection`, `#[UseResourceCollection]`, or `#[Collects(Member::class)]`. `#[PreserveKeys]` keeps collection keys.

## Usage

### Wrap

Outermost resource JSON is wrapped in `"data"` by default. Disable globally in a provider:

```php
JsonResource::withoutWrapping();
```

`withoutWrapping` does **not** strip `data` keys you add yourself. Nested collections you wrap in `data` are not double-wrapped. **Paginated** responses always wrap in `data` and add `links` + `meta`, even after `withoutWrapping`. Return `new UserCollection(User::paginate())` or `User::paginate()->toResourceCollection()`. Customize with `paginationInformation($request, $paginated, $default)`.

### Conditional attributes and relations

```php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'name' => $this->whenHas('name'),
        'email' => $this->whenNotNull($this->email),
        'secret' => $this->when($request->user()->isAdmin(), 'secret-value'),
        $this->mergeWhen($request->user()->isAdmin(), [
            'first-secret' => 'value',
        ]),
        'posts' => PostResource::collection($this->whenLoaded('posts')),
        'posts_count' => $this->whenCounted('posts'),
        'words_avg' => $this->whenAggregated('posts', 'words', 'avg'),
        'expires_at' => $this->whenPivotLoaded('role_user', fn () => $this->pivot->expires_at),
    ];
}
```

`whenLoaded('posts')` takes the **relation name**, not `$this->posts` (that would lazy-load). Missing relations / counts are omitted from JSON. Custom pivot accessor: `whenPivotLoadedAs('subscription', 'role_user', …)`. Pivot model instance may be passed instead of the table name.

Do not use `mergeWhen` in mixed string/numeric key arrays or non-sequential numeric keys.

### Meta and responses

`with()` meta is included only when this resource is outermost. `additional(['meta' => ['key' => 'value']])` at construction time. Extra `links` merge with paginator links. Chain `->response()->header('X-Value', 'True')` or implement `withResponse`.

JSON:API: `$attributes` / `$relationships` (or `toAttributes`), `include` query for relations, `Content-Type: application/vnd.api+json`.

## Tips and tricks

- Let the controller `with('posts')`; the resource uses `whenLoaded` so unused relations stay out of JSON.
- `$model->toResource()` / `$collection->toResourceCollection()` if you follow naming conventions.
- Dedicated `*Collection` classes only when you need custom collection meta.
- Properties and methods on `$this` in a resource proxy to the underlying model.

## Pitfalls

- `$this->posts` inside `toArray` lazy-loads (N+1). Always `whenLoaded`.
- `withoutWrapping()` is ignored for paginators — clients still see `data` / `links` / `meta`.
- Manual `'data' => $this->collection` is not removed by `withoutWrapping`.
- `mergeWhen` + mixed key types corrupts the array.
- Returning `PostResource::collection($this->posts)` without `whenLoaded` forces a query.

## Short examples

```php
Route::get('/user/{id}', fn (string $id) => User::findOrFail($id)->toResource());

Route::get('/users', fn () => User::with('posts')->paginate()->toResourceCollection()
    ->additional(['meta' => ['key' => 'value']]));

JsonResource::withoutWrapping(); // AppServiceProvider::boot
```
