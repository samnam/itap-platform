# Eloquent: Relationships

Source: https://laravel.com/docs/master/eloquent-relationships

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent-relationships.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Declare associations as methods that return relation objects (also query builders).
- Stop N+1 queries with `with` / `load` / `preventLazyLoading`.
- Count or aggregate related rows without loading them (`withCount`, `withExists`, `withSum`, …).
- Work with pivot rows, morphs, or write related models via `save` / `create` / `attach` / `sync`.

## Core API

| Type | Define | Inverse / notes |
| --- | --- | --- |
| One-to-one | `hasOne(Phone::class, $fk, $local)` | `belongsTo(User::class, $fk, $owner)` |
| One-to-many | `hasMany(Comment::class)` | `belongsTo(Post::class)` |
| Has one of many | `hasOne(Order::class)->latestOfMany()` / `oldestOfMany()` / `ofMany('price', 'max')` | `HasMany::one()` converts many → one |
| Has one / many through | `hasOneThrough(Owner::class, Car::class)` / `hasManyThrough` | Fluent: `through('cars')->has('owner')` |
| Many-to-many | `belongsToMany(Role::class, 'role_user', 'user_id', 'role_id')` | Pivot table `role_user` (alpha names) |
| Morph one / many | `morphOne` / `morphMany(Image::class, 'imageable')` | Child: `morphTo()` |
| Morph one of many | `morphOne(...)->latestOfMany()` | Same `ofMany` helpers |
| Morph many-to-many | `morphToMany(Tag::class, 'taggable')` | Inverse: `morphedByMany(Post::class, 'taggable')` |

Query: `whereHas` / `whereDoesntHave` / `has` / `doesntHave` / `withWhereHas` / `whereBelongsTo` / `whereHasMorph`. Write: `save` / `create` / `associate` / `dissociate` / `attach` / `detach` / `sync` / `syncWithoutDetaching` / `toggle` / `updateExistingPivot`. Load: `with` / `load` / `loadMissing` / `without` / `withOnly`.

## Usage

### Dynamic property vs method

`$user->posts` loads/returns models. `$user->posts()->where('active', 1)->get()` is a query builder. Default FKs: parent snake name + `_id`. Extra args override FK / local / owner keys. `belongsTo` default FK is `{method}_id`.

```php
public function phone(): HasOne { return $this->hasOne(Phone::class); }
public function comments(): HasMany { return $this->hasMany(Comment::class)->chaperone(); }
public function post(): BelongsTo { return $this->belongsTo(Post::class)->withDefault(['name' => 'Guest Author']); }
public function latestOrder(): HasOne { return $this->hasOne(Order::class)->latestOfMany(); }
public function largestOrder(): HasOne { return $this->orders()->one()->ofMany('price', 'max'); }
public function carOwner(): HasOneThrough { return $this->hasOneThrough(Owner::class, Car::class); }
public function deployments(): HasManyThrough { return $this->through('environments')->has('deployments'); }
```

`withDefault([...])` / closure applies to `belongsTo`, `hasOne`, `hasOneThrough`, `morphOne`. `whereBelongsTo($user)` / `whereBelongsTo($users, 'author')`. `chaperone()` hydrates the parent on children (eager-loaded comments still N+1 on `$comment->post` without it). Advanced `ofMany(['published_at' => 'max', 'id' => 'max'], fn (Builder $q) => …)`. PostgreSQL cannot use one-of-many `MAX` on UUID columns. Through keys: intermediate FK, final FK, local key, intermediate local key (or reuse existing relations via `through`).

### Many-to-many and pivot

Default extra pivot columns are **not** selected. `withPivot('active', 'created_by')`, `withTimestamps()` (needs both timestamp columns), `as('subscription')` renames `pivot`. Filter: `wherePivot` / `wherePivotIn` / `wherePivotBetween` / `wherePivotNull`. `wherePivot` does **not** set the value on create — use `withPivotValue('approved', 1)`. Order: `orderByPivotDesc('created_at')`. Custom pivot: `using(RoleUser::class)` extending `Pivot` (morph: `MorphPivot`). Pivot models **cannot** use `SoftDeletes`. Auto-increment pivot PK: `#[Table(incrementing: true)]`.

```php
return $this->belongsToMany(Role::class)
    ->withPivot('active')
    ->withTimestamps();

$user->roles()->attach($id, ['expires' => $expires]);
$user->roles()->attach([1 => ['expires' => $expires], 2 => ['expires' => $expires]]);
$user->roles()->detach($id); // or detach() all
$user->roles()->sync([1 => ['expires' => true], 2, 3]);
$user->roles()->syncWithPivotValues([1, 2, 3], ['active' => true]);
$user->roles()->syncWithoutDetaching([1, 2, 3]);
$user->roles()->toggle([1, 2, 3]);
$user->roles()->updateExistingPivot($roleId, ['active' => false]);
```

### Morphs

Child table: `{name}_id` + `{name}_type` (FQCN by default). `Image::morphTo()` / `Post::morphOne(Image::class, 'imageable')` / `morphMany(Comment::class, 'commentable')`. Custom columns: `morphTo(__FUNCTION__, 'imageable_type', 'imageable_id')`. Many-to-many: `morphToMany(Tag::class, 'taggable')` on Post/Video; `morphedByMany(Post::class, 'taggable')` on Tag. Morph one-of-many: `morphOne(Image::class, 'imageable')->latestOfMany()`. `morphMany` also supports `chaperone()`.

