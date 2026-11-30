# Eloquent: Factories

Source: https://laravel.com/docs/master/eloquent-factories

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-factories.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Seed tests or `DatabaseSeeder` with realistic rows instead of hand-built attribute arrays.
- Vary records with **states**, **sequences**, and factory relationships (`has` / `for` / `hasAttached`).
- Recycle a shared parent (same team/airline) across related factories.

Models need `HasFactory`. Mass assignment protection is **disabled** for factory `make` / `create`.

## Core API

| Item | Role |
| --- | --- |
| `php artisan make:factory PostFactory` | Class in `database/factories` |
| `definition(): array` | Default attributes (`fake()` / Faker) |
| `User::factory()->make()` / `create()` | Unsaved / persisted; `count(n)` for many |
| `state(fn (array $attributes) => [...])` | Named or inline attribute overlay |
| `trashed()` | Built-in soft-deleted state |
| `sequence([...], [...])` / `new Sequence` | Alternate attributes per model; `$sequence->index` |
| `has($factory)` / `hasPosts(3)` | Has-many / many-to-many children |
| `for($parent)` / `forUser([...])` | Belongs-to parent |
| `hasAttached($factory, ['active' => true])` | Many-to-many + pivot columns |
| `recycle($model\|$collection)` | Reuse one related model (or random from a set) |
| `afterMaking` / `afterCreating` in `configure()` | Callbacks |
| `#[UseFactory]` / `newFactory()` / `#[UseModel]` | Non-conventional discovery |
| `faker_locale` in `config/app.php` | Faker locale |

Discovery: `Database\Factories\{Model}Factory`. Foreign keys in `definition` may be `User::factory()` (creates the parent).

## Usage

### States and sequences

```php
public function suspended(): Factory
{
    return $this->state(fn (array $attributes) => [
        'account_status' => 'suspended',
    ])->afterCreating(function (User $user) {
        // ...
    });
}

User::factory()->count(5)->suspended()->create();
User::factory()->trashed()->create();

User::factory()->count(10)->state(new Sequence(
    ['admin' => 'Y'],
    ['admin' => 'N'],
))->create();

User::factory()->count(10)->state(new Sequence(
    fn (Sequence $sequence) => ['name' => 'Name '.$sequence->index],
))->create();

User::factory()->count(2)->sequence(
    ['name' => 'First User'],
    ['name' => 'Second User'],
)->create();
```

Override attributes on `make` / `create` or `state([...])`. Only listed keys change.

### Relationships

```php
User::factory()->has(Post::factory()->count(3))->create();
User::factory()->hasPosts(3, ['published' => false])->create();
User::factory()->has(
    Post::factory()->count(3)->state(fn (array $a, User $user) => [
        'user_type' => $user->type,
    ]),
)->create();

Post::factory()->count(3)->for($user)->create();
Post::factory()->count(3)->forUser(['name' => 'Jessica Archer'])->create();

User::factory()->hasAttached(Role::factory()->count(3), ['active' => true])->create();
User::factory()->count(3)->hasAttached($roles, ['active' => true])->create();
```

Magic `hasPosts` / `forUser` / `hasRoles` use the relation method name. **`morphTo` cannot use magic methods** — `for(Post::factory(), 'commentable')`. Morph many works like has-many (`hasComments(3)`). Morph many-to-many uses `hasAttached` / `hasTags`.

Inside `definition`, inverse FKs:

```php
return [
    'user_id' => User::factory(),
    'user_type' => fn (array $attributes) => User::find($attributes['user_id'])->type,
];
```

`recycle(Airline::factory()->create())` so ticket and flight share one airline. A collection argument picks a random model of that type.

`configure()` registers `afterMaking` / `afterCreating` for every use; states may add their own.

## Tips and tricks

- `make()` for unit tests that should not hit the database; `create()` for persistence / relations.
- Closures in `has` / `state` receive the parent model when you need its attributes.
- `recycle` when several relations must point at the same User/Team.
- `count` + `sequence` for alternating flags without writing a loop.

## Pitfalls

- Factory `create` bypasses mass assignment — still never pass raw request input into factories.
- `morphTo` requires explicit `for($factory, 'relationName')`.
- Magic `hasX` assumes a relation method `x` (pluralization conventions).
- Attribute closures in `definition` run after other attributes are evaluated — use them for derived columns.
- `trashed()` only applies if the model uses `SoftDeletes`.

## Short examples

```php
$user = User::factory()
    ->suspended()
    ->hasPosts(3)
    ->hasAttached(Role::factory()->count(2), ['active' => true])
    ->create();

$comments = Comment::factory()->count(3)->for(
    Post::factory(),
    'commentable',
)->create();

Ticket::factory()->recycle($airline)->create();
```
