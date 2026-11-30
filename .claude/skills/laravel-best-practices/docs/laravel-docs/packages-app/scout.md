# Laravel Scout

Source: https://laravel.com/docs/master/scout

Raw: https://raw.githubusercontent.com/laravel/docs/master/scout.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Full-text search on Eloquent; observers keep the index in sync.
- **Default pick: `database` driver** (MySQL/PostgreSQL full-text + `LIKE`). No extra service. See also Laravel “search” docs for the wider picture.
- **Algolia / Meilisearch / Typesense** when you need typo-tolerance, facets, or geo at scale.
- **`collection`**: tiny datasets, prototypes, tests (loads all rows, `Str::is` in PHP). Not for large tables; works on SQLite/SQL Server too.

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/scout` |
| Config | `php artisan vendor:publish --provider="Laravel\Scout\ScoutServiceProvider"` → `config/scout.php` |
| Model | `Laravel\Scout\Searchable` |
| Driver | `SCOUT_DRIVER` = `database` (default path), `collection`, `algolia`, `meilisearch`, `typesense` |
| Queue | `'queue' => true` (or connection/queue array) for engines other than database/collection |
| Import | `scout:import "App\Models\Post"`; `scout:queue-import --chunk=500`; `scout:flush` |
| Search | `Model::search('query')->get()` / `raw()` / `paginate()` / `within('index')` |
| Sync | `save`/`create` auto-index; `searchable()` / `unsearchable()` on query, relation, or collection |

Algolia: `algolia/algoliasearch-client-php` + id/secret in config. Meilisearch: `meilisearch/meilisearch-php` + `http-interop/http-factory-guzzle`; `MEILISEARCH_HOST` / `KEY`; SDK version must match the binary. Typesense: `typesense/typesense-php`; `TYPESENSE_API_KEY` / `HOST` / optional port, path, protocol (Sail: Docker hostname).

## Usage (compressed)

```php
class Post extends Model
{
    use Searchable;

    public function toSearchableArray(): array
    {
        return $this->toArray();
    }
}
```

Default indexed payload is `toArray()`. Per-model engine: `searchableUsing()` → `Scout::engine('meilisearch')`. Database strategies:

```php
#[SearchUsingPrefix(['id', 'email'])]
#[SearchUsingFullText(['bio'])]
public function toSearchableArray(): array { /* … */ }
```

Full-text columns need a real full-text index. Third-party index name: `searchableAs()` (ignored on database). Custom key: `getScoutKey` / `getScoutKeyName` (ignored on database).

```php
Order::search('Star Trek')->get();
Order::search('Star Trek')->where('user_id', 1)->get();
Order::search('Star Trek')->whereIn('status', ['open', 'paid'])->get();
Order::search('Star Trek')->query(fn (Builder $q) => $q->with('user'))->get();
```

Meilisearch **where** clauses need filterable attributes configured. Soft deletes: enable in Scout config. `shouldBeSearchable()` applies to save/create/query — **not** to direct `searchable()`, and **not** on the database engine (use where clauses). `makeSearchableUsing` eager-loads before import; `makeAllSearchableUsing` wraps the import query (may not apply when queued — relations not restored on jobs). `searchIndexShouldBeUpdated()` to skip noise updates. `withoutSyncingToSearch(fn () => …)`.

Even with `queue => false`, Algolia/Meilisearch index **asynchronously** on their side.

## Tips and tricks

- Most apps should stay on `database` until they outgrow SQL search.
- Queue Scout jobs (`queue:work redis --queue=scout`) for third-party engines.
- `removeAllFromSearch()` clears one model’s index.

## Pitfalls

- `collection` on a large table (full table scan in PHP).
- Database engine is MySQL/PostgreSQL only.
- Meilisearch `where` without filterable attributes.
- `shouldBeSearchable` ignored on database engine and on explicit `searchable()`.
- Scout upgrade + Meilisearch binary breaking changes.
- Forgetting a queue worker while `queue` is true → stale index.

## Short examples

```ini
SCOUT_DRIVER=database
```

```php
$order->save(); // indexed via observer
Order::where('price', '>', 100)->searchable();
Order::withoutSyncingToSearch(function () { /* batch writes */ });
```
