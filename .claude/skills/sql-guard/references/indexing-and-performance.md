# Indexing and query performance

Use when adding, changing or reviewing an index, when a query is slow, and when
writing a query against a table that will grow. This file covers B-tree indexes,
the default in all three engines. Other index types, plan syntax and engine limits
are in [postgresql.md](postgresql.md), [mysql.md](mysql.md) and
[sqlite.md](sqlite.md).

Sections: [the model](#the-model) · [workflow](#workflow) ·
[column order](#column-order) · [predicates that defeat an index](#predicates-that-defeat-an-index) ·
[partial and expression indexes](#partial-and-expression-indexes) ·
[joins](#joins) · [sorting and grouping](#sorting-and-grouping) ·
[top-N and pagination](#top-n-and-pagination) · [covering indexes](#covering-indexes) ·
[the cost of an index](#the-cost-of-an-index) · [reading a plan](#reading-a-plan)

## Contents

- The model
- Workflow
- Column order
- Predicates that defeat an index
- Partial and expression indexes
- Joins
- Sorting and grouping
- Top-N and pagination
- Covering indexes
- The cost of an index
- Reading a plan

## The model

An index is a sorted copy of some columns plus a pointer to each row. A lookup has
three steps:

1. **Tree traversal** to the first matching entry. Bounded by tree depth (4-5
   levels for millions of rows). Never the slow part.
2. **Leaf scan** along the sorted entries until the stop condition.
3. **Row fetch** from the table for each entry that survives, usually one random
   read each.

Steps 2 and 3 are unbounded, and they are what makes an "indexed" query slow.
Conditions therefore fall into three kinds:

- **Access predicate**: sets where the leaf scan starts and stops. This is the
  only kind that narrows the work.
- **Index filter**: tested on each scanned entry, on a column that is in the index
  but cannot bound the scan. Saves row fetches, not scanning.
- **Table filter**: on a column outside the index; the row is fetched first, then
  rejected.

Response time follows the number of entries scanned and rows fetched, not the
number of rows returned. A plan that "uses an index" proves nothing until you know
which conditions are access predicates. Filters look free on development data and
grow with the table.

A multi-column index is sorted by the first column, then the second within equal
first values, like a phone book. It is one sorted list, so only one range can
bound the scan. Rebuilding an index does not fix a slow query.

## Workflow

For "make this faster" and for any new index:

1. **Get the real statement and its parameters** (ORM log, slow query log,
   statement statistics). Rank by total time: a cheap query run constantly can
   outweigh a slow rare one.
2. **Read the plan** on data of production size and shape. Compare estimated rows
   with actual rows per step; a large gap means stale or missing statistics.
3. **Find the waste**: a full scan for a few rows, a wide scan followed by a
   filter, a sort before a `LIMIT`, a loop of per-row lookups.
4. **Fix in this order**: rewrite the predicate so an existing index applies;
   extend or reorder an existing index; add a new index; change the query shape;
   denormalize. Stop at the first that works.
5. **Re-read the plan and measure again.** Then check the other queries on that
   table: a changed index can change their plans too.
6. **Write down which query the index serves** (in the migration or a comment).
   An index nobody can name a query for is a candidate for removal.

Judge by percentiles (p95, p99) measured at the client, under concurrent load. A
fast run on a laptop with a thousandth of the rows says nothing. Bigger hardware
raises throughput; it does not make one badly indexed query fast.

## Column order

1. **Columns a query filters on by themselves must lead.** An index on `(a, b)`
   serves `a` and `a, b`; it does not serve `b` alone.
2. **Equality columns first, then the one range column.** For
   `WHERE tenant_id = ? AND created_at >= ? AND created_at < ?` use
   `(tenant_id, created_at)`. With `(created_at, tenant_id)` the scan covers the
   date range of every tenant and `tenant_id` is only a filter.
3. **Then the sort column**, if the same index should deliver `ORDER BY` order
   (below).
4. **Not by selectivity.** "Most selective column first" is a myth; what matters
   is which conditions become access predicates. It decides only between two
   range columns, where one must be a filter anyway.
5. **One index for several queries.** `(club_id, member_id)` serves lookups by
   club and by the pair. An index whose columns are a prefix of another index is
   redundant: drop it.
6. **One multi-column index beats several single-column ones** for a query that
   filters on several columns. Engines can combine indexes, but that is two scans
   plus a merge, used as a fallback.

To picture an index, imagine `SELECT <index columns> FROM t ORDER BY <index
columns>` and ask whether the rows the query wants sit next to each other.

## Predicates that defeat an index

| Written as | Problem | Write instead |
| --- | --- | --- |
| `WHERE LOWER(email) = ?`, `DATE(created_at) = ?`, `YEAR(d) = 2026` | A function on the column hides it | Compare the bare column (`created_at >= ? AND created_at < ?`), or index that exact expression |
| `WHERE price * 2 > ?` | Arithmetic on the column | `price > ? / 2` |
| `WHERE account_no = 42` on a text column | The column is converted per row; the index is lost | Compare with the column's own type; store numbers as numbers |
| `WHERE a.code = b.code` with different types or collations | Same implicit conversion, inside a join | Give both columns the same type and collation |
| `LIKE '%term'`, `LIKE '%term%'` | Only the part before the first wildcard bounds the scan | Prefix pattern, full-text or trigram index, or another access condition |
| `(col = :p OR :p IS NULL)` for optional filters | One plan must cover "filter off", so it scans | Build the `WHERE` from only the active filters, each with a bind parameter |
| `WHERE a = ? OR b = ?` | One index serves one side | `UNION` of two indexed queries, or accept an index merge after checking the plan |
| `WHERE status <> 'done'`, `NOT IN (...)` | Negation is a wide range | State the wanted values positively; consider a partial index |
| `WHERE col_a \|\| col_b = ?`, date column + time column | Search on derived data | Store one column, or add a redundant condition on the leading column |

A function on the **constant** side is fine: it runs once.

Bind parameters and skew: with a bound value the optimizer plans without seeing
it, which is right almost always. For the few columns with extreme skew (a status
where 1% of rows are open), a literal from a fixed set in code, or a partial
index, lets the plan fit the rare value. Never build that literal from input.

## Partial and expression indexes

- **Partial index**: index only the rows a query targets. For a queue,
  `CREATE INDEX ON jobs (run_at) WHERE state = 'queued'` stays small while the
  table grows. The query must repeat the index's `WHERE` condition. Also the tool
  for "unique among active rows". PostgreSQL and SQLite have them; MySQL does not
  (see [mysql.md](mysql.md) for the workaround).
- **Expression index**: `CREATE INDEX ON customers (LOWER(email))`. The query must
  use the same expression, character for character. Pick one form
  (`LOWER` or `UPPER`) for the whole codebase.
- **Only deterministic expressions.** An expression that reads the clock, a random
  value or a session setting is evaluated when the row is written and never
  again; the index silently goes stale. Index the stored column and express "age"
  as a range on the birth date.

## Joins

- **Nested loops** runs the inner lookup once per outer row: index the inner
  table's join column. This is why referencing (foreign key) columns need an
  index, and it is the plan small result sets get.
- **Hash join** builds a hash table from one side: indexes on the join columns are
  not used. Index each table's own filter conditions, and select fewer columns so
  the hash table fits in memory.
- **Merge join** needs both sides sorted; an index that delivers the order makes
  it cheap.
- A query per row in application code is a nested loops join with a network round
  trip per iteration. Join in the database ([data-access.md](data-access.md#n1-queries)).

## Sorting and grouping

- **An index can deliver sorted rows with no sort step** when the scanned range is
  already in the requested order: equality on the leading columns, then the
  `ORDER BY` columns. `WHERE tenant_id = ? ORDER BY created_at` wants
  `(tenant_id, created_at)`. A range on a leading column breaks this.
- An index reads forwards or backwards, so all-`ASC` and all-`DESC` are both
  served. **Mixed directions** (`ORDER BY a ASC, b DESC`) need an index declared
  that way.
- A sort must read all its input before returning the first row. An index-ordered
  scan returns rows as it goes, which is what lets `LIMIT` stop early.
- `GROUP BY` can reuse index order the same way and then stop early for a top-N.

## Top-N and pagination

- **State the limit in SQL and index the order.** With `ORDER BY created_at DESC
  LIMIT 10` and an index in that order, the scan stops after 10 rows whatever the
  table size. Without the index the whole match set is sorted first.
- **Keyset pagination.** Remember the sort key of the last row and continue after
  it:
  ```sql
  -- index: (created_at, id)
  SELECT id, title, created_at FROM posts
  WHERE (created_at, id) < (:last_created_at, :last_id)
  ORDER BY created_at DESC, id DESC
  LIMIT 20;
  ```
  The condition is an access predicate, so cost does not grow with page depth and
  rows inserted meanwhile do not shift pages. It cannot jump to page 57; offer
  next/previous or infinite scroll.
- **`OFFSET n` reads and discards `n` rows** every time. Acceptable for small,
  bounded lists and admin screens; not for feeds, exports or APIs over growing
  tables.
- **The order must be unique**: append the primary key as the last sort column and
  compare on all columns together. Otherwise rows with equal values are skipped or
  repeated.
- **Row-value comparison support differs.** PostgreSQL and SQLite use
  `(a, b) < (?, ?)` as an access predicate. Where the engine does not, write
  `a <= :a AND (a < :a OR b < :b)`: the first part bounds the scan. The intuitive
  `a < :a OR (a = :a AND b < :b)` alone is often treated as a filter.
- A total count for "page 1 of N" is a second full query. Ask whether the product
  needs it; an estimate or "more results" often does.

## Covering indexes

When an index holds every column a statement mentions (in `SELECT`, `WHERE`,
`ORDER BY`, everywhere), the row fetch disappears. Worth it for queries that read
many rows and few columns, typically aggregates:

```sql
CREATE INDEX invoices_cust_amount ON invoices (customer_id, amount);
SELECT SUM(amount) FROM invoices WHERE customer_id = ?;
```

- Index for `WHERE` first; add covering columns only when the row fetch is the
  measured bottleneck. Little gain for a few rows.
- **Fragile**: one more column in the query brings the row fetch back, and the
  query gets slower while returning less. Note in the migration that the index is
  meant to cover, and re-check the plan when the query changes.
- `SELECT *` and ORM whole-entity loads rule it out.
- Extend an existing index with a filter column before creating a new index for
  it: `(club_id, last_name)` lets `last_name LIKE '%sen%'` be tested during the
  scan, so only matching rows are fetched.

## The cost of an index

- Every `INSERT` and `DELETE` maintains every index; an `UPDATE` maintains each
  index that contains a changed column. The count of indexes is a direct
  multiplier on write cost, plus storage and cache memory.
- **No index per column "to be safe"**, no index that repeats the primary key or
  a unique constraint's own index, no index that is a prefix of another.
- **Update only the columns that changed.** An ORM that writes every column on
  save touches every index; turn on its partial-update mode where it matters.
- `UPDATE` and `DELETE` find their rows like a `SELECT`: index their `WHERE` and
  read their plans too. A recurring cleanup that filters on an unindexed column
  scans the table every run.
- Low-selectivity columns alone (a boolean, a status with three values) rarely
  deserve an index; combine them with a selective column or use a partial index.
- Find unused and duplicate indexes from the engine's statistics before adding
  more. Drop them through a migration, after checking replicas and rare jobs
  (month-end reports) that may be the only users.
- For a large one-off load it can pay to create indexes after loading.

## Reading a plan

Get the plan with the real parameter values, on realistic data. `EXPLAIN` alone
shows the estimate; the analyzing forms **execute the statement**, so wrap a
write in a transaction and roll it back.

| | PostgreSQL | MySQL | SQLite |
| --- | --- | --- | --- |
| Estimated plan | `EXPLAIN` | `EXPLAIN`, `EXPLAIN FORMAT=TREE` | `EXPLAIN QUERY PLAN` |
| Measured plan | `EXPLAIN (ANALYZE, BUFFERS)` | `EXPLAIN ANALYZE` | none; time the statement |
| Full table scan | `Seq Scan` | `type: ALL` | `SCAN t` |
| Index lookup | `Index Scan`, `Bitmap Heap Scan` | `type: const, eq_ref, ref, range` | `SEARCH t USING INDEX` |
| Full index scan | `Index Scan` with no `Index Cond` | `type: index` | `SCAN t USING INDEX` |
| No row fetch | `Index Only Scan` | `Extra: Using index` | `USING COVERING INDEX` |
| Rows rejected after fetch | `Filter`, `Rows Removed by Filter` | `Extra: Using where`, low `filtered` | not shown |
| Sort step | `Sort` | `Extra: Using filesort` | `USE TEMP B-TREE FOR ORDER BY` |
| Temporary result | `HashAggregate`, `Materialize` | `Extra: Using temporary` | `USE TEMP B-TREE FOR GROUP BY/DISTINCT` |

What to look for:

- A full scan on a large table for a query that returns few rows.
- An index step whose row count is far above the final row count: the access
  predicate is too wide and a filter does the real work.
- A sort or temporary step under a `LIMIT`.
- A nested loop whose inner side is a scan.
- Estimated rows far from actual rows: refresh statistics before changing
  anything else.
- A full **index** scan (`type: index`, `SCAN ... USING INDEX`) is still a full
  scan.

Sources: Winand, *SQL Performance Explained* (use-the-index-luke.com), ch. 1-8
and appendix A; Karwin, *SQL Antipatterns* 2nd ed., ch. 13; Kleppmann, *DDIA*,
ch. 1 and 3.
