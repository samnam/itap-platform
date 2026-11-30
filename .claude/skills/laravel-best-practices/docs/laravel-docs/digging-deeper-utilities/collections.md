# Collections

Source: https://laravel.com/docs/master/collections

Raw: https://raw.githubusercontent.com/laravel/docs/master/collections.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

Full method catalog: this page is huge. The tables below cover daily agent use. For every method, see the [official available methods list](https://laravel.com/docs/master/collections#available-methods).

## When to use

- Transform arrays fluently instead of nested `foreach` / `array_*`.
- Work with Eloquent results (`get()` / `all()` already return `Collection`).
- Stream huge files or cursor queries without loading everything (`LazyCollection`).
- Add app-specific collection methods (`Collection::macro` in a provider `boot`).

## Core API

Create: `collect($array)`, `Collection::make()`, `Collection::fromJson()`, Eloquent query results.

Almost every method **returns a new collection** (immutable). Exceptions that mutate in place: `forget`, `transform`, plus `push`/`put`/`pop`/`shift`/`prepend`/`pull`/`splice`.

`all()` is the raw underlying array. `toArray()` also converts nested `Arrayable` objects (including Eloquent models).

### Filter

| Method | Daily use |
| --- | --- |
| `filter($cb)` | Keep items that pass a truth test; no callback → drop falsey |
| `reject($cb)` | Inverse of `filter` |
| `where($key, $value)` / `where($key, $op, $value)` | Loose key/value filter; operators `===`, `!=`, `>`, … |
| `whereStrict` / `whereIn` / `whereNotIn` | Strict or set membership |
| `whereNull` / `whereNotNull` / `whereBetween` / `whereInstanceOf` | Null / range / class |
| `unique($key)` / `uniqueStrict` | Dedupe |
| `except` / `only` | Drop or keep keys |
| `partition($cb)` | Split into `[pass, fail]` |
| `skip` / `take` / `slice` / `forPage` | Windowing |

### Map

| Method | Daily use |
| --- | --- |
| `map($cb)` | New collection of transformed items (does **not** mutate) |
| `transform($cb)` | Same, but mutates the original |
| `mapWithKeys($cb)` | Callback returns `[key => value]` |
| `mapInto($class)` | `new $class($item)` per item |
| `flatMap` / `flatten` / `collapse` | Flatten nested collections/arrays |
| `pluck($value, $key?)` | Column extract; nested via dot notation |
| `keyBy($key)` | Reindex by field |
| `groupBy($key)` / `mapToGroups` | Group |
| `values()` | Reindex consecutively (after filter) |

### Reduce / aggregate

| Method | Daily use |
| --- | --- |
| `reduce($cb, $initial?)` | Fold; first `$carry` is `null` unless you pass initial |
| `sum` / `avg` / `min` / `max` / `count` | Aggregates; accept a key or callback |
| `contains` / `every` / `some` | Existence / all-pass |
| `implode` / `join` | String join |
| `first` / `last` / `sole` / `firstOrFail` | Pick one |
| `pipe` / `tap` | Hand the collection to a callback |

### Conditionals / access

| Method | Daily use |
| --- | --- |
| `when` / `unless` | Run a callback if a value is true/false |
| `get($key, $default)` | Key lookup |
| `has` / `hasAny` | Key existence |
| `isEmpty` / `isNotEmpty` | Emptiness |
| `each($cb)` | Side effects; return `false` to stop |

### Higher-order messages

Dynamic properties that call a method on each item: `average`, `avg`, `contains`, `each`, `every`, `filter`, `first`, `flatMap`, `groupBy`, `keyBy`, `map`, `max`, `min`, `partition`, `reject`, `skipUntil`, `skipWhile`, `some`, `sortBy`, `sortByDesc`, `sum`, `takeUntil`, `takeWhile`, `unique`.

```php
$users->each->markAsVip();
$users->sum->votes;
```

### Lazy collections

`Illuminate\Support\LazyCollection` uses PHP generators. Almost all `Collection` methods exist via `Enumerable`. Extra: `takeUntilTimeout`, `tapEach`, `throttle`, `remember`, `withHeartbeat`. Create with `LazyCollection::make(fn () => yield …)` or `User::cursor()`. Convert eager → lazy with `$collection->lazy()`.

## Usage

```php
$collection = collect(['Taylor', 'Abigail', null])
    ->map(fn (?string $name) => strtoupper($name))
    ->reject(fn (string $name) => empty($name));
```

Macros belong in a service provider `boot`:

```php
Collection::macro('toUpper', function () {
    return $this->map(fn (string $value) => Str::upper($value));
});
```

## Tips and tricks

- Chain freely; assign the result. `map` does not change the original.
- After `filter`/`where`, call `values()` if you need a zero-based JSON array.
- `where` is loose (`"100" == 100`). Use `whereStrict` for types.
- Higher-order messages replace one-argument `map`/`each`/`sum` closures on objects.
- Prefer `cursor()` + `LazyCollection` over `User::all()->filter(...)` for large tables.
- `pipe` is for wrapping the whole collection; `tap` is for side effects then continue.

## Pitfalls

- **`toArray()` vs `all()`.** `toArray()` converts nested Eloquent models. Use `all()` for the raw items.
- **`forget` mutates.** Unlike `except`, it changes the collection it is called on.
- **`map` vs `transform`.** `map` returns a new instance; `transform` writes in place.
- **`reduce` initial `$carry` is `null`.** Pass a second argument when adding numbers.
- Lazy collections need PHP generators. Callbacks on `cursor()` run only when you iterate.
- Eloquent collections are `Illuminate\Database\Eloquent\Collection` (extra model methods).

## Short examples

```php
collect([1, 2, 3, 4])
    ->filter(fn (int $v) => $v > 2)
    ->map(fn (int $v) => $v * 2)
    ->values()
    ->all();
// [6, 8]

collect($rows)->pluck('name', 'id');
collect($rows)->where('price', '>', 100)->sum('price');

User::cursor()->filter(fn (User $u) => $u->id > 500);
```
