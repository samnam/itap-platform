# Eloquent: Mutators & Casting

Source: https://laravel.com/docs/master/eloquent-mutators

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-mutators.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Transform an attribute on get/set (`Attribute::make`) without a dedicated cast class.
- Convert columns to PHP types via `casts()` (bool, dates, JSON, enums, encrypted, hashed).
- Build value objects from one or more columns, or a reusable `CastsAttributes` class (`make:cast`).

Computed values are **not** in JSON until you [append](eloquent-serialization.md) them.

## Core API

Accessors / mutators: protected method named in camelCase for the attribute, return type `Attribute`.

```php
protected function firstName(): Attribute
{
    return Attribute::make(
        get: fn (string $value) => ucfirst($value),
        set: fn (string $value) => strtolower($value),
    );
}
```

`$user->first_name` still uses the snake column. `get` may take `(mixed $value, array $attributes)` to build a value object. `set` may return an array of columns. Value objects from accessors are instance-cached and synced on `save`. Primitive caching: `->shouldCache()`. Disable object cache: `->withoutObjectCaching()`.

Casts: `protected function casts(): array`. Built-in types: `array`, `boolean`, `collection`, `date`, `datetime`, `immutable_date`, `immutable_datetime`, `decimal:<precision>`, `double`, `encrypted`, `encrypted:array`, `encrypted:collection`, `encrypted:object`, `float`, `hashed`, `integer`, `object`, `real`, `string`, `timestamp`, plus `AsFluent`, `AsStringable`, `AsUri`. Runtime: `mergeCasts([...])`. Query-time: `withCasts(['last_posted_at' => 'datetime'])`. Custom: `php artisan make:cast AsJson` implementing `CastsAttributes` (`get` / `set`).

## Usage

### JSON / array

`array` (or `json:unicode`) decodes JSON on get and encodes on set. Assign the whole array back — `$user->options['key'] = $v` errors because `array` is a primitive. Use `AsArrayObject` or `AsCollection` (`AsCollection::using(OptionCollection::class)`, `AsCollection::of(Option::class)` — items must be `Arrayable` + `JsonSerializable`). Nested JSON mass assignment: `update(['options->key' => 'value'])` with that path on `Fillable`.

### Dates, enums, encrypted, binary

`created_at` / `updated_at` are Carbon by default. Extra dates: `'birthday' => 'date:Y-m-d'` (format is for **JSON**, not DB storage). DB format: `#[Table(dateFormat: 'U')]`. `serializeDate` on the model changes array/JSON format only. Default `date` / `datetime` JSON is UTC ISO-8601 regardless of `config('app.timezone')`. Custom formats use the Carbon timezone; `created_at` / `updated_at` stay UTC.

Enums: `'status' => ServerStatus::class`. Arrays of enums: `AsEnumCollection::of(ServerStatus::class)` or `AsEnumArrayObject`. Encrypted casts need a `TEXT` (or larger) column and **cannot be queried**. Binary UUID/ULID columns besides the PK: `AsBinary::uuid()` / `AsBinary::ulid()` — set a `Str::uuid()` or string, read a string.

### Custom / value-object casts

`php artisan make:cast AsJson`. `get(Model, string $key, mixed $value, array $attributes)` turns DB → PHP; `set(...)` turns PHP → storable string or column => value array (multi-column value objects). Mutating a cast value object is synced before save. Cast parameters and `Castable` types (`castUsing`) are supported. Do not name a cast or attribute the same as a relationship. Do not cast the primary key. **`null` is not cast.**

```php
$user->mergeCasts(['is_admin' => 'integer']);
$users = User::select(['users.*', 'last_posted_at' => Post::selectRaw('MAX(created_at)')->whereColumn('user_id', 'users.id')])
    ->withCasts(['last_posted_at' => 'datetime'])
    ->get();
```

## Tips and tricks

- Prefer `casts()` for booleans, dates, JSON, enums; use `Attribute` for derived or multi-column objects.
- `withCasts` on subquery selects (`MAX(created_at)` as `datetime`).
- `hashed` for password columns; `encrypted:*` when the value must be reversible.
- `AsStringable` when you want fluent string helpers on a column.

## Pitfalls

- Accessors are not in `toArray` / JSON unless appended.
- In-place `$model->options['k'] = v` fails with the `array` cast — reassign or use `AsArrayObject`.
- Encrypted attributes cannot be `WHERE`d or searched.
- Date serialize format ≠ storage format (`dateFormat` on `Table`).
- Same name as a relation, or casting the PK, is forbidden.
- `null` attributes skip casts — do not assume a boolean cast turns SQL `NULL` into `false`.

## Short examples

```php
protected function casts(): array
{
    return [
        'is_admin' => 'boolean',
        'options' => AsArrayObject::class,
        'status' => ServerStatus::class,
        'birthday' => 'date:Y-m-d',
        'secret' => 'encrypted',
    ];
}

protected function address(): Attribute
{
    return Attribute::make(
        get: fn (mixed $v, array $a) => new Address($a['address_line_one'], $a['address_line_two']),
        set: fn (Address $v) => [
            'address_line_one' => $v->lineOne,
            'address_line_two' => $v->lineTwo,
        ],
    );
}
```