Map aliases with `Relation::enforceMorphMap(['post' => Post::class])` in a provider — existing FQCN rows must be migrated. Runtime: `$post->getMorphClass()`, `Relation::getMorphedModel($alias)`. Nested morph eager load:

```php
ActivityFeed::with(['parentable' => function (MorphTo $morphTo) {
    $morphTo->morphWith([
        Event::class => ['calendar'],
        Post::class => ['author'],
    ]);
}])->get();

$comments = Comment::with(['commentable' => function (MorphTo $morphTo) {
    $morphTo->constrain([
        Post::class => fn ($q) => $q->whereNull('hidden_at'),
        Video::class => fn ($q) => $q->where('type', 'educational'),
    ]);
}])->get();
```

After load: `loadMorph('parentable', [Event::class => ['calendar'], …])`. Existence: `whereHasMorph('commentable', [Post::class, Video::class], fn …)` (`*` = all types; closure gets `$type`). `whereMorphedTo` / `whereNotMorphedTo`. Packages: `resolveRelationUsing` (always pass explicit keys).

### Scoped relations and `withAttributes`

A constrained relation like `featuredPosts()` will not set `featured` on `create` unless you `withAttributes(['featured' => true])` (also adds `where`s; `asConditions: false` skips them).

### Existence, counts, aggregates

```php
Post::has('comments')->get();
Post::whereHas('comments', fn (Builder $q) => $q->where('content', 'like', 'code%'))->get();
Post::doesntHave('comments')->get();

$posts = Post::withCount(['comments' => fn (Builder $q) => $q->where('ok', true)])->get();
$posts[0]->comments_count;

Post::withMax('comments', 'votes')->withExists('comments')->get();
```

`withCount` **after** `select`, not before. Aliases: `'comments as pending_comments_count' => fn …`. Also `withMin` / `withMax` / `withAvg` / `withSum` / `withExists`. After retrieve: `loadCount` / `loadSum` / …. Morph counts: `morphTo->morphWithCount([...])`. Attribute names: `{relation}_count`, `{relation}_{fn}_{column}`.

### Eager loading (N+1)

Lazy load: 1 + N queries. `Book::with('author')->get()` is 2 queries. Multiple: `with(['author', 'publisher'])`. Nested: `with('author.contacts')` or nested arrays. Column subset: `with('author:id,name,book_id')` — **always include `id` and FKs**. Default load: `$with = ['author']`; skip with `without` / replace with `withOnly`. Constrain:

```php
User::with(['posts' => fn ($q) => $q->where('title', 'like', '%code%')])->get();
User::withWhereHas('posts', fn ($q) => $q->where('featured', true))->get();
```

Lazy eager: `$books->load('author')` / `loadMissing`. Automatic eager loading (`Model::automaticallyEagerLoadRelationships()`) is **beta** (may change on patches); per collection: `withRelationshipAutoloading()`. Prevent N+1 in non-prod:

```php
Model::preventLazyLoading(! $this->app->isProduction());
```

Throws `LazyLoadingViolationException`. Customize with `handleLazyLoadingViolationUsing`.

### Inserting related models

`save` / `saveMany` take model instances; `create` / `createMany` take arrays (mass assignment applies). They do not add to an already-loaded relation — `refresh()` if you will read it. `push()` saves the model and nested loaded relations (`pushQuietly` skips events). Belongs-to: `associate` / `dissociate` then `save()`. `#[Touches(['post'])]` bumps parent `updated_at` **only** when the child is `save()`d.

## Tips and tricks

- Chain query builder methods on the relation **method**, not the dynamic property.
- Convert `HasMany` → `HasOne` with `orders()->one()->ofMany('price', 'max')`.
- `throughEnvironments()->hasDeployments()` reuses existing relation keys.
- Morph maps keep `*_type` stable across model renames.
- `chaperone()` when you will walk parent ← child after eager loading children.

## Pitfalls

- Accessing `$model->relation` in a loop without `with` is N+1. Enable `preventLazyLoading` locally.
- Eager-loaded children do **not** automatically have the parent set unless `chaperone()`.
- Column-limited `with('rel:id,name')` without the FK returns empty relations.
- Pivot extra columns are invisible until `withPivot`. `wherePivot` ≠ create-time defaults.
- Pivot + `SoftDeletes` is unsupported; promote the pivot to a real model.
- Mass morph type FQCNs break if you add `enforceMorphMap` without converting rows.
- Parent timestamps via `Touches` do not update on query `update()`.
- Automatic relationship autoloading is beta.

## Short examples

```php
public function comments(): HasMany
{
    return $this->hasMany(Comment::class)->chaperone();
}

public function latestOrder(): HasOne
{
    return $this->orders()->one()->latestOfMany();
}

public function imageable(): MorphTo
{
    return $this->morphTo();
}

public function tags(): MorphToMany
{
    return $this->morphToMany(Tag::class, 'taggable');
}

$posts = Post::with(['comments.author'])
    ->withCount('comments')
    ->whereHas('author', fn ($q) => $q->where('active', 1))
    ->get();
```
