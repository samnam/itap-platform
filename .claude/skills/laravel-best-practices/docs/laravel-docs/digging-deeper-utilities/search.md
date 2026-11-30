# Search

Source: https://laravel.com/docs/master/search

Raw: https://raw.githubusercontent.com/laravel/docs/master/search.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Keyword relevance on MariaDB / MySQL / PostgreSQL (`whereFullText`) — no extra service.
- Semantic / meaning search with embeddings (`whereVectorSimilarTo`) — PostgreSQL + `pgvector` + Laravel AI SDK.
- Reorder a candidate list with AI (`Reranking` / collection `rerank`).
- Model-synced indexes via [Scout](https://laravel.com/docs/master/scout) (`Searchable`).

Most apps stay on database search. External engines (Algolia, Meilisearch, Typesense) are for typo-tolerance, facets, geo, huge scale.

## Core API

| Technique | API | Needs |
| --- | --- | --- |
| Full-text | `$table->fullText(...)`; `whereFullText` / `orWhereFullText` | MariaDB, MySQL, PostgreSQL |
| Vectors | `$table->vector('embedding', dimensions: 1536)->index()`; `whereVectorSimilarTo` | Postgres + pgvector + AI SDK |
| Embed | `Str::of($text)->toEmbeddings()`; `Embeddings::for([...])->generate()` | AI SDK |
| Rerank | `Reranking::of($docs)->rerank($query)`; `$collection->rerank('body', $q)` | AI SDK |
| Scout | `Article::search('Laravel')->get()` | `Searchable` + engine |

Low-level vectors: `whereVectorDistanceLessThan`, `selectVectorDistance`, `orderByVectorDistance`.

## Usage

Full-text:

```php
Schema::create('articles', function (Blueprint $table) {
    $table->string('title');
    $table->text('body');
    $table->fullText(['title', 'body']);
});
// PostgreSQL language: $table->fullText('body')->language('english');

Article::whereFullText('body', 'web developer')->get();
Article::whereFullText(['title', 'body'], 'web developer')->get();
```

Vectors:

```php
Schema::ensureVectorExtensionExists();
$table->vector('embedding', dimensions: 1536)->index(); // HNSW

// Model: 'embedding' => 'array'

Document::query()
    ->whereVectorSimilarTo('embedding', 'best wineries in Napa Valley', minSimilarity: 0.4)
    ->limit(10)
    ->get();
```

A string query is embedded automatically. `minSimilarity` is `0.0`–`1.0` (1.0 = identical). Results order by cosine similarity.

Rerank + combine:

```php
Article::query()
    ->whereFullText('body', $request->input('query'))
    ->limit(50)
    ->get()
    ->rerank('body', $request->input('query'), limit: 10);

Document::query()
    ->where('team_id', $user->team_id)
    ->whereVectorSimilarTo('embedding', $request->input('query'))
    ->limit(10)
    ->get();
```

Scout database engine: `Searchable`, `toSearchableArray()`, attributes `SearchUsingFullText` / `SearchUsingPrefix` (default is `%like%`). Full-text columns still need a full-text index. Scout DB engine **orders by relevance even on PostgreSQL**.

```php
#[SearchUsingPrefix(['id'])]
#[SearchUsingFullText(['title', 'body'])]
public function toSearchableArray(): array
{
    return ['id' => $this->id, 'title' => $this->title, 'body' => $this->body];
}

$response = Embeddings::for(['Napa Valley has great wine.', 'Laravel is a PHP framework.'])->generate();
```

## Tips and tricks

- `LIKE` has no stemming or rank. Full-text does (`running` ≈ `run`).
- Retrieve-then-rerank: cheap SQL top-N, then AI reorder.
- Combine `whereVectorSimilarTo` with normal `where` (team, status).
- Laravel Cloud Serverless Postgres already has `pgvector`.
- Scout’s API stays the same if you later switch from the database engine to Algolia/Meilisearch.

## Pitfalls

- Full-text **MySQL/MariaDB** auto-orders by rank. **PostgreSQL `whereFullText` filters only** — use Scout’s DB engine for PG ranking.
- Vector search is PostgreSQL-only in these docs, dimensions must match the embedding model (e.g. 1536).
- `SearchUsingFullText` without a matching index will fail or degrade.
- External Scout engines are optional; do not add them for a small catalog.

## Short examples

```php
$response = Reranking::of([
    'Django is a Python web framework.',
    'Laravel is a PHP web application framework.',
])->rerank('PHP frameworks');
$response->first()->document;
```
