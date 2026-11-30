# Eloquent: Getting Started

Source: https://laravel.com/docs/master/eloquent

Raw: https://raw.githubusercontent.com/laravel/docs/master/eloquent.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Map a table to an Eloquent model and query it as a fluent query builder.
- Insert, update, upsert, or delete rows through the model (not raw SQL).
- Restrict mass assignment (`Fillable` / `Guarded` / `Unguarded`).
- Reuse query constraints (global / local scopes) or hook lifecycle events (observers).
- Soft-delete, prune, replicate, or stream large result sets (`chunk` / `lazy` / `cursor`).

## Core API

| Item | Role |
| --- | --- |
| `php artisan make:model Flight -mfsc` / `-a` / `-p` | Generate model (+ migration, factory, seeder, controller, policy, pivot) |
| `php artisan model:show Flight` | Inspect attributes and relations |
| `#[Table('my_flights', key: 'flight_id', keyType: 'string', incrementing: false, timestamps: false, dateFormat: 'U')]` | Table, PK, timestamps, storage date format |
| `#[Connection('mysql')]` | Non-default connection |
| `HasUuids` / `HasUlids` | Ordered UUID / 26-char ULID keys |
| `#[Fillable([...])]` / `Guarded` / `#[Unguarded]` | Mass assignment allow list, deny list, or all attributes |
| `create` / `fill` / `save` / `update` / `upsert` / `updateOrCreate` | Persist |
| `all` / `get` / `find` / `findOrFail` / `firstOrFail` / `firstOrCreate` / `firstOrNew` | Retrieve |
| `delete` / `destroy` / `forceDestroy` | Delete (destroy loads models so events fire) |
| `SoftDeletes` + `withTrashed` / `onlyTrashed` / `restore` / `forceDelete` | Soft deletes |
| `Prunable` / `MassPrunable` + `model:prune` | Scheduled cleanup |
| `#[ScopedBy]` / `#[Scope]` / `withoutGlobalScope` | Global and local scopes |
| `#[ObservedBy]` / `Model::observe` / `withoutEvents` / `saveQuietly` | Events and observers |
| `preventLazyLoading` / `preventSilentlyDiscardingAttributes` | Strictness in `AppServiceProvider` |

## Usage

### Conventions

Class `Flight` → table `flights` (snake plural); `AirTrafficController` → `air_traffic_controllers`. PK `id` (integer, incrementing). Override with `#[Table('my_flights', key: 'flight_id')]`. Non-incrementing string keys: `#[Table(key: 'uuid', keyType: 'string', incrementing: false)]`. Composite PKs are **not** supported; add unique indexes instead. Default attributes go in `$attributes` as **raw storable** values (`'options' => '[]'`). `CREATED_AT` / `UPDATED_AT` constants rename timestamp columns. `#[Table(timestamps: false)]` disables them. `Model::withoutTimestamps(fn () => $post->increment('reads'))` skips touching `updated_at`.

`HasUuids` generates ordered UUIDs (better indexes). Override `newUniqueId()` / `uniqueIds()` (multiple UUID columns). `HasUlids` stores 26-character sortable IDs. Both need a matching `uuid` / `ulid` column.

### Mass assignment

`create` / `fill` / `update` require `Fillable` or `Guarded` because models are guarded by default. A request field like `is_admin` passed into `create` is the classic mass-assignment hole.

```php
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name'])]
class Flight extends Model {}

Flight::create(['name' => 'London to Paris']);
$flight->fill(['name' => 'Amsterdam to Frankfurt']);
```

JSON paths must be listed on `Fillable` (`'options->enabled'`). Nested JSON updates are **not** supported with `Guarded`. `#[Unguarded]` makes every attribute mass assignable — hand-craft arrays passed to `fill` / `create` / `update`. Unfillable keys are **silently discarded** unless `Model::preventSilentlyDiscardingAttributes($this->app->isLocal())`.

### Retrieve, write, delete

Eloquent models are query builders (`where`, `orderBy`, `limit`, `count` / `max` / other aggregates). `all()` vs constrained `get()`. `fresh()` returns a new instance; `refresh()` rehydrates this one (and loaded relations). `find($id)` / `first()` / `firstWhere`. `findOr` / `firstOr` run a closure if missing. `findOrFail` / `firstOrFail` throw `ModelNotFoundException` (404 if uncaught). `firstOrCreate($search, $extra)` persists; `firstOrNew` does not. `updateOrCreate` always persists; `wasRecentlyCreated` is true when it inserted.

`save()` on a new model inserts (timestamps set automatically); on an existing model updates. Mass `Flight::where(...)->update(['delayed' => 1])` returns affected rows. `isDirty` / `isClean` (since retrieve), `wasChanged` / `getChanges` / `getPrevious` (since last save), `getOriginal`.

Mass `update([...])` and query `delete()` **do not** fire `saving` / `saved` / `updating` / `updated` / `deleting` / `deleted` because models are never retrieved. `destroy($ids)` **does** load each model so delete events fire.

```php
Flight::upsert(
    [['departure' => 'Oakland', 'destination' => 'San Diego', 'price' => 99]],
    uniqueBy: ['departure', 'destination'],
    update: ['price'],
);
```

`upsert` unique columns need a primary/unique index (except SQL Server). MariaDB/MySQL ignore `uniqueBy` and use the table’s unique indexes.

### Large sets

`all()` / `get()` on tens of thousands of rows can OOM.

