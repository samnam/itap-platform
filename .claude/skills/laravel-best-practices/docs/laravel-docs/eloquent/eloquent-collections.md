# Eloquent: Collections

Source: https://laravel.com/docs/master/eloquent-collections

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-collections.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Work with `get()` / `all()` / relation results: they return `Illuminate\Database\Eloquent\Collection`, not arrays.
- Filter, diff, eager-load, or hide attributes on a set of models already in memory.
- Turn a loaded collection back into a query (`toQuery`) or register a per-model custom collection class.

## Core API

Eloquent collections extend `Illuminate\Support\Collection` and stay iterable. Extra model-aware methods (most return an Eloquent collection; `modelKeys` returns a base collection):

| Method | What it does |
| --- | --- |
| `contains($key\|model)` | Model present by PK or instance |
| `find` / `findOrFail` | Model(s) by PK; fail throws `ModelNotFoundException` |
| `diff` / `intersect` | Models missing from / also in another collection |
| `except($keys)` / `only($keys)` | Drop / keep by primary keys |
| `fresh($with)` | Re-fetch each model (optional eager load) |
| `load` / `loadMissing` | Eager load (always / if not loaded) |
| `modelKeys()` | Array of PKs |
| `makeVisible` / `makeHidden` | Toggle JSON visibility on every model |
| `mergeVisible` / `mergeHidden` | Add to visible / hidden without replacing |
| `setVisible` / `setHidden` | Replace visible / hidden lists |
| `append` / `setAppends` / `withoutAppends` | JSON appends for every model |
| `partition(fn)` | Base collection of two Eloquent collections |
| `toQuery()` | Query builder `whereIn` on the PKs |
| `unique()` | Unique by primary key |

`collapse`, `flatten`, `flip`, `keys`, `pluck`, `zip`, and a `map` that no longer contains models return a **base** collection.

Custom collection: `#[CollectedBy(UserCollection::class)]` or `newCollection(array $models = [])`. If auto eager-loading is on, call `$collection->withRelationshipAutoloading()` inside `newCollection`. App-wide: put `newCollection` on a base model.

## Usage

```php
$users = User::where('active', 1)->get();

foreach ($users as $user) {
    echo $user->name;
}

$names = User::all()
    ->reject(fn (User $user) => $user->active === false)
    ->map(fn (User $user) => $user->name);

$users->load(['comments', 'posts' => fn ($q) => $q->where('active', 1)]);
$users->loadMissing('comments.author');

$users->toQuery()->update(['status' => 'Administrator']);
```

Visibility helpers match [serialization](eloquent-serialization.md): `makeVisible(['address'])`, `mergeVisible(['middle_name'])`, `setHidden(['email', 'password'])`, `append(['team', 'is_admin'])`, `withoutAppends()`.

```php
$users->contains(1);
$users->find(1);
$users->except([1, 2, 3]);
$users->fresh('comments');
$users->modelKeys(); // [1, 2, 3, 4, 5]
$users->unique();
```

## Tips and tricks

- Prefer collection methods over `foreach` + mutating arrays; chain `reject` / `map` / `filter`.
- `loadMissing` is the safe follow-up load when some callers already eager-loaded.
- `toQuery()` is the bulk-update escape hatch from an already-fetched set.
- `unique()` without a key is by model PK, not by an attribute.
- `partition` returns `Support\Collection` wrapping two Eloquent collections — check types if you chain further.

## Pitfalls

- Do not assume every collection method returns Eloquent collections (`pluck` / `keys` / non-model `map` do not).
- `findOrFail` on a collection throws if that PK is missing **in memory**, even if it exists in the DB.
- `fresh()` hits the database for every model; it is not a free in-memory copy.
- Custom `newCollection` must still opt into relationship autoloading when that global feature is enabled.
- `toQuery()->update()` is a mass update: **no** model events.

## Short examples

```php
use App\Support\UserCollection;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;

#[CollectedBy(UserCollection::class)]
class User extends Model {}

$vips = User::where('status', 'VIP')->get();
$vips->makeVisible(['phone_number'])->append('team');
$vips->toQuery()->update(['status' => 'Administrator']);
```
