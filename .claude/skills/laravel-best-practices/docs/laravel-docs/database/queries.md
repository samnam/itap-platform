# Database: Query Builder

Source: [Laravel master — Queries](https://laravel.com/docs/master/queries) · [raw](https://raw.githubusercontent.com/laravel/docs/master/queries.md)

## When to use

Fluent SQL without Eloquent models: reports, ad-hoc joins, bulk upserts, chunked maintenance. PDO bindings protect values. Never let user input name columns (including `orderBy`). Prefer Eloquent when you need models, casts, or relations.

## Core API

Start with `DB::table('users')`. `get()` returns `Illuminate\Support\Collection` of `stdClass`.

### Select / retrieve

| Method | Returns |
| --- | --- |
| `get()` | All matching rows (`Collection` of `stdClass`) |
| `first()` / `firstOrFail()` | One row; fail throws `RecordNotFoundException` → 404 |
| `value($col)` | Single column from first row |
| `find($id)` | Row by `id` |
| `pluck($col, $key?)` | Column list; optional keys |
| `select(...)` / `addSelect` / `distinct` | Column list / aliases (`email as user_email`) |
| `selectRaw($sql, $bindings)` | Raw select with bindings |
| `dd` / `dump` / `ddRawSql` / `dumpRawSql` | Debug SQL + bindings |

### Where

| Method | Notes |
| --- | --- |
| `where` / `orWhere` | Col, op, val; omit op for `=`; array of pairs or triples |
| `whereNot` / `orWhereNot` | Negate a grouped constraint |
| `whereAny` / `whereAll` / `whereNone` | Same op/value across many columns |
| `whereIn` / `whereNotIn` | Array or subquery; `whereIntegerInRaw` for huge int lists |
| `whereBetween` / `whereNotBetween` | Inclusive range |
| `whereBetweenColumns` / `whereValueBetween` | Column-vs-columns / value-vs-two-columns |
| `whereNull` / `whereNotNull` | NULL checks |
| `whereDate/Month/Day/Year/Time` | Date parts |
| `wherePast` / `whereFuture` / `whereToday` / `whereNowOrPast` / `whereBeforeToday` / … | Relative dates |
| `whereColumn` | Compare two columns |
| `whereExists` | Closure or query object |
| `whereFullText` | MariaDB / MySQL / PostgreSQL + fulltext index |
| `whereLike` / `whereNotLike` | DB-agnostic LIKE; `caseSensitive: true` (not SQL Server) |
| `where('json->path', $v)` / `whereJsonContains` / `whereJsonLength` / `whereJsonContainsKey` | JSON (MariaDB 10.3+, MySQL 8+, PG 12+, SQL Server 2017+, SQLite 3.39+) |
| `whereVectorSimilarTo` | PostgreSQL + `pgvector`; cosine similarity |
| `when($cond, fn, $else?)` | Conditional clause |

Group `orWhere` in a closure. Always wrap `orWhere` when global scopes exist.

### Join / union

| Method | Notes |
| --- | --- |
| `join` / `leftJoin` / `rightJoin` | Table + columns, or `JoinClause` closure (`on` / `where`) |
| `crossJoin` | Cartesian product |
| `joinSub` / `leftJoinSub` / `rightJoinSub` | Subquery + alias + join closure |
| `joinLateral` / `leftJoinLateral` | PG, MySQL ≥ 8.0.14, SQL Server; conditions in subquery `where` |
| `union` / `unionAll` | Combine queries (`unionAll` keeps duplicates) |

### Aggregate / order / page

| Method | Notes |
| --- | --- |
| `count` / `max` / `min` / `avg` / `sum` | After other clauses |
| `exists` / `doesntExist` | Prefer over `count()` for existence |
| `orderBy` / `orderByDesc` / `latest` / `oldest` / `inRandomOrder` / `reorder` | `latest` defaults to `created_at` |
| `groupBy` / `having` / `havingBetween` / `havingRaw` | Group + filter groups |
| `offset` / `limit` | Skip / take |
| `sharedLock` / `lockForUpdate` | Pessimistic locks; wrap in a transaction |

### Chunk / lazy

| Method | When |
| --- | --- |
| `chunk($n, fn)` | Process `Collection` batches; `return false` to stop |
| `chunkById` | Updating while chunking (paginates on PK) |
| `lazy` / `lazyById` / `lazyByIdDesc` | `LazyCollection` stream |

Group your own `where`s in a closure when using `chunkById` / `lazyById` (they add `where`s).

### Insert / upsert / update / delete

| Method | Notes |
| --- | --- |
| `insert` / `insertOrIgnore` / `insertUsing` / `insertGetId` | Arrays of rows; PG `insertGetId` expects column `id` unless you pass the sequence |
| `upsert($rows, $unique, $update)` | Insert or update; unique cols need a unique/primary index (except SQL Server). MariaDB/MySQL **ignore** `$unique` and use table unique/primary indexes |
| `update` | Returns affected rows |
| `updateOrInsert($match, $values\|fn)` | Find by first array; update or insert merge; closure gets `$exists` |
| `increment` / `decrement` / `incrementEach` | Optional extra columns to set |
| `update(['json->key' => $v])` | JSON set (MariaDB 10.3+, MySQL 5.7+, PG 9.5+) |
| `delete` | Optional `where`; returns affected rows |

Raw helpers (`selectRaw`, `whereRaw`, `orderByRaw`, `groupByRaw`, `DB::raw`) are **not** injection-safe unless you bind.

Reusable pieces: `tap($object)` mutates the builder; `pipe($object)` may return another value (e.g. paginator).

## Usage

Chain constraints, then a terminal (`get`, `first`, `count`, `insert`, …). Logical groups: pass a closure to `where` / `orWhere`. Subquery `where`: closure as value, or column + op + closure.

## Tips and tricks

- `exists()` beats `count()` for “any rows?”.
- `whereIntegerInRaw` for large integer `IN` lists (memory).
- `chunkById` when the callback updates rows.
- Pessimistic locks belong inside `DB::transaction`.
- `Schema::ensureVectorExtensionExists()` before `vector` columns (PostgreSQL).

## Pitfalls

- PDO cannot bind column names — never `orderBy($request->input('col'))`.
- MySQL/MariaDB cast non-numeric strings to `0` in string-vs-int compares (`where('secret', 0)` can match `'aaa'`). Cast types first.
- Updating PK/FK inside `chunk` / `lazy` can skip rows — use `*ById`.
- Lateral joins and `whereFullText` are engine-specific.
- `insertOrIgnore` can bypass MySQL strict mode, not only duplicates.

## Short examples

```php
DB::table('users')->select('name', 'email as user_email')->where('votes', '>', 100)->get();

DB::table('users')
    ->join('contacts', 'users.id', '=', 'contacts.user_id')
    ->leftJoin('posts', 'users.id', '=', 'posts.user_id')
    ->select('users.*', 'contacts.phone')
    ->get();

DB::table('users')->orderBy('id')->chunkById(100, function (Collection $users) {
    foreach ($users as $user) {
        DB::table('users')->where('id', $user->id)->update(['active' => true]);
    }
});

DB::table('flights')->upsert(
    [['departure' => 'Oakland', 'destination' => 'San Diego', 'price' => 99]],
    ['departure', 'destination'],
    ['price']
);
```