```php
Flight::chunk(200, function (Collection $flights) { /* ... */ });
Flight::where(fn ($q) => $q->where('delayed', true)->orWhere('cancelled', true))
    ->chunkById(200, fn (Collection $flights) => $flights->each->update(['departed' => false]), column: 'id');
foreach (Flight::lazy() as $flight) { /* ... */ }
foreach (Flight::where('destination', 'Zurich')->cursor() as $flight) { /* ... */ }
```

Updating the same column you filter on: `chunkById` / `lazyById` (also `lazyByIdDesc`). Group your own `where`s in a closure because those methods add their own. `cursor()` is one query, hydrates one model at a time, **cannot eager load**; PDO still buffers rows — prefer `lazy` for huge tables. Subquery `addSelect` / `orderByDesc` pull “latest related” in one query.

### Soft deletes, prune, replicate

`use SoftDeletes` + `$table->softDeletes()` (`deleted_at` is cast to Carbon). `delete()` sets `deleted_at`; queries exclude trashed rows. `trashed()`, `restore()`, `forceDelete()` / `forceDestroy($id)`, `withTrashed()`, `onlyTrashed()`. Works on relations (`$flight->history()->withTrashed()->get()`). Mass `restore()` / query `delete()` skip events. `Flight::query()->delete()` truncates via query (no events).

`Prunable` + `prunable(): Builder` + `Schedule::command('model:prune')->daily()`. Optional `pruning()` hook (delete files). `--model` / `--except` / `--pretend`. Matching soft-deleted rows are **force-deleted**. `MassPrunable` mass-deletes (no `pruning`, no events). `replicate(['last_flown'])` copies into an unsaved model, optionally excluding attributes.

### Scopes

Global (`make:scope AncientScope`): `apply(Builder, Model)` then `#[ScopedBy([AncientScope::class])]` or `static::addGlobalScope(new AncientScope)` / named closure in `booted`. If the scope adds select columns, use `addSelect`. Remove: `withoutGlobalScope(AncientScope::class)` / `'ancient'` / `withoutGlobalScopes()` / `withoutGlobalScopesExcept([...])`. Soft deletes are a global scope.

Local: `#[Scope] protected function popular(Builder $query): void` (return the builder or `void`). `User::popular()->active()`. Parameters after `$query`: `ofType('admin')`. Combine with `orWhere(fn (Builder $q) => $q->active())` or `orWhere->active()`. Pending attributes: `withAttributes(['hidden' => true])` on a scope or relation both constrains the query and fills those attributes on `create` (`asConditions: false` to skip the `where`).

### Events and observers

Lifecycle: `retrieved`, `creating`, `created`, `updating`, `updated`, `saving`, `saved`, `deleting`, `deleted`, `trashed`, `forceDeleting`, `forceDeleted`, `restoring`, `restored`, `replicating`. `-ing` before persist, `-ed` after. `saving`/`saved` fire on create **and** update. Closures in `booted` (`static::created(...)`; wrap with `queueable()` to queue). Map to event classes via `$dispatchesEvents`. Observer: `make:observer UserObserver --model=User`, then `#[ObservedBy([UserObserver::class])]` or `User::observe(UserObserver::class)` in a provider. Observer methods: `created` / `updated` / `deleted` / `restored` / `forceDeleted` (and the rest of the lifecycle). `ShouldHandleEventsAfterCommit` waits for the DB transaction (runs immediately if none). `withoutEvents(fn () => …)`, `saveQuietly()`, `deleteQuietly()`, `forceDeleteQuietly()`, `restoreQuietly()`.

### Strictness

```php
Model::preventLazyLoading(! $this->app->isProduction());
Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
```

## Tips and tricks

- Combine `make:model` flags: `-mfsc`, `--all` / `-a`, `--pivot` / `-p`.
- `firstOrCreate` merges search + extra attributes; `firstOrNew` does not persist.
- Compare models with `is` / `isNot` (PK + table + connection), including on `belongsTo` / `hasOne` / `morphTo` / `morphOne` without loading.
- Subquery `addSelect` / `orderByDesc` for “latest related” in one query.
- Queue model listeners with `queueable(function (User $user) { … })`.

## Pitfalls

- Mass assignment: missing `Fillable` / `Guarded` blocks `create`; extra request keys can escalate privileges if unguarded.
- Silent discard of unfillable attributes hides bugs in production; enable `preventSilentlyDiscardingAttributes` locally.
- Mass `update` / `delete` skip model events. `destroy` is the event-safe bulk delete.
- `chunk` while updating the chunked column skips/duplicates rows — use `chunkById`.
- `cursor()` cannot eager load and can still OOM via PDO buffering.
- Soft-deleted models matching `prunable()` are permanently `forceDelete`d.
- Global scopes apply to **every** query, including relation queries, until removed.

## Short examples

```php
#[Fillable(['name'])]
#[ObservedBy([FlightObserver::class])]
#[ScopedBy([ActiveScope::class])]
class Flight extends Model
{
    use SoftDeletes;

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', 1);
    }
}

$flight = Flight::active()->firstOrCreate(
    ['name' => 'London to Paris'],
    ['delayed' => 1],
);

$flight = Flight::updateOrCreate(
    ['departure' => 'Oakland', 'destination' => 'San Diego'],
    ['price' => 99],
);
$flight->wasRecentlyCreated;
$flight->is($other); // PK + table + connection
```
