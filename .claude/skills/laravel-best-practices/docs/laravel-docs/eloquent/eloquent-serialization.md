# Eloquent: Serialization

Source: https://laravel.com/docs/master/eloquent-serialization

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-serialization.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Convert a model or collection to an array or JSON without an API resource.
- Hide secrets (`password`) or allow-list attributes (`Hidden` / `Visible`).
- Append accessor values that are not columns. Tune date JSON formats.

For request-aware API shaping, wrap, and `whenLoaded`, use [API resources](eloquent-resources.md).

## Core API

| API | Role |
| --- | --- |
| `toArray()` | Recursive: attributes + **loaded** relations |
| `attributesToArray()` | Attributes only (no relations) |
| `toJson($options)` / `(string) $model` | JSON (`JSON_PRETTY_PRINT` allowed) |
| Return model/collection from a route | Laravel JSON-encodes it |
| `#[Hidden(['password'])]` | Deny list for array/JSON (relations: use method name) |
| `#[Visible(['first_name', 'last_name'])]` | Allow list; everything else hidden |
| `makeVisible` / `mergeVisible` / `setVisible` | Instance overrides |
| `makeHidden` / `mergeHidden` / `setHidden` | Instance overrides |
| `#[Appends(['is_admin'])]` | Always include accessors (snake_case names) |
| `append` / `mergeAppends` / `setAppends` / `withoutAppends` | Runtime appends |
| `serializeDate(DateTimeInterface $date)` | Default date JSON format (not DB storage) |
| Cast `'birthday' => 'date:Y-m-d'` | Per-attribute JSON date format |

Loaded relations are included automatically. Relation **methods** are camelCase; JSON **keys** are snake_case.

## Usage

```php
$user = User::with('roles')->first();
$user->toArray();
$user->attributesToArray();
User::all()->toArray();
User::find(1)->toJson(JSON_PRETTY_PRINT);

Route::get('/users', fn () => User::all());
```

Hide / show:

```php
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Visible;

#[Hidden(['password'])]
class User extends Model {}

#[Visible(['first_name', 'last_name'])]
class User extends Model {}

$user->makeVisible('attribute')->toArray();
$user->mergeHidden(['name', 'email'])->toArray();
$user->setVisible(['id', 'name'])->toArray();
```

Append an accessor (define `isAdmin(): Attribute` first). Append names use snake_case even if the method is camelCase. Appends still honor `Hidden` / `Visible`.

```php
use Illuminate\Database\Eloquent\Attributes\Appends;

#[Appends(['is_admin'])]
class User extends Model {}

$user->append('is_admin')->toArray();
$user->withoutAppends()->toArray();
```

Dates: override `serializeDate` for all dates, or set the format on the cast. That does not change how dates are stored.

## Tips and tricks

- Eager-load before `toArray()` if you want relations in the payload.
- Collection helpers `makeHidden` / `setAppends` apply the same rules to every model — see [collections](eloquent-collections.md).
- Prefer API resources when the JSON shape depends on the request or loaded relations.

## Pitfalls

- Returning `$this->posts` equivalents via serialization includes a relation only if it is **already loaded**; it will not magically appear, but accessing the relation first will lazy-load (N+1).
- JSON relation keys are snake_case (`userProfile` method → `user_profile`).
- `Hidden` on a relation uses the **method name**, not the table name.
- Appended accessors are subject to `visible` / `hidden`.
- `serializeDate` / cast date formats do not change database storage (`#[Table(dateFormat: …)]` does).

## Short examples

```php
#[Hidden(['password', 'remember_token'])]
#[Appends(['is_admin'])]
class User extends Model
{
    protected function isAdmin(): Attribute
    {
        return new Attribute(get: fn () => $this->role === 'admin');
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d');
    }
}

return $user->makeVisible('email')->toArray();
```
