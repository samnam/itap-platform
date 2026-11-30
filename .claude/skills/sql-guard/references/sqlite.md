# SQLite

Engine-specific rules. Read with the general references; this file only adds what
is particular to SQLite. Baseline 2026-11-20: current release **3.54.1**. The
version that matters is the one that opens the file at run time, which on a phone
is usually the operating system's copy and is years older. Check with
`SELECT sqlite_version();` and `PRAGMA compile_options;` on the target, not on
the development machine.

Sections: [version gates](#version-gates) · [types](#types) · [keys and rowid](#keys-and-rowid) ·
[foreign keys](#foreign-keys) · [schema changes](#schema-changes) ·
[concurrency and transactions](#concurrency-and-transactions) ·
[connection settings](#connection-settings) · [indexes](#indexes) · [queries](#queries) ·
[operations](#operations) · [hosted and replicated SQLite](#hosted-and-replicated-sqlite) ·
[security](#security) · [reading a plan](#reading-a-plan) ·
[tells of generated SQL](#tells-of-generated-sql)

## Contents

- Version gates
- Types
- Keys and rowid
- Foreign keys
- Schema changes
- Concurrency and transactions
- Connection settings
- Indexes
- Queries
- Operations
- Hosted and replicated SQLite
- Security
- Reading a plan
- Tells of generated SQL

## Version gates

| Feature | SQLite |
| --- | --- |
| Partial indexes | 3.8.0 |
| `WITHOUT ROWID` | 3.8.2 |
| CTEs, `WITH RECURSIVE` | 3.8.3 |
| Expression indexes | 3.9.0 |
| Row values `(a, b) > (?, ?)` | 3.15.0 |
| `PRAGMA optimize` | 3.18.0 |
| `TRUE` / `FALSE` keywords | 3.23.0 |
| UPSERT (`ON CONFLICT ... DO UPDATE`) | 3.24.0 |
| Window functions; `RENAME COLUMN` | 3.25.0 |
| `VACUUM INTO` | 3.27.0 |
| `FILTER` on aggregates; `NULLS FIRST/LAST` | 3.30.0 |
| Generated columns | 3.31.0 |
| 32766 bound parameters (999 before) | 3.32.0 |
| `UPDATE ... FROM` | 3.33.0 |
| `RETURNING`; `DROP COLUMN` (use 3.35.5, which fixed corruption bugs); `MATERIALIZED` | 3.35.0 |
| `STRICT` tables | 3.37.0 |
| JSON functions built in; `->`, `->>`; `unixepoch()` | 3.38.0 |
| `RIGHT` / `FULL JOIN`; `IS DISTINCT FROM` | 3.39.0 |
| `concat()`, `string_agg()`, `ORDER BY` inside aggregates | 3.44.0 |
| JSONB | 3.45.0 |
| `ALTER COLUMN ... SET/DROP NOT NULL`; add or remove a `CHECK` | 3.53.0 |

A file that contains a newer on-disk feature (a `STRICT` table, a generated
column, a partial or expression index, `WITHOUT ROWID`) **cannot be opened at
all** by an older SQLite.

**Bundled versions.** Android, from the official table (vendors may ship
another version, and patch levels are not stated):

| Android API | SQLite | First usable at this floor |
| --- | --- | --- |
| 36.1, 37 | 3.50 | JSONB |
| 35 | 3.44 | `string_agg`, `concat()` |
| 34 | 3.39 (later 3.42) | `RETURNING`, `DROP COLUMN`, `UPDATE FROM`, `STRICT`, built-in JSON, `RIGHT JOIN` |
| 31-33 | 3.32 | `FILTER`, `NULLS LAST`, generated columns, 32766 parameters |
| 30 | 3.28 | UPSERT, window functions, `RENAME COLUMN` |
| 28 | 3.22 | |
| 26, 27 | 3.18, 3.19 | Row values |
| 24 | 3.9 | Expression indexes |
| 21 | 3.8 | Partial indexes |

iOS, from community tables (Apple does not publish one; iOS 17 and later were
not verified): iOS 12 has 3.24, 13 has 3.28, 14 has 3.32, 15 has 3.36-3.37, 16
has 3.39.

- **The lowest supported OS version sets the feature ceiling** when the app uses
  the system library: Android `SQLiteDatabase`, Room with the framework driver,
  sqflite, GRDB's default build. With `minSdk 26` there is no UPSERT, no window
  function, no `RETURNING` and no `RENAME COLUMN`.
- The ceiling is lifted only by shipping SQLite inside the app (a bundled
  driver, SQLCipher, `sqflite_common_ffi`, better-sqlite3 in Electron). Confirm
  which library the project links before using a newer feature.
- Optional modules (FTS5, R*Tree, math functions, JSON before 3.38) depend on
  compile options. Check `PRAGMA compile_options` on the target.

## Types

- **A declared type does not reject anything.** It sets an affinity, and any
  column except `INTEGER PRIMARY KEY` stores any value: `'xyz'` goes into an
  `INTEGER` column as text with no error. Affinity comes from substrings of the
  type name, so `DATETIME`, `BOOLEAN` and `DECIMAL(10,2)` are NUMERIC and
  `VARCHAR(50)` is TEXT with **no length limit**.
- **Enforce with `CHECK`, or with `STRICT`.**
  ```sql
  CREATE TABLE account (
    id           INTEGER PRIMARY KEY,
    email        TEXT    NOT NULL CHECK (length(email) BETWEEN 3 AND 254),
    is_active    INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    amount_cents INTEGER NOT NULL CHECK (typeof(amount_cents) = 'integer')
  );
  ```
  `typeof(NULL)` is `'null'`, so a nullable column needs `x IS NULL OR typeof(x) = ...`.
- **`STRICT`** (3.37.0) makes a type mismatch an error. Only `INT`, `INTEGER`,
  `REAL`, `TEXT`, `BLOB` and `ANY` are allowed: `DATETIME`, `BOOLEAN` and
  `VARCHAR` are errors there. Use it when every runtime that opens the file is
  3.37 or later (Android API 34, iOS 15.4, or a bundled SQLite). It does not
  validate dates, booleans or JSON, so the `CHECK`s stay.
- **Dates: one representation per column, enforced.** There is no date type.
  Use ISO-8601 UTC text (`YYYY-MM-DD HH:MM:SS`, sorts correctly) or an integer
  Unix time with the unit in the column name. `CURRENT_TIMESTAMP` is UTC text
  with a space and no zone. A bare number passed to a date function is a Julian
  day unless followed by `'unixepoch'`. `strftime('%s', ...)` returns text:
  cast it. An invalid modifier returns NULL, not an error.
- **Booleans** are `INTEGER` 0/1 with a `CHECK`. Write `0`/`1` where 3.23 is not
  guaranteed.
- **Money** is integer minor units. `REAL` is binary floating point and a
  `DECIMAL(10,2)` column silently stores floats.
- **UUIDs**: `BLOB` of 16 bytes or `TEXT`, never both in one schema. A blob
  never equals a text value.
- **Comparisons do not convert across storage classes**: `SELECT 1 = '1'` is 0.
  Conversion happens only through a column's affinity. Integer division
  truncates (`7 / 2` is 3). `CAST('abc' AS INTEGER)` is 0, not an error.
- **Single quotes for strings, always.** A double-quoted token that matches no
  column silently becomes a string, so a misspelled column name turns into a
  constant and `WHERE col = "col"` is always true.
- **`LIKE`, `COLLATE NOCASE`, `upper()` and `lower()` fold ASCII only.**
  `REGEXP` does not exist unless the application registers it. Do not use
  `PRAGMA case_sensitive_like` (deprecated).
- **JSON** is stored as `TEXT` with `CHECK (json_valid(body))`. SQLite's JSONB is
  its own binary format, not PostgreSQL's.
- A blob above about 100 KB reads faster from a file than from the database.
  Keep large values in a side table or as the last column.

## Keys and rowid

- **Spell the surrogate key exactly `INTEGER PRIMARY KEY`.** Only that spelling
  makes the column the 64-bit rowid. `INT`, `BIGINT` or `UNSIGNED INTEGER
  PRIMARY KEY` creates an ordinary column plus a separate unique index and no
  automatic value.
- **Never store a bare `rowid` as a reference.** Without the alias, `VACUUM` may
  renumber it.
- **No `AUTOINCREMENT` by reflex.** A plain `INTEGER PRIMARY KEY` already assigns
  the next id. `AUTOINCREMENT` only adds "never reuse an id" and costs an extra
  table write per insert. Use it when ids leave the database (sync, audit, URLs)
  and rows can be deleted.
- **Write `NOT NULL` on every primary key column that is not the rowid alias.**
  For compatibility with an old bug, a text or composite primary key accepts
  NULL in an ordinary table. `STRICT` and `WITHOUT ROWID` tables reject it.
- `UNIQUE` treats NULLs as distinct. For "at most one row where..." use a unique
  partial index.
- **`WITHOUT ROWID`** suits small rows (under about 200 bytes) keyed by a
  non-integer or composite primary key: link tables, key-value maps. Not for a
  single integer key and not for wide rows. Measure before adopting it.

## Foreign keys

- **Enforcement is off unless each connection turns it on.**
  ```sql
  PRAGMA foreign_keys = ON;
  PRAGMA foreign_keys;      -- must return 1
  ```
  The setting is per connection, is not stored in the file, and is a silent
  no-op inside a transaction. With it off, `REFERENCES` and `ON DELETE CASCADE`
  do nothing. Put it in the connection hook: Android `onConfigure` with
  `setForeignKeyConstraintsEnabled(true)`, sqflite `onConfigure`, Drift
  `beforeOpen`, every connection a pool creates. GRDB turns it on by default.
- **Index the child columns.** SQLite does not, and every parent delete or key
  change otherwise scans the child table. The parent columns must be the primary
  key or `UNIQUE`, or statements fail with "foreign key mismatch".
- Turning enforcement on does not check existing rows, and `integrity_check`
  ignores foreign keys. Run `PRAGMA foreign_key_check` after any work done with
  enforcement off; it must return no rows.
- `PRAGMA defer_foreign_keys = ON` postpones all checks to `COMMIT` for the
  current transaction only.

## Schema changes

**`ALTER TABLE` is limited.** What exists, and since when:

| Statement | Since | Limits |
| --- | --- | --- |
| `RENAME TO` | Always | References in triggers and views rewritten from 3.25, foreign keys from 3.26 |
| `ADD COLUMN` | Always | No `PRIMARY KEY` or `UNIQUE`; `NOT NULL` needs a constant non-NULL default; no `DEFAULT CURRENT_TIMESTAMP` or `DEFAULT (expr)`; a `REFERENCES` column must default to NULL |
| `RENAME COLUMN` | 3.25.0 | |
| `DROP COLUMN` | 3.35.5 | Refused if the column is indexed, part of a key, or used in a `CHECK`, foreign key, generated column, trigger or view. Rewrites the table |
| `ALTER COLUMN ... SET/DROP NOT NULL`, add or drop a `CHECK` | 3.53.0 | Newer than every bundled mobile SQLite. Read the current documentation for the exact syntax |

**Never available**: changing a column's type, adding or dropping a primary key,
`UNIQUE` or foreign key, `MODIFY COLUMN`, `ADD CONSTRAINT ... FOREIGN KEY`.

**For every other change, rebuild the table in the documented order**: create
new, copy, drop old, rename new.

```sql
PRAGMA foreign_keys = OFF;             -- outside the transaction
BEGIN;
CREATE TABLE new_account (
  id            INTEGER PRIMARY KEY,
  email         TEXT    NOT NULL UNIQUE,
  balance_cents INTEGER NOT NULL DEFAULT 0
);
INSERT INTO new_account (id, email, balance_cents)
  SELECT id, email, CAST(round(balance * 100) AS INTEGER) FROM account;
DROP TABLE account;
ALTER TABLE new_account RENAME TO account;
-- recreate here every index, trigger and view the old table had
PRAGMA foreign_key_check;              -- must return no rows, else ROLLBACK
COMMIT;
PRAGMA foreign_keys = ON;
```

- **Never rename the old table away first.** The rename logic then rewrites
  triggers, views and foreign keys to point at the temporary name.
- Before dropping, read the table's indexes, triggers and views from
  `sqlite_schema` (`sqlite_master` on old versions) so that all are recreated.
- **One migration, one transaction.** DDL rolls back in SQLite, so a failed
  migration leaves the old schema intact. `PRAGMA foreign_keys`,
  `PRAGMA journal_mode` and `VACUUM` do not work inside a transaction.
- **The schema version is `PRAGMA user_version`**, set inside the migration
  transaction. Android, Room and sqflite keep their version there. Never write
  `schema_version`, never edit `sqlite_schema` by hand, and leave
  `writable_schema` and `legacy_alter_table` off.
- **A shipped migration is never edited.** Devices sit at different versions.
  Add a new step, and keep the "create from scratch" path equal to all
  migrations applied.
- **Room**: export and commit the schema JSON files (auto-migrations need them);
  test with `MigrationTestHelper`, including the full path from version 1.
  `fallbackToDestructiveMigration()` deletes all user data when a path is
  missing: never ship it for data the user owns.
- **Drift**: bump `schemaVersion`, use the generated step-by-step migrations and
  `TableMigration` for rebuilds, verify with `SchemaVerifier`. Avoid high-level
  queries inside migrations: they assume the newest schema.
- **sqflite**: `onCreate`, `onUpgrade` and `onDowngrade` already run inside a
  transaction, so start none there and set pragmas in `onConfigure`. Write
  `onUpgrade` as cumulative `if (oldVersion < N)` steps. One statement per
  `execute`. `onDatabaseDowngradeDelete` deletes the database.
- General migration rules are in [migrations.md](migrations.md#client-apps-with-a-local-database).

## Concurrency and transactions

- **One writer at a time per file**, in every mode. Writers queue. Keep write
  transactions short and never hold one across network calls, file work or user
  interaction.
- **Use WAL** when there are concurrent readers and a writer: readers and the
  writer no longer block each other. The `-wal` and `-shm` files are part of the
  database. WAL does not work on a network filesystem. On Android enable it
  through the framework API, not the pragma.
- **Begin every transaction that will write with `BEGIN IMMEDIATE`.** A plain
  `BEGIN` is deferred: it reads first, then tries to upgrade. If another
  connection wrote in between, the upgrade fails with `SQLITE_BUSY` at once, the
  busy timeout does not apply, and the only way out is to roll back and rerun.
  ```sql
  BEGIN IMMEDIATE;
  SELECT stock FROM item WHERE id = ?1;
  UPDATE item SET stock = stock - 1 WHERE id = ?1 AND stock > 0;
  COMMIT;
  ```
  Android `beginTransaction()` is exclusive and `beginTransactionNonExclusive()`
  is immediate.
- **Set a busy timeout on every connection** (`PRAGMA busy_timeout = 5000`). The
  default returns `SQLITE_BUSY` immediately. Still handle the error: `COMMIT`
  can return it too.
- **`SQLITE_BUSY`** means another connection holds the lock: wait, or roll back
  and retry the whole transaction when it is a stale snapshot. **`SQLITE_LOCKED`**
  is a conflict inside the same connection (a statement still open on the
  table): retrying does not help; finish or reset that statement.
- **One writer connection and a pool of readers, one opener per file per
  process.** GRDB `DatabasePool` and Android's WAL pool work this way. Two
  helpers on one file cannot coordinate.
- Transactions between connections are serializable. Inside one connection there
  is no isolation: do not modify a table while stepping a `SELECT` over it. Read
  the ids first, then write.
- **Close read transactions promptly.** A forgotten cursor or unfinished
  statement pins the WAL, which then grows without bound.
- **Batch writes in one transaction.** Outside one, every statement pays a full
  commit. Keep each batch bounded.
- Nest with `SAVEPOINT`; `BEGIN` inside a transaction is an error. After
  `SQLITE_FULL` or `SQLITE_IOERR`, issue an explicit `ROLLBACK`.
- A transaction belongs to the connection: two threads or isolates sharing one
  connection share one transaction. Never carry a connection across `fork()`.
- `BEGIN CONCURRENT` is not in stock SQLite.

## Connection settings

Only the journal mode WAL, `page_size`, `auto_vacuum`, `encoding`,
`user_version` and `application_id` are stored in the file. **Every other pragma
reverts on each new connection**, including each connection of a pool. Run the
same preamble on every open:

```sql
PRAGMA journal_mode = WAL;       -- persistent; on Android use the framework API
PRAGMA synchronous = NORMAL;     -- FULL where the last commit must survive power loss
PRAGMA foreign_keys = ON;
PRAGMA busy_timeout = 5000;
PRAGMA trusted_schema = OFF;
```

- **`synchronous`**: with WAL, `NORMAL` never corrupts the file but can lose the
  most recent commits on power loss; `FULL` is durable. Use `FULL` for ledgers,
  payments and anything acknowledged to another system. `OFF` can corrupt.
- **Never `journal_mode = OFF` or `MEMORY`**: a crash mid-transaction corrupts
  the file.
- `cache_size` is per connection, so a pool multiplies it. `mmap_size` and
  `temp_store = MEMORY` are measured optimizations, not defaults.
- Run `PRAGMA optimize` before closing a short-lived connection, periodically on
  a long-lived one, and after creating an index. Before 3.46 set
  `PRAGMA analysis_limit = 1000` first.
- Deleting rows does not shrink the file. `VACUUM` needs up to twice the
  database size in free space, blocks writers and cannot run in a transaction.
- `PRAGMA integrity_check` verifies structure and constraints, not foreign keys.

## Indexes

General rules are in [indexing-and-performance.md](indexing-and-performance.md).
Particular to SQLite:

- B-tree only. Equality columns first, then one range or sort column. The
  planner normally uses one index per table.
- **No `INCLUDE`**: to cover a query, append the extra columns to the key.
- **A partial index is used only when the query repeats its predicate
  literally.** `WHERE done = 0 AND due_at < ?` matches an index declared
  `WHERE done = 0`; `WHERE done = ?` may not.
- **An expression index is used only when the query writes the same
  expression**: an index on `lower(email)` serves `lower(email) = ?`. The planner
  does no algebra.
- **Prefix `LIKE 'abc%'` uses an index only when the collation matches**: the
  default case-insensitive `LIKE` needs a `COLLATE NOCASE` index. A leading
  wildcard always scans: use FTS5.
- `OR` across columns uses indexes only when every branch has one. Otherwise
  rewrite as `UNION`.
- Skip-scan needs statistics from `ANALYZE`. Lead with the filtered column
  instead of relying on it.
- Row values `(a, b, id) > (?, ?, ?)` continue an index scan for keyset paging
  (3.15.0). On older versions write the expanded form.
- `INDEXED BY` is not a hint: the statement fails if the index cannot be used.
  Keep it out of application queries.
- The CLI helps: `.expert` suggests indexes, `.lint fkey-indexes` lists foreign
  keys without a child index.
- **Many small queries are cheap in process**: there is no network round trip,
  so N+1 costs far less than on a server database. That stops being true for
  remote SQLite (D1, Turso over HTTP) and through slow binding layers.

## Queries

- **UPSERT** (3.24.0): `INSERT ... ON CONFLICT (cols) DO UPDATE SET n = excluded.n`.
  It handles uniqueness conflicts only. With `INSERT ... SELECT`, add
  `WHERE true` to the `SELECT` to avoid a parsing ambiguity. Before 3.24:
  `INSERT OR IGNORE` then `UPDATE`.
- **Never `INSERT OR REPLACE` as an upsert.** It deletes the conflicting row and
  inserts a new one: unsupplied columns return to their defaults, the rowid can
  change, and a conflict on two unique constraints deletes two rows.
- `INSERT OR IGNORE` also hides `NOT NULL` violations. Use it only where
  skipping the row is the intent.
- **`RETURNING`** (3.35.0) returns rows in arbitrary order and only rows changed
  directly, not by triggers or cascades. Before: `last_insert_rowid()` in the
  same transaction.
- **Bare columns in an aggregate query are accepted** and come from an arbitrary
  row of the group. Write every non-aggregated column in `GROUP BY`.
- Row order without `ORDER BY` is undefined and changes between versions.
  `PRAGMA reverse_unordered_selects = ON` in tests exposes code that depends
  on it.
- `UPDATE` or `DELETE` with `ORDER BY ... LIMIT` needs a special build. Use
  `DELETE FROM t WHERE id IN (SELECT id FROM t ORDER BY ... LIMIT n)`.
- **Chunk parameter lists**: 999 parameters before 3.32, 32766 after, 100 on D1.
  Or bind one JSON array: `WHERE id IN (SELECT value FROM json_each(?1))`.
- Recursive CTEs: `UNION` rather than `UNION ALL` when the graph may have
  cycles, plus a `LIMIT` as a stop.
- An external-content FTS5 table does not stay in sync by itself: maintain it
  with triggers.
- No `TRUNCATE` (use `DELETE FROM t`), no `ILIKE`, no `::` casts, no arrays, no
  `DISTINCT ON`, no interval type (use date modifiers:
  `datetime(x, '+1 day')`).

## Operations

- **Good fit**: data on the same machine as the application, low write
  concurrency, one file. **Poor fit**: clients separated from the data by a
  network, many simultaneous writers.
- **Never put a live database on a network filesystem** (NFS, SMB, a
  share-backed container volume): locking there is unreliable and corrupts.
- **Back up through SQLite, never by copying the file of a running app**:
  `VACUUM INTO 'file'` (3.27), the backup API or `.backup`, Litestream. A copy
  taken mid-transaction or without the `-wal` file is corrupt or stale.
- When recreating a database, delete the main file, `-wal` and `-shm` together.
  A stale WAL is replayed into the new file.
- Documented causes of corruption: deleting or renaming a hot journal or WAL,
  two copies of SQLite linked into one process, a connection used across
  `fork()`, `synchronous = OFF`, storage that ignores sync requests.
- A WAL-reset race exists in 3.7.0 to 3.51.2 (fixed in 3.51.3) and needs two
  connections writing or checkpointing at the same instant. One writer
  connection per file avoids the trigger inside a process.

## Hosted and replicated SQLite

- **Cloudflare D1**: no interactive transactions (`db.batch([...])` is the
  transaction), 100 bound parameters per query, foreign keys always enforced
  (only `defer_foreign_keys` is available), one thread per database, so large
  updates and deletes are chunked. Limits change: read the current page.
- **Litestream**: asynchronous backup. A crash can lose the last second or so.
  Needs WAL and a busy timeout.
- **LiteFS**: one primary takes all writes; replicas are read-only and lag. The
  replica rules in [distributed-data.md](distributed-data.md#replicas-and-failover) apply.
- **libSQL and Turso** add SQL that stock SQLite rejects (an extended
  `ALTER COLUMN`, `BEGIN CONCURRENT` under an MVCC mode). Do not write it for
  plain SQLite, and do not assume it is absent on Turso.

## Security

SQLite has no users or grants. The controls are who can open the file and what
the connection allows.

- **Injection applies in full to an embedded database.** Bind values with `?`,
  `?NNN` or `:name`; choose identifiers from a fixed list. See
  [security.md](security.md#injection).
- **Android**: values go through `selectionArgs`, never concatenated into
  `selection`, `rawQuery` or `execSQL`. A `ContentProvider` receives selection,
  projection and sort strings from other apps: keep it unexported unless it must
  be shared, and build queries with `SQLiteQueryBuilder` in strict mode.
- **A database file from elsewhere is untrusted input.** Its schema can hold
  views, triggers and expressions that run when queried. For such files:
  `PRAGMA trusted_schema = OFF`, `PRAGMA quick_check` before use, no mmap.
- **Never pass a user-supplied path to `ATTACH` or `VACUUM INTO`.** Keep
  extension loading off; the SQL function `load_extension()` is reachable
  through injection.
- Encryption at rest needs a page-level extension (SQLCipher, SEE). The key is
  never built into SQL from input.
- Cap user search patterns in length and escape `%` and `_`.

## Reading a plan

`EXPLAIN QUERY PLAN <statement>` does not run the statement. Read it on the
SQLite version of the target. The text format is for people and changes between
versions (older output says `SCAN TABLE t`): never parse it in code.

| Output | Meaning |
| --- | --- |
| `SCAN t` | Full table scan |
| `SCAN t USING INDEX i` | Whole index walked, usually for an `ORDER BY` |
| `SEARCH t USING INDEX i (a=? AND b>?)` | Index search, then a table lookup per row |
| `SEARCH t USING COVERING INDEX i (...)` | Answered from the index alone |
| `SEARCH t USING INTEGER PRIMARY KEY (rowid=?)` | Direct lookup by key |
| `USE TEMP B-TREE FOR ORDER BY` (or `GROUP BY`, `DISTINCT`) | A sort that an index could remove |
| `SEARCH t USING AUTOMATIC ... INDEX` | A throw-away index built for this statement: a permanent index is missing |
| `MULTI-INDEX OR` | An `OR` served by several index searches |
| `CORRELATED SCALAR SUBQUERY` | Re-run for every outer row |

The parenthesised terms after the index name are the access predicates. A
condition absent from them is filtered after the row is read.

## Tells of generated SQL

| Pattern | Problem | Write |
| --- | --- | --- |
| `REFERENCES` or `ON DELETE CASCADE` with no `PRAGMA foreign_keys = ON` | Not enforced | Per-connection pragma, verified |
| `PRAGMA foreign_keys` set once at creation, or inside a migration callback or transaction | Lost on the next connection; no-op in a transaction | Connection hook |
| `VARCHAR(50)`, `DATETIME`, `BOOLEAN`, `DECIMAL(10,2)`, `UUID` as if enforced | Affinity only | `CHECK`, or `STRICT` with its six types |
| `ALTER COLUMN ... TYPE`, `MODIFY COLUMN`, `ADD CONSTRAINT ... FOREIGN KEY`, `ADD PRIMARY KEY` | Not supported | Table rebuild |
| Rebuild as rename old, create new, copy, drop | References rewritten to the temporary name | Create new, copy, drop old, rename new |
| `ADD COLUMN ... NOT NULL` with no default, with `DEFAULT CURRENT_TIMESTAMP`, or `UNIQUE` | Rejected | Nullable or constant default, backfill, separate index |
| `INTEGER PRIMARY KEY AUTOINCREMENT` everywhere | Extra write per insert | `INTEGER PRIMARY KEY` |
| `INT`, `BIGINT` or `SERIAL PRIMARY KEY` | No rowid alias, no automatic id | `INTEGER PRIMARY KEY` |
| Text or composite primary key without `NOT NULL` | NULL accepted | Add `NOT NULL` |
| `NOW()`, `ILIKE`, `::type`, `TRUNCATE`, `DISTINCT ON`, `INTERVAL`, `gen_random_uuid()` | PostgreSQL dialect | `CURRENT_TIMESTAMP`, `LIKE` or `COLLATE NOCASE`, `CAST()`, `DELETE FROM`, date modifiers, id from the application |
| `AUTO_INCREMENT`, `ON DUPLICATE KEY UPDATE`, `INSERT IGNORE`, `ENUM`, backticks, `IF()`, `DATE_ADD` | MySQL dialect | `INTEGER PRIMARY KEY`, `ON CONFLICT DO UPDATE`, `INSERT OR IGNORE`, `CHECK (x IN (...))`, `iif()`, date modifiers |
| `INSERT OR REPLACE` as upsert | Deletes the row first | `ON CONFLICT DO UPDATE` |
| `"text"` string literals | Silently a string or a column | Single quotes |
| `BEGIN`, read, then write | `SQLITE_BUSY` on upgrade | `BEGIN IMMEDIATE` |
| No busy timeout; "database is locked" treated as fatal | Immediate failure under contention | Timeout, roll back, retry the transaction |
| WAL, `synchronous` or cache pragmas set once | Revert per connection | Preamble on every open |
| `RETURNING`, `STRICT`, `->>`, window functions, `RIGHT JOIN`, `DROP COLUMN` on a phone | Newer than the bundled SQLite | Check the floor table, or bundle SQLite |
| More than 999 `?` in one statement | Limit on older versions | Chunk, or `json_each(?)` |
| Row-by-row inserts in autocommit | One commit per row | One transaction per batch |
| `LIKE '%x%'` expecting an index | Always scans | FTS5 |
| `VACUUM` or `PRAGMA journal_mode` inside a transaction | Fails or does nothing | Run outside |
| Copying the `.db` file as a backup; deleting `.db` but not `-wal` | Corrupt or stale copy | `VACUUM INTO`, backup API; delete all three |
| `fallbackToDestructiveMigration()`, `onDatabaseDowngradeDelete` in production | Deletes user data | Real migrations with tests |
| `$var` interpolated into `rawQuery`, `execute`, `customSelect` | Injection | Bound arguments |
| `bool` or `DateTime` passed to sqflite | Unsupported types | 0/1, integer or ISO string |
| `BEGIN` / `COMMIT` sent to D1 | No interactive transactions | `batch()` |

Sources: sqlite.org documentation (datatype3, quirks, stricttables,
lang_altertable, foreignkeys, wal, lang_transaction, isolation, pragma,
optoverview, partialindex, expridx, rowvalue, eqp, lang_upsert, lang_conflict,
howtocorrupt, useovernet, backup, security, whentouse, changes); Android SQLite
package summary and performance guide; Room, Drift, sqflite and GRDB
documentation; Litestream, LiteFS, Turso and Cloudflare D1 documentation.
Links in [sources.md](sources.md).
