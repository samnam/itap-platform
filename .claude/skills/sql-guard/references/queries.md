# Writing queries

Use when writing or reviewing `SELECT`, `INSERT`, `UPDATE`, `DELETE` and the code
that builds them. Whether a query can use an index is in
[indexing-and-performance.md](indexing-and-performance.md); injection is in
[security.md](security.md); races between statements are in
[transactions-and-concurrency.md](transactions-and-concurrency.md).

Sections: [NULL](#null) · [grouping and aggregates](#grouping-and-aggregates) ·
[joins](#joins) · [column lists](#column-lists) · [ranges and time](#ranges-and-time) ·
[ordering and limits](#ordering-and-limits) · [search and random rows](#search-and-random-rows) ·
[writes](#writes) · [shape and readability](#shape-and-readability) ·
[engine differences that change results](#engine-differences-that-change-results)

## Contents

- NULL
- Grouping and aggregates
- Joins
- Column lists
- Ranges and time
- Ordering and limits
- Search and random rows
- Writes
- Shape and readability
- Engine differences that change results

## NULL

SQL logic has three values. `WHERE` keeps a row only when the condition is
**true**; unknown is dropped without an error.

| Expression | Result |
| --- | --- |
| `NULL = NULL`, `NULL <> 1`, `NULL + 1`, `'a' \|\| NULL` | `NULL` |
| `NULL AND TRUE`, `NULL OR FALSE`, `NOT NULL` | `NULL` |
| `NULL AND FALSE` | `FALSE` |
| `NULL OR TRUE` | `TRUE` |

- **Test with `IS NULL` / `IS NOT NULL`.** `= NULL` is never true. A bound
  parameter that may be null needs a null-safe comparison: `IS NOT DISTINCT FROM`
  (PostgreSQL, SQLite 3.39+), `<=>` (MySQL), `IS` (SQLite).
- **`<>` and `NOT (...)` skip NULL rows.** `WHERE assignee_id <> 7` does not
  return unassigned rows. Write `assignee_id IS DISTINCT FROM 7` or add
  `OR assignee_id IS NULL`.
- **`NOT IN` with a NULL in the list returns nothing.** `x NOT IN (SELECT
  nullable_col ...)` is the usual form of this bug. Use `NOT EXISTS`:
  ```sql
  SELECT c.id FROM customers c
  WHERE NOT EXISTS (SELECT 1 FROM orders o WHERE o.customer_id = c.id);
  ```
- **Arithmetic and concatenation with NULL give NULL.** Use `COALESCE(x, 0)` or
  `COALESCE(middle || ' ', '')` where the result must not vanish.
- **Aggregates ignore NULL.** `COUNT(col)` counts non-null values; `COUNT(*)`
  counts rows. `AVG(col)` divides by the non-null count. `SUM` over zero rows is
  `NULL`, not 0.

## Grouping and aggregates

**Single-value rule.** In a `GROUP BY` query the select list holds only grouping
columns, aggregates, and columns functionally dependent on the grouping key (for
example other columns of a table grouped by its primary key). `SELECT device_id,
MAX(seen_at), id ... GROUP BY device_id` does not return the `id` of the latest
row: PostgreSQL and default MySQL reject it; SQLite and MySQL without
`ONLY_FULL_GROUP_BY` return an arbitrary `id`. Never turn that mode off and never
paper over the error with `ANY_VALUE()` unless the column truly has one value per
group.

**Greatest row per group.** Pick one and measure when the table is large:

```sql
-- window function: clearest, works on all three engines
SELECT device_id, seen_at, id FROM (
  SELECT device_id, seen_at, id,
         ROW_NUMBER() OVER (PARTITION BY device_id ORDER BY seen_at DESC, id DESC) AS rn
  FROM events) t
WHERE rn = 1;

-- anti-join: often good with an index on (device_id, seen_at)
SELECT e.* FROM events e
WHERE NOT EXISTS (SELECT 1 FROM events x
                  WHERE x.device_id = e.device_id
                    AND (x.seen_at, x.id) > (e.seen_at, e.id));
```

PostgreSQL also has `SELECT DISTINCT ON (device_id) ... ORDER BY device_id,
seen_at DESC`. Always include a tie-breaker, or two rows with the same timestamp
both win (or one wins at random).

**Join fan-out inflates aggregates.** Joining a parent to two unrelated child
tables pairs every row of one child with every row of the other:

```sql
SELECT o.id, COUNT(i.id) AS items, SUM(p.amount) AS paid   -- both wrong
FROM orders o
LEFT JOIN order_items i ON i.order_id = o.id
LEFT JOIN payments   p ON p.order_id = o.id
GROUP BY o.id;
```

`COUNT(DISTINCT ...)` hides the symptom for counts and is still wrong for sums.
Aggregate each child on its own, then join the results:

```sql
SELECT o.id, i.items, p.paid
FROM orders o
LEFT JOIN (SELECT order_id, COUNT(*) AS items FROM order_items GROUP BY order_id) i
       ON i.order_id = o.id
LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p
       ON p.order_id = o.id;
```

Before aggregating over a join, ask of each join: can it return more than one row
per row on the left? If yes for more than one of them, the totals are suspect.
To diagnose, remove `GROUP BY` and the aggregates and read the raw rows.

- Filter rows in `WHERE`, groups in `HAVING`. A non-aggregate condition in
  `HAVING` works but filters after the grouping work is done.
- `DISTINCT` added to make duplicates go away is a symptom: find the join that
  multiplies rows. With no aggregate, `SELECT DISTINCT a, b` is clearer than
  `GROUP BY a, b`.
- Conditional counts: `COUNT(*) FILTER (WHERE ...)` (PostgreSQL, SQLite 3.30+) or
  `SUM(CASE WHEN ... THEN 1 ELSE 0 END)` (everywhere).

## Joins

- **Explicit `JOIN ... ON`.** No comma joins: a forgotten condition becomes a
  silent cross product. Avoid `NATURAL JOIN`; a column added later changes the
  join. `USING` is fine when the shared name is the key.
- **A `WHERE` condition on the outer side undoes a `LEFT JOIN`.**
  `LEFT JOIN payments p ON ... WHERE p.status = 'paid'` drops every row with no
  payment. Put the condition in the `ON` clause, or test `p.id IS NULL` on
  purpose for an anti-join.
- **Know each join's cardinality.** A join on a non-unique column multiplies rows.
  If the right side should match at most one row, a unique constraint should say
  so.
- **Existence is `EXISTS`, not a count.** `SELECT EXISTS (SELECT 1 FROM ...)`
  stops at the first match; `COUNT(*) > 0` reads them all.
- **Let the database join.** A query inside a loop over a previous result is a
  join done slowly ([data-access.md](data-access.md#n1-queries)).

## Column lists

- **Name the columns in `SELECT`.** `SELECT *` fetches columns nobody uses
  (including large text and JSON), breaks index-only scans, hides which columns
  code depends on, and makes same-named columns of a join overwrite each other in
  name-keyed rows. Fine for ad hoc queries and for `EXISTS (SELECT * ...)`;
  `t.*` for one table of a join is a reasonable middle.
- **Name the columns in `INSERT`.** `INSERT INTO t VALUES (...)` breaks or
  misplaces values when a column is added.
- **Never read results by position** from a wildcard query.
- A view or generated code defined with `SELECT *` freezes or shifts its column
  list when the table changes, depending on the engine. List the columns.

## Ranges and time

- **Use half-open ranges for time**: `created_at >= :start AND created_at <
  :next_start`. `BETWEEN` includes both ends, so `BETWEEN '2026-01-01' AND
  '2026-01-31'` loses the last day after midnight, and consecutive `BETWEEN`
  ranges double-count the boundary.
- **Keep the column bare.** `WHERE DATE(created_at) = :d` or `YEAR(col) = 2026`
  cannot use an index on the column; write the range.
- **Say which time zone a boundary is in.** "Today" for a user is a range of
  instants that depends on their zone. Compute the two instants in the
  application or with an explicit zone conversion; do not rely on the session
  time zone.
- **Compare like with like.** A string column compared to a number, or columns of
  different types or collations, makes the engine convert one side for every row:
  wrong matches on some engines, no index on all of them.

## Ordering and limits

- **No `ORDER BY`, no order.** Row order without it is an accident of the plan and
  changes with data, version and maintenance.
- **`LIMIT` needs a deterministic `ORDER BY`**: end the sort with a unique column
  (`ORDER BY created_at DESC, id DESC`). Otherwise ties move between pages and
  rows are shown twice or never.
- **Paginate by key, not by offset**, for lists that can grow; see
  [indexing-and-performance.md](indexing-and-performance.md#top-n-and-pagination).
- NULLs sort first or last depending on the engine (table below). State
  `NULLS FIRST`/`NULLS LAST` where supported, or sort on `col IS NULL` first.

## Search and random rows

- **Keyword search is not `LIKE '%word%'`.** A leading wildcard scans every row
  and matches inside other words. Use the engine's full-text index (PostgreSQL
  `tsvector` + GIN, MySQL `FULLTEXT`, SQLite FTS5), a trigram index for substring
  match, or a search service. A prefix search (`LIKE 'abc%'`) can use an ordinary
  index. Fine as-is on small tables and for rare admin queries.
- **Escape `%` and `_` in user-supplied `LIKE` terms**, or a search for `50%`
  matches everything starting with `50`.
- **Random row: not `ORDER BY RANDOM()`** on a table that grows; it sorts the
  whole table to keep one row. Options: pick a random key in the application and
  take the next existing one (`WHERE id >= :r ORDER BY id LIMIT 1`, biased after
  gaps); `COUNT(*)` then a random `OFFSET` (uniform, two queries, still walks the
  offset); engine sampling (`TABLESAMPLE` in PostgreSQL); or pick once and cache.
  Fine on tables that stay small.

## Writes

- **Every `UPDATE` and `DELETE` has a `WHERE` you have read twice.** For a manual
  or one-off data fix: run the same predicate as a `SELECT COUNT(*)` first, run
  the write inside a transaction, compare the affected-row count with the
  expectation, then commit. Never run such a statement against production without
  the user asking for exactly that.
- **Check the affected-row count** when the statement encodes a decision
  (`UPDATE ... WHERE id = :id AND version = :v`): zero rows means the precondition
  failed, and ignoring it loses the decision.
- **Compute in the statement, not in the application.** `SET stock = stock - :n`
  is atomic; read-then-write is a lost update.
- **Upsert with the engine's statement**, not select-then-insert: `INSERT ... ON
  CONFLICT (key) DO UPDATE` (PostgreSQL, SQLite 3.24+), `INSERT ... ON DUPLICATE
  KEY UPDATE` (MySQL). It needs a unique constraint on the conflict key. `REPLACE`
  and `INSERT OR REPLACE` delete the old row and insert a new one: cascades fire,
  the row id changes, unlisted columns reset.
- **Insert many rows per statement** (multi-row `VALUES`, `COPY`, `LOAD DATA`)
  inside one transaction, in batches of a bounded size; one statement and commit
  per row is the slowest way to load data.
- **Large deletes and updates go in batches** by key range, each in its own short
  transaction, so locks, log volume and replica lag stay bounded
  ([migrations.md](migrations.md#backfills)).

## Shape and readability

- **One question per query.** A query that answers several unrelated questions is
  hard to verify and usually hides a fan-out. Several simple queries are often
  faster and always easier to review. Combine only when one sorted result or a
  single round trip is really needed.
- **Name intermediate results** with common table expressions instead of nesting
  three subqueries deep. Check how the engine treats a CTE (inlined or
  materialized) before using one in a hot query.
- **Correlated subqueries in the select list run per row.** One is fine; five per
  row over a large result is a rewrite into joins or window functions.
- **`UNION ALL` unless duplicates must be removed.** Plain `UNION` sorts or hashes
  the whole result to deduplicate.
- **Qualify every column in a multi-table query** with its table alias; an
  unqualified name becomes ambiguous the day another table gains that column, and
  inside a subquery it can silently bind to the outer table.
- **Build SQL so the final text can be logged.** When a statement is assembled
  from parts, debug the statement that was sent, not the code that built it.
- **Use the engine's features.** Lowest-common-denominator "portable" SQL gives up
  window functions, upserts and full-text search and still does not port; if
  several engines must be supported, isolate per-engine SQL behind one interface.

## Engine differences that change results

Mixing dialects is a frequent source of silently wrong SQL. Confirm the engine and
version before writing.

| Behavior | PostgreSQL | MySQL (InnoDB) | SQLite |
| --- | --- | --- | --- |
| Identifier quoting | `"name"`; unquoted folds to lower case | `` `name` ``; `"name"` only with `ANSI_QUOTES` | `"name"`; also accepts `` `name` `` and `[name]` |
| String literal | `'text'` only | `'text'`; `"text"` too unless `ANSI_QUOTES` | `'text'`; a double-quoted unknown name silently becomes a string |
| Concatenation | `\|\|`, `concat()` | `CONCAT()`; `\|\|` is logical OR unless `PIPES_AS_CONCAT` | `\|\|`; `concat()` from 3.44 |
| `=` on text | Case-sensitive | Follows collation; default is case- and accent-insensitive | Case-sensitive |
| `LIKE` | Case-sensitive; `ILIKE` for insensitive | Follows collation | Case-insensitive for ASCII letters only |
| String vs number comparison | Type error | Converts silently (`'abc' = 0` is true) | No conversion between literals (`1 = '1'` is false); a column's affinity converts |
| `5 / 2` | `2` | `2.5000`; `DIV` for integer division | `2` |
| Division by zero | Error | `NULL` (error on writes in strict mode) | `NULL` |
| NULL position in `ORDER BY ... ASC` | Last | First | First |
| `NULLS FIRST/LAST` | Yes | No | 3.30+ |
| Several NULLs in a `UNIQUE` column | Allowed; `NULLS NOT DISTINCT` from 15 | Allowed | Allowed |
| Boolean | Real type | `TINYINT(1)` | Integer 0/1 |
| Non-grouped column in `GROUP BY` query | Error | Error by default (`ONLY_FULL_GROUP_BY`) | Accepted, arbitrary row |
| Upsert | `ON CONFLICT`; `MERGE` from 15 | `ON DUPLICATE KEY UPDATE` | `ON CONFLICT` from 3.24 |
| `RETURNING` | Yes | No | 3.35+ |
| `FULL OUTER JOIN` | Yes | No | 3.39+ |
| `LIMIT` on `UPDATE`/`DELETE` | No | Yes | Only if compiled in |
| Current time | `now()` is the transaction start | `NOW()` is the statement start | `CURRENT_TIMESTAMP` is UTC text |
| DDL inside a transaction | Rolls back | Commits implicitly | Rolls back |
| Default isolation | Read committed | Repeatable read | Serializable, one writer |
| `CHECK` enforced | Yes | From 8.0.16 | Yes |
| Bind parameters per statement | 65,535 | 65,535 | 32,766 (999 before 3.32) |

Sources: Karwin, *SQL Antipatterns* 2nd ed., ch. 14-19, 23; Kleppmann, *DDIA*,
ch. 2; engine documentation listed in [sources.md](sources.md).
