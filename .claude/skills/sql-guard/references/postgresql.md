# PostgreSQL

Engine-specific rules. Read with the general references; this file only adds what
is particular to PostgreSQL. Baseline 2026-11-20: supported majors are 15-19
(19.0 released 2026-11-19; 14 reached end of life 2026-11-12). Check the server
with `SHOW server_version_num;` before using anything tagged with a version.

Sections: [version gates](#version-gates) · [types](#types) ·
[constraints](#constraints) · [indexes](#indexes) · [queries](#queries) ·
[transactions and locks](#transactions-and-locks) · [schema changes](#schema-changes) ·
[design consequences of MVCC](#design-consequences-of-mvcc) ·
[security](#security) · [reading a plan](#reading-a-plan) ·
[tells of generated SQL](#tells-of-generated-sql)

## Contents

- Version gates
- Types
- Constraints
- Indexes
- Queries
- Transactions and locks
- Schema changes
- Design consequences of MVCC
- Security
- Reading a plan
- Tells of generated SQL

## Version gates

Features an agent emits by habit that fail on older servers:

| Feature | From |
| --- | --- |
| `MERGE` | 15 (`RETURNING`, `WHEN NOT MATCHED BY SOURCE`: 17) |
| `UNIQUE NULLS NOT DISTINCT`, `security_invoker` views, column list on `ON DELETE SET NULL (...)` | 15 |
| `EXPLAIN (GENERIC_PLAN)`, `last_idx_scan` in `pg_stat_user_indexes` | 16 |
| `transaction_timeout`, identity columns on partitioned tables, `MAINTAIN` privilege | 17 |
| `uuidv7()`, virtual generated columns, `WITHOUT OVERLAPS` / `PERIOD` keys, `RETURNING old/new`, `NOT VALID` not-null constraints, `NOT ENFORCED`, B-tree skip scan, `LIKE` on nondeterministic collations | 18 |
| `ON CONFLICT ... DO SELECT`, `REPACK (CONCURRENTLY)`, `IGNORE NULLS` in window functions | 19 |

Managed services often run one or two majors behind. Treat 18 and 19 features as
opt-in until the project's server version is known.

## Types

- **Text**: `text`. Add `CHECK (char_length(col) <= n)` when a real limit exists.
  `varchar(n)` is acceptable when you want the error on overlong input; not
  `varchar(255)` by reflex. Never `char(n)`: it pads and compares oddly.
- **Instants**: `timestamptz`. It stores a UTC instant and converts on input and
  output using the session time zone; it does not keep the original zone (store
  an IANA zone name in a second column if needed). `timestamp` (without time
  zone) silently drops the zone: use it only for wall-clock values never used in
  arithmetic. Not `timetz`, not `timestamptz(0)` (it rounds, possibly forward).
- **Clock functions**: `now()` = `CURRENT_TIMESTAMP` is the transaction start and
  the same for every row the transaction writes. `statement_timestamp()` and
  `clock_timestamp()` move. Never `DEFAULT 'now'` (a constant frozen at DDL
  time); write `DEFAULT now()`.
- **Exact numbers**: `numeric(p, s)` or integer minor units in `bigint`. Never
  `real`/`double precision` for money, never the `money` type (locale-bound, no
  currency, fixed fraction).
- **Surrogate keys**: `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY`, not
  `serial`/`bigserial` (a legacy macro with a separately owned sequence).
  `BY DEFAULT` when loads or tools must supply ids. Identity implies `NOT NULL`,
  not uniqueness: still declare the key. Sequence values are never gapless and
  never commit-ordered; a conflicting `ON CONFLICT` insert still burns one.
- **UUID**: the `uuid` type (16 bytes), never text. `gen_random_uuid()` is built
  in; `uuidv7()` (time-ordered) from 18, otherwise generate v7 in the
  application. No `uuid-ossp` extension needed. A v7 value discloses its creation
  time ([types-and-modeling.md](types-and-modeling.md#identifiers)).
- **JSON**: `jsonb`, not `json` (re-parsed text, no indexing, no equality). An
  update rewrites the whole document. Index with GIN `jsonb_path_ops` for `@>`
  containment, default `jsonb_ops` when key-existence (`?`) is also needed, or a
  B-tree expression index on one key: `CREATE INDEX ON t ((doc ->> 'user_id'))`.
- **Arrays**: fine for small value lists read with the row (tags, with a GIN
  index); not for relationships. Elements cannot carry foreign keys.
- **Enumerations**: an enum type only for a set that is static by nature. Values
  cannot be removed or reordered; a new value cannot be used in the transaction
  that adds it. Otherwise `text` + `CHECK`, or a lookup table with a foreign key
  when values need attributes or retirement.
- **Case-insensitive text**: choose one mechanism per column: a `lower(col)`
  expression index (queries must write `lower(col)` too), the `citext`
  extension, or a nondeterministic ICU collation (correct Unicode folding; slower,
  and no `LIKE` before 18).
- **Ranges**: `tstzrange`, `daterange`, `int8range` with an exclusion constraint
  for "no overlap". Needs the `btree_gist` extension when combined with a scalar
  equality column.
  ```sql
  CREATE TABLE room_booking (
    room_id bigint NOT NULL, during tstzrange NOT NULL,
    EXCLUDE USING gist (room_id WITH =, during WITH &&));
  ```
- **Generated columns**: always write `STORED` or `VIRTUAL`. On 12-17 only stored
  exists and the keyword is required; on 18+ omitting it creates a virtual column.
  Adding a stored one rewrites the table. Check the version's documentation
  before indexing a virtual column.
- **Identifiers**: lower_snake_case, unquoted. Unquoted names fold to lower case;
  `"Users"` must be quoted forever. Names longer than 63 bytes are truncated
  silently.

## Constraints

- `CHECK` passes on NULL. It never replaces `NOT NULL`.
- `CHECK` expressions must be immutable and look only at the row. Cross-row
  rules need `UNIQUE`, `EXCLUDE`, a foreign key or a trigger.
- `UNIQUE` allows many NULLs. Use `NULLS NOT DISTINCT` (15+) or a partial unique
  index when NULL must count.
- **Unique among some rows** is a partial unique index:
  `CREATE UNIQUE INDEX ON subscription (user_id) WHERE cancelled_at IS NULL;`
  It cannot back a foreign key or a table constraint.
- **Foreign key columns are not indexed automatically.** Without the index, each
  parent delete or key update scans the child table. Add it unless parents are
  never deleted and the child is tiny.
- A composite foreign key with any NULL column skips the check entirely unless
  declared `MATCH FULL`. Prefer `NOT NULL` columns.
- A `DEFERRABLE` unique constraint cannot be an `ON CONFLICT` target or a foreign
  key target. Use it only where a statement must pass through a violation.
- `NOT ENFORCED` (18+) is documentation, not integrity. For staged rollout use
  `NOT VALID` then `VALIDATE CONSTRAINT`.
- Do not create an index on the same columns as a primary key or unique
  constraint; the constraint already has one.

## Indexes

| Method | Use for |
| --- | --- |
| B-tree (default) | `=`, ranges, `IN`, `IS NULL`, sorted output, `LIKE 'abc%'` (needs C collation or `text_pattern_ops`) |
| GIN | `jsonb`, arrays, `tsvector`, trigrams. Slower writes, no index-only scans |
| GiST | Ranges, geometry, exclusion constraints, nearest-neighbour ordering |
| BRIN | Very large append-only tables where the column follows physical row order |
| Hash | `=` only, single column; rarely worth choosing over B-tree |

- **Partial index**: the query's `WHERE` must imply the index predicate at plan
  time; a parameter (`x < $1`) never implies `x < 2`. Repeat the predicate
  verbatim.
- **Expression index**: functions must be `IMMUTABLE`; from 17 maintenance runs
  with a restricted `search_path`, so such functions must schema-qualify.
- **Covering**: `CREATE INDEX ... (key) INCLUDE (payload)`. An index-only scan
  still visits the heap for pages not marked all-visible, so it pays on tables
  that are vacuumed and change slowly. `Heap Fetches` in the plan shows the
  misses.
- **Substring search**: `pg_trgm` with `USING gin (col gin_trgm_ops)` serves
  `LIKE '%x%'`, `ILIKE` and regex.
- **Full-text**: a stored generated `tsvector` column plus GIN, always naming the
  configuration (`to_tsvector('english', ...)`); the one-argument form cannot be
  indexed. `coalesce` each source column and separate them with a space.
- **Skip scan** (18+) helps only when the leading column has very few distinct
  values. Build the index the query needs.
- **Unused indexes**: `pg_stat_user_indexes.idx_scan = 0` over a representative
  period (statistics are per server: check replicas too). Never drop one that
  backs a constraint on that evidence.

## Queries

- **Upsert**: `INSERT ... ON CONFLICT (cols) DO UPDATE SET ... = EXCLUDED....` It
  is the concurrency-safe form. For a partial unique index repeat its predicate
  in the conflict target. One statement may not touch the same row twice:
  de-duplicate the input. `DO NOTHING ... RETURNING` returns nothing for
  conflicting rows (use `DO SELECT` on 19+, or a second query).
- **`MERGE` is not a safe upsert**: under read committed a concurrent insert makes
  it fail with a unique violation. Use it for batch synchronisation.
- **`RETURNING`** instead of a follow-up `SELECT`.
- **CTEs**: since 12 a CTE referenced once is inlined; one referenced twice is
  materialized (computed once, no predicate pushdown). State `MATERIALIZED` or
  `NOT MATERIALIZED` when it matters.
- **Top row per group**: `SELECT DISTINCT ON (k) ... ORDER BY k, sort_col DESC`,
  or `LEFT JOIN LATERAL (... ORDER BY ... LIMIT n) ON true` for top-N per parent
  with an index on `(parent_id, sort_col)`.
- **Keyset pagination**: `WHERE (a, b) < ($1, $2)` is used as an index access
  predicate. Key columns must be `NOT NULL`. Mixed `ASC`/`DESC` keys cannot be
  written as one row comparison.
- **`count(*)`** on a big table scans it (MVCC visibility). Where an estimate
  will do: `SELECT reltuples::bigint FROM pg_class WHERE oid = 'schema.t'::regclass`.
- **Conditional aggregates**: `count(*) FILTER (WHERE ...)`.
- **Window frames**: with `ORDER BY`, the default frame ends at the current row's
  last peer, so `last_value` and running totals surprise on ties. State the frame.
- **No short-circuit guarantee**: `x > 0 AND y / x > 1` can still divide by zero.
- **Prepared statements** switch to a generic plan after five executions; a
  generic plan cannot use a partial index whose predicate depends on the
  parameter and ignores skew. Diagnose with `EXPLAIN (GENERIC_PLAN)` (16+);
  override with `plan_cache_mode = force_custom_plan`.
- **Behind PgBouncer in transaction mode** nothing session-scoped survives:
  `SET` (use `SET LOCAL` inside the transaction), `LISTEN`, SQL-level `PREPARE`,
  session advisory locks, `WITH HOLD` cursors, temp tables kept across
  transactions. Driver-level prepared statements work from PgBouncer 1.21.

## Transactions and locks

- **Read committed (default)**: each statement has its own snapshot. An `UPDATE`
  that waits for a row re-checks its `WHERE` on the new version only, so
  `UPDATE ... SET n = n - 1 WHERE id = $1 AND n > 0` is safe and
  read-modify-write in the application is not.
- **Repeatable read** is snapshot isolation: a write to a row changed since the
  snapshot fails with SQLSTATE `40001`. Write skew is still possible.
- **Serializable** is SSI: it does not block, it aborts with `40001`. Keep such
  transactions short, mark read-only ones `READ ONLY`, index what they read
  (a sequential scan takes a relation-level predicate lock and raises the abort
  rate).
- **Retry the whole transaction** on `40001` (serialization failure) and `40P01`
  (deadlock). Nothing retries for you.
- **Row locks**, weakest that is correct: `FOR NO KEY UPDATE` when you will update
  non-key columns (it does not block inserts of child rows that reference the
  row); `FOR UPDATE` when deleting or changing the key; `FOR SHARE` to block
  writers only. `NOWAIT` fails fast; `SKIP LOCKED` is for queues only. Locking
  clauses cannot be combined with `GROUP BY`, `DISTINCT` or aggregates.
- **Queue claim**:
  ```sql
  WITH next AS (
    SELECT id FROM job WHERE status = 'queued'
    ORDER BY run_at, id LIMIT 10 FOR UPDATE SKIP LOCKED)
  UPDATE job j SET status = 'running', claimed_at = now()
  FROM next WHERE j.id = next.id RETURNING j.*;
  ```
- **Advisory locks**: prefer `pg_advisory_xact_lock` (released at transaction
  end). Session-level ones survive rollback and break under transaction pooling.
- **Timeouts**, set per role or session, not globally:
  `statement_timeout`, `lock_timeout`, `idle_in_transaction_session_timeout`,
  and `transaction_timeout` (17+).
  ```sql
  ALTER ROLE app SET statement_timeout = '15s';
  ALTER ROLE app SET idle_in_transaction_session_timeout = '60s';
  ```
- **`idle in transaction` is a defect.** An open transaction holds its locks and
  stops vacuum from removing dead rows in the whole database.

## Schema changes

DDL is transactional: a migration can roll back as a unit. That is an advantage
for small related changes, and a trap for the commands that cannot run in a
transaction block (`CREATE INDEX CONCURRENTLY`, `DROP INDEX CONCURRENTLY`,
`REINDEX CONCURRENTLY`, `DETACH PARTITION CONCURRENTLY`): put each in its own
non-transactional migration.

**The lock queue is the real danger.** Most `ALTER TABLE` forms need `ACCESS
EXCLUSIVE`, which conflicts with everything including `SELECT`. If it has to
wait behind one long-running query, every later query on the table queues behind
the `ALTER`. A statement that would take milliseconds causes an outage. So every
DDL statement on a live table runs with a short lock timeout and is retried:

```sql
SET lock_timeout = '2s';
ALTER TABLE orders ADD COLUMN note text;   -- on 55P03: wait and retry
```

| Operation | Problem on a large live table | Safe form |
| --- | --- | --- |
| `ADD COLUMN` nullable, or with a constant default | None beyond the brief lock (11+: default stored in the catalog) | Direct |
| `ADD COLUMN` with a volatile default (`gen_random_uuid()`, `clock_timestamp()`), stored generated, or identity | Rewrites the table under the lock | Add nullable, set default for new rows, backfill in batches, then constrain |
| `SET NOT NULL` | Full scan under the lock | `ADD CONSTRAINT c CHECK (col IS NOT NULL) NOT VALID` → backfill → `VALIDATE CONSTRAINT c` → `SET NOT NULL` (scan skipped) → drop the check |
| `ADD CONSTRAINT ... CHECK` / `FOREIGN KEY` | Validation scan while blocking writes (a foreign key locks both tables) | `... NOT VALID`, then `VALIDATE CONSTRAINT` in a separate transaction |
| `ADD UNIQUE` / `ADD PRIMARY KEY` | Builds the index under the lock | `CREATE UNIQUE INDEX CONCURRENTLY`, then `ADD CONSTRAINT ... UNIQUE USING INDEX` |
| `CREATE INDEX` | Blocks all writes for the build | `CREATE INDEX CONCURRENTLY` |
| `DROP INDEX`, `REINDEX` | `ACCESS EXCLUSIVE` | `DROP INDEX CONCURRENTLY`, `REINDEX ... CONCURRENTLY` |
| `ALTER COLUMN TYPE` | Rewrites table and indexes (`int` → `bigint`, `text` → `jsonb`) | New column, keep in sync, backfill, switch reads, drop old. No rewrite for: widening `varchar(n)`, `varchar` ↔ `text`, widening `numeric` precision |
| `RENAME COLUMN` / `RENAME TO` | Instant, but running code still uses the old name | Expand and contract ([migrations.md](migrations.md)) |
| `DROP COLUMN` | Instant, but running code and ORM column caches still reference it | Stop using it in code, deploy, then drop |
| Add a value to an enum | Cannot be used in the same transaction | Own migration, committed before any use |
| `ADD ... EXCLUDE` | No online path | Create with the table, or accept a window |
| `VACUUM FULL`, `CLUSTER` | `ACCESS EXCLUSIVE` for the whole rewrite | Avoid; `REPACK (CONCURRENTLY)` on 19+ |
| Attach a partition | Scans the new partition under lock | Add a `CHECK` matching the bound first, attach, drop the check |
| Index a partitioned table | `CONCURRENTLY` not allowed on the parent | `CREATE INDEX ... ON ONLY parent`, build each partition's index concurrently, attach each |

- **`CREATE INDEX CONCURRENTLY` can fail and leave an invalid index** that still
  costs every write (and, if unique, still enforces). Check and clean up:
  ```sql
  SELECT indexrelid::regclass FROM pg_index WHERE NOT indisvalid;   -- must be empty
  ```
  `IF NOT EXISTS` passes silently over a leftover invalid index. Recover with
  `DROP INDEX CONCURRENTLY` and retry.
- A constant default is evaluated once: `ADD COLUMN created_at timestamptz
  DEFAULT now()` gives every existing row the same timestamp.
- Backfills run in batches by key range, one transaction per batch, outside the
  DDL transaction ([migrations.md](migrations.md#backfills)).
- Lint migrations with squawk (or strong_migrations in Rails); both encode this
  table.

## Design consequences of MVCC

- An `UPDATE` writes a new row version. If it changes any indexed column, every
  index on the table gets a new entry. Keep frequently updated columns (counters,
  `last_seen_at`) out of indexes, or move them to a narrow side table; lower
  `fillfactor` on update-heavy tables so updates stay on the same page.
- Dead versions are removed by autovacuum, which triggers after about 20% of a
  table changes by default: too late for big tables. Lower
  `autovacuum_vacuum_scale_factor` per table. High-churn queue tables need this.
- Large values (over about 2 kB per row) are stored out of line (TOAST) and
  fetched when selected. `SELECT *` on rows with big text or JSON pays for it.
- Long transactions, forgotten prepared transactions and stale replication slots
  hold back cleanup and, at the extreme, transaction-id wraparound.
- **Partitioning** pays when most access hits few partitions and old data is
  removed by dropping partitions. Every primary key and unique constraint must
  include the partition key (no globally unique `id` alone). Run `ANALYZE` on the
  partitioned parent yourself; autovacuum does not.
- Each connection is a server process. Use a pooler and far fewer active
  connections than clients.
- Remove all rows with `TRUNCATE` or by dropping a partition, not `DELETE`.
- Avoid rules, table inheritance and creating temp tables on hot paths.

## Security

- **The application role is not the owner and not a superuser.** A migration role
  owns objects; the app role gets DML grants (and schema `USAGE`). Owners can run
  DDL and bypass row-level security.
- **Row-level security**: enable it and `FORCE` it, or the table owner bypasses
  every policy. No policy means default deny. `USING` filters rows read,
  `WITH CHECK` validates rows written. Views run as their owner and bypass the
  caller's policies unless created `WITH (security_invoker = true)` (15+).
  Foreign key and unique checks bypass policies and can reveal that a row exists.
  Test as a non-owner role.
  ```sql
  ALTER TABLE doc ENABLE ROW LEVEL SECURITY;
  ALTER TABLE doc FORCE ROW LEVEL SECURITY;
  CREATE POLICY doc_tenant ON doc TO app
    USING (tenant_id = (SELECT current_setting('app.tenant_id')::bigint));
  ```
  Wrapping the setting in a scalar subquery makes it run once per statement;
  index the columns policies filter on.
- **`SECURITY DEFINER` functions** must pin `search_path` (with `pg_temp` last)
  and have `EXECUTE` revoked from `PUBLIC` in the same transaction; otherwise a
  caller can shadow an object and run code as the owner.
- On databases created before 15, `PUBLIC` can create objects in schema `public`:
  `REVOKE CREATE ON SCHEMA public FROM PUBLIC;`
- Connections: `scram-sha-256` and TLS; never `trust` over the network.

## Reading a plan

`EXPLAIN (ANALYZE, BUFFERS)` executes the statement: wrap writes in `BEGIN; ...
ROLLBACK;`.

- Compare estimated `rows` with actual first. A large gap means statistics
  (`ANALYZE`), a correlated predicate, or a generic plan.
- `actual time` and `rows` are per loop: multiply by `loops`.
- `Seq Scan` with a large `Rows Removed by Filter`: an index is missing or the
  predicate defeats it.
- `Index Cond` is what the index narrowed; `Filter` is what was thrown away after
  fetching.
- `Index Only Scan` with high `Heap Fetches`: the table needs vacuuming for the
  covering index to pay.
- `Bitmap Heap Scan` with `Rows Removed by Index Recheck`: a lossy bitmap or
  index.
- `Sort Method: external merge`: the sort spilled to disk.
- Find statements worth looking at with `pg_stat_statements` ordered by
  `total_exec_time`; capture plans of slow ones with `auto_explain`.
- Plans on tiny tables do not extrapolate: a one-page table is always scanned.

## Tells of generated SQL

| Pattern | Problem | Write |
| --- | --- | --- |
| `id SERIAL PRIMARY KEY` | Legacy, 32-bit | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` |
| `created_at TIMESTAMP` | No zone | `timestamptz` |
| `VARCHAR(255)`, `CHAR(n)` | MySQL habit | `text` plus `CHECK` where a rule exists |
| Backticks, `AUTO_INCREMENT`, `LIMIT 10, 20`, `IFNULL`, `ON DUPLICATE KEY`, `DATETIME`, `UNSIGNED`, `"string"` | MySQL dialect | `"ident"` or none, identity, `LIMIT 20 OFFSET 10`, `coalesce`, `ON CONFLICT`, `timestamptz`, `CHECK (n >= 0)`, `'string'` |
| `json` column, `money`, `float` amounts | Wrong type | `jsonb`, `numeric` |
| `"Users"`, `"userId"` | Quoted mixed case forever | lower_snake_case |
| `uuid_generate_v4()` with `uuid-ossp` | Unneeded | `gen_random_uuid()` |
| `CREATE INDEX` in a migration on a live table | Blocks writes | `CONCURRENTLY`, outside a transaction |
| `BEGIN; CREATE INDEX CONCURRENTLY ...` | Errors | Own non-transactional migration |
| `ADD CONSTRAINT ... FOREIGN KEY` without `NOT VALID` | Long write block | Two steps |
| `GENERATED ALWAYS AS (...)` with no `STORED`/`VIRTUAL` | Meaning differs by version | Spell it out |
| `CREATE VIEW v AS SELECT * ...` | `*` is frozen at creation | List columns |
| `MERGE` as an upsert | Not concurrency-safe | `ON CONFLICT` |
| `SECURITY DEFINER` without `SET search_path` | Privilege escalation | Pin it |
| Row-level security with the app connecting as owner | Policies bypassed | Separate role, `FORCE` |
| `EXPLAIN ANALYZE DELETE ...` "to look" | It runs the delete | `BEGIN` ... `ROLLBACK` |

Sources: PostgreSQL documentation and release notes (15-19), the PostgreSQL wiki
"Don't Do This", squawk and strong_migrations rule lists, GitLab's migration
guides, PgBouncer feature matrix. Links in [sources.md](sources.md).
