# MySQL (InnoDB)

Engine-specific rules. Read with the general references; this file only adds what
is particular to MySQL. Baseline 2026-11-20: **8.0 reached end of life in April
2026**. Supported long-term lines are **8.4 LTS** and **9.7 LTS**; innovation
releases now use calendar versions (26.x). Assume 8.4 or 9.7 unless the project
says otherwise, and check with `SELECT VERSION();`. MariaDB is a different
engine with its own features (`RETURNING`, a `UUID` type, different collations
and JSON handling): confirm which one is running before applying this file.

Sections: [version gates](#version-gates) · [server settings that change correctness](#server-settings-that-change-correctness) ·
[types](#types) · [the clustered primary key](#the-clustered-primary-key) ·
[indexes](#indexes) · [foreign keys](#foreign-keys) · [queries](#queries) ·
[transactions and locks](#transactions-and-locks) · [schema changes](#schema-changes) ·
[replication](#replication) · [security](#security) · [reading a plan](#reading-a-plan) ·
[tells of generated SQL](#tells-of-generated-sql)

## Contents

- Version gates
- Server settings that change correctness
- Types
- The clustered primary key
- Indexes
- Foreign keys
- Queries
- Transactions and locks
- Schema changes
- Replication
- Security
- Reading a plan
- Tells of generated SQL

## Version gates

| Behavior | Version |
| --- | --- |
| `CHECK` constraints enforced (parsed and ignored before) | 8.0.16 |
| Functional key parts; multi-valued (JSON array) indexes | 8.0.13; 8.0.17 |
| Hash join; `EXPLAIN ANALYZE` | 8.0.18 |
| Row alias in upserts (`VALUES (...) AS new`); `VALUES(col)` deprecated | 8.0.19; 8.0.20 |
| `INSTANT` add column anywhere, drop column, rename column | 8.0.29 |
| Foreign key must reference a full unique key; `mysql_native_password` disabled by default | 8.4 |
| Inline column `REFERENCES` **enforced** (silently ignored before); `mysql_native_password` removed | 9.0 |
| Instant-DDL row-version limit 255 (64 before) | 9.1 |
| `gtid_mode=ON` and `EXPLAIN` tree format by default | 9.5 |
| Foreign keys enforced in the SQL layer (cascades visible in the binary log); `MD5()`/`SHA1()` moved to an optional component | 9.6 |
| Cascades can fire child triggers (`enable_cascade_triggers`, off by default) | 9.7 |

Never present: `RETURNING`, partial indexes, `CREATE INDEX CONCURRENTLY`,
`ON CONFLICT`, `FULL OUTER JOIN`, `NULLS FIRST/LAST`, transactional DDL, deferred
constraints, a native UUIDv7 generator.

## Server settings that change correctness

- **InnoDB only.** MyISAM has no transactions, no foreign keys and table locks.
- **Never relax `sql_mode` to make a statement pass.** The default includes strict
  mode and `ONLY_FULL_GROUP_BY`. Without strict mode a bad value is silently
  adjusted: long strings truncated, numbers clipped, `'abc'` stored as `0`,
  invalid dates stored as `0000-00-00`. Check `SELECT @@SESSION.sql_mode;` because
  installers, option files and ORMs override the default. A schema that needs a
  relaxed mode is a finding.
- **Strict mode does not protect a `WHERE`.** `WHERE varchar_col = 0` matches
  every row whose text is not numeric.
- **Character set `utf8mb4`**, spelled that way. `utf8` is an alias for the
  3-byte `utf8mb3`, which cannot store emoji and is deprecated.
- **The default collation `utf8mb4_0900_ai_ci` is case- and accent-insensitive.**
  `=`, `UNIQUE`, `GROUP BY` and `DISTINCT` treat `'abc'`, `'ABC'` and `'äbc'` as
  equal. Right for names; wrong for tokens, codes, hashes and case-sensitive
  logins: give those columns `utf8mb4_0900_as_cs` or `utf8mb4_bin`.
- **Joined or compared columns need the same character set and collation.** A
  mismatch is either error 1267 or an implicit conversion that disables the
  index. Tables created at different times (5.7 dumps use `_general_ci`) are the
  usual cause. Do not introduce `utf8mb4_general_ci` out of habit; match the
  schema.
- **Time zone.** `TIMESTAMP` converts between the session `time_zone` and UTC and
  ends in January 2038. `DATETIME` stores what it is given, no conversion. Set
  the session zone explicitly (`SET time_zone = '+00:00'`).
- **Lowercase schema and table names only.** Table-name case sensitivity depends
  on the operating system and cannot be changed after initialization.

## Types

- **Integers**: `BIGINT UNSIGNED` (or `BIGINT`) for keys of tables that grow. Child
  columns must match the parent's type **and sign**. Write `INT`, not `INT(11)`;
  display width is deprecated and never limited anything.
- **`BOOLEAN` is `TINYINT(1)`**: it accepts 2. Add `CHECK (col IN (0, 1))`.
- **Money**: `DECIMAL(p, s)` or integer minor units. Never `FLOAT`/`DOUBLE`.
- **Strings**: `VARCHAR(n)` with a real `n`. Limits to know: an index key holds at
  most 3072 bytes (768 `utf8mb4` characters); growing a `VARCHAR` across 255
  bytes (63 `utf8mb4` characters) is a table copy, so size above that from the
  start if the column may grow.
- **`TEXT`/`BLOB`**: stored off-page, need a prefix length to index, sort on their
  first 1024 bytes only. Keep them out of hot rows and `SELECT *`.
- **Dates and times**: `DATETIME(6)` holding UTC for instants (default precision
  is whole seconds, and extra digits are **rounded**, not truncated). `TIMESTAMP`
  only where the 2038 limit is accepted knowingly; never for birthdays, expiry
  dates or schedules. Use `NULL` for "no date", never `0000-00-00`.
  ```sql
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)
  ```
- **`ENUM`**: stored as a position. `ORDER BY` follows definition order, not the
  text; appending a member is instant, inserting or removing one copies the
  table. Only for a short, stable list. Otherwise `VARCHAR` + `CHECK` or a lookup
  table.
- **`JSON`**: validated, binary, but not directly indexable. Promote what you
  query to a generated column and index it:
  ```sql
  ALTER TABLE customer
    ADD COLUMN email VARCHAR(191) GENERATED ALWAYS AS (profile->>'$.email') VIRTUAL,
    ADD INDEX ix_customer_email (email);
  ```
  JSON strings compare case-sensitively. Arrays can use a multi-valued index
  (`CAST(col->'$.ids' AS UNSIGNED ARRAY)`), which serves only `MEMBER OF`,
  `JSON_CONTAINS` and `JSON_OVERLAPS`.
- **UUID**: `BINARY(16)`, never `CHAR(36)`. `UUID()` returns version 1;
  `UUID_TO_BIN(u, 1)` reorders it by time (read back with `BIN_TO_UUID(b, 1)`).
  For a time-ordered primary key generate UUIDv7 in the application.
- **`AUTO_INCREMENT`** values are never gapless: rollbacks, `INSERT IGNORE` and
  the update path of an upsert all burn values. `SERIAL` here means `BIGINT
  UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE`: write the type out.

## The clustered primary key

Every InnoDB table **is** its primary key: rows are stored in key order, and
every secondary index entry carries the primary key columns.

- **Every table has an explicit primary key.** Without one InnoDB uses a hidden
  row id, row-based replication scans to find rows, and online schema-change
  tools refuse the table.
- **Keep it short.** A wide key (a long string, a composite of several columns)
  is copied into every secondary index.
- **Insert in key order.** A random key (UUIDv4, a hash, a natural string) splits
  pages across the whole table. Use auto-increment or a time-ordered UUID. A
  composite key such as `(tenant_id, id)` is right when rows are always read by
  that prefix.
- A lookup through a secondary index is two tree descents unless the index
  covers the query (`Extra: Using index`).
- Do not append the primary key to a secondary index by hand; it is already
  there and the optimizer uses it.

## Indexes

- **No partial indexes.** Emulate "unique among active rows" with a generated
  column that is `NULL` for excluded rows (a unique index allows many NULLs):
  ```sql
  ALTER TABLE subscription
    ADD COLUMN active_user_id BIGINT UNSIGNED
      GENERATED ALWAYS AS (IF(status = 'active', user_id, NULL)) VIRTUAL,
    ADD UNIQUE KEY uq_subscription_active_user (active_user_id);
  ```
- **Expression index**: a functional key part in double parentheses, matched only
  by the same expression: `ADD INDEX ix ((LOWER(email)))`. With a
  case-insensitive collation `LOWER()` is unnecessary in the first place.
- **Descending and invisible indexes** exist (8.0+). Make an index invisible
  before dropping it: the optimizer ignores it but it is still maintained, so
  reverting is instant.
- **Prefix indexes** (`col(20)`) cannot serve `ORDER BY` or cover a query, and a
  unique prefix index enforces uniqueness of the prefix only.
- **`FULLTEXT`**: `MATCH()` must name exactly the indexed columns; rows are
  searchable only after commit; short words are skipped; adding the first one
  rebuilds the table and blocks writes.
- Index merge (`type: index_merge`) across `AND` conditions is a prompt to build
  one composite index. Skip scan exists but only pays when the leading column has
  few distinct values.
- Histograms (`ANALYZE TABLE ... UPDATE HISTOGRAM ON col`) help the optimizer with
  skewed, unindexed columns at no write cost, but go stale.

## Foreign keys

- **Declare them at table level, naming the referenced columns**:
  ```sql
  CREATE TABLE order_item (
    id       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    KEY ix_order_item_order (order_id),
    CONSTRAINT fk_order_item_order FOREIGN KEY (order_id)
      REFERENCES orders (id) ON DELETE RESTRICT
  ) ENGINE=InnoDB;
  ```
  The inline form `order_id BIGINT REFERENCES orders(id)` creates **no
  constraint** up to 8.4 (no error, no warning) and a real one from 9.0. Check
  with `SHOW CREATE TABLE`.
- MySQL creates the child index if none exists. Declare and name it yourself.
- The parent columns must be a full primary or unique key (required from 8.4).
  Types, signedness, character set and collation must match exactly.
- `NO ACTION` equals `RESTRICT`; there are no deferred constraints; `SET DEFAULT`
  is rejected.
- **Limits**: no foreign keys on partitioned tables; cascades do not fire
  triggers (opt-in from 9.7) and, before 9.6, do not appear in the binary log, so
  change-capture consumers never see cascaded rows.
- **`SET foreign_key_checks = 0` is never re-checked.** Rows written while it is
  off stay orphaned when it is turned back on. Use it only around a bulk load of
  verified data.
- **At scale they have a cost**: each child write takes a shared lock on the
  parent row; adding one to an existing table is a copy unless checks are off;
  gh-ost and Spirit refuse tables that have them. Teams that run without them
  need a stated compensating check
  ([schema-design.md](schema-design.md#foreign-keys)). Default: keep them.

## Queries

- **Upsert**: `INSERT ... ON DUPLICATE KEY UPDATE` with the row alias.
  ```sql
  INSERT INTO page_view (page_id, day, views)
  VALUES (?, ?, 1) AS new
  ON DUPLICATE KEY UPDATE views = views + new.views;
  ```
  It has no conflict target: on a table with several unique keys it updates one
  matching row and which one is undefined. Affected rows: 1 inserted, 2 updated,
  0 unchanged.
- **Not `REPLACE INTO`**: it deletes the conflicting row and inserts a new one.
  Unlisted columns reset to defaults, the id changes, cascades run.
- **Not `INSERT IGNORE` to skip duplicates**: it also turns truncation, `NOT
  NULL`, foreign key and `CHECK` failures into warnings. Use a no-op upsert
  (`ON DUPLICATE KEY UPDATE id = id`) or handle error 1062.
- **No `RETURNING`.** `LAST_INSERT_ID()` is per connection and, after a multi-row
  insert, is the id of the first row. For non-auto-increment keys generate the
  value before the insert.
- **Keyset pagination: write the expanded form.** A row comparison
  `(a, b) < (?, ?)` is evaluated correctly but not used as a full index range.
  ```sql
  -- KEY ix_orders_created (created_at, id)
  SELECT id, created_at, total FROM orders
  WHERE created_at < ? OR (created_at = ? AND id < ?)
  ORDER BY created_at DESC, id DESC LIMIT 20;      -- EXPLAIN: type=range
  ```
- **`GROUP BY` does not sort.** Add `ORDER BY`. Select only grouped columns and
  aggregates; `ANY_VALUE()` silences error 1055 without choosing a row.
- **Compare a column with its own type.** A string column compared with a number
  is compared as floating point: no index, and `'1abc' = 1` is true. Watch driver
  parameters bound as numbers for `VARCHAR` keys.
- **Recursive CTEs** stop at `cte_max_recursion_depth` (1000) and take column
  types from the anchor: `CAST` a growing string to its final width there.
- **`COUNT(*)`** scans an index (InnoDB keeps no row count). `SQL_CALC_FOUND_ROWS`
  is deprecated; fetch `LIMIT n + 1` to learn whether a next page exists.
- `GROUP_CONCAT` truncates at 1024 bytes with only a warning. Double quotes are
  string literals and `||` is logical OR unless the SQL mode says otherwise: use
  single quotes, backticks and `CONCAT()`.
- There is no query cache (removed in 8.0).

## Transactions and locks

- **Repeatable read (default) is not snapshot isolation.** Plain `SELECT`s read a
  snapshot; `UPDATE`, `DELETE` and locking reads act on the latest committed
  rows. **Lost updates are not detected**: read, compute, write silently
  overwrites a concurrent change. Use one atomic statement, `SELECT ... FOR
  UPDATE`, or a version check.
  ```sql
  UPDATE account SET balance = balance - 100 WHERE id = 7 AND balance >= 100;
  ```
- **Write skew is possible.** Guard an invariant that spans rows with a
  constraint, a `FOR UPDATE` on the rows (or one parent row) that define it, or
  `SERIALIZABLE` plus retry.
- **Locks follow the index scanned, not the rows matched.** A locking read,
  `UPDATE` or `DELETE` whose predicate has no usable index locks every row it
  scans, and under repeatable read also the gaps, blocking inserts. `EXPLAIN`
  writes too; `type: ALL` on a write is a finding.
- Gap locks make "select the missing row `FOR UPDATE`, then insert" from two
  sessions deadlock. Use the upsert or a unique constraint.
- `READ COMMITTED` takes fewer gap locks and deadlocks less, at the price of
  non-repeatable reads. Choose it on purpose.
- **Deadlock (error 1213)**: the whole transaction was rolled back. Retry it.
- **Lock wait timeout (error 1205)**: only the **statement** was rolled back; the
  transaction is still open with its earlier writes and locks. Code that catches
  the error and commits has committed half a transaction. Catch, `ROLLBACK`,
  retry the whole unit. The same holds after a duplicate-key error.
- `FOR UPDATE` and `FOR SHARE` need an explicit transaction (autocommit is on by
  default). `NOWAIT` and `SKIP LOCKED` exist; the latter is for queues only.
- **Long transactions**, even read-only ones, hold metadata locks on every table
  they touched and stop purge of old row versions (history list growth).

## Schema changes

**DDL is not transactional.** Every DDL statement commits the open transaction,
and several statements cannot be rolled back together. A migration with three
`ALTER`s that fails on the third leaves two applied. One DDL statement per
migration step, each safe to re-run. `TRUNCATE` is DDL.

**The metadata lock queue is the outage.** Every `ALTER`, even an instant one,
needs a brief exclusive metadata lock and waits for every transaction that has
touched the table. While it waits, every new query on the table queues behind
it. The default wait is one year.

```sql
SET SESSION lock_wait_timeout = 5;        -- seconds; fail fast, find the blocker
ALTER TABLE orders ADD COLUMN note VARCHAR(200) NULL, ALGORITHM=INSTANT;
```

**State `ALGORITHM` (and `LOCK` for non-instant changes) on every `ALTER`.**
Without them MySQL silently falls back from instant to in-place to a blocking
table copy. With them the statement fails if that level is not possible.

| Change | Cost |
| --- | --- |
| Add a column (constant default), drop or rename a column, set a default, append an `ENUM` member | `ALGORITHM=INSTANT`. Limited to 64 instant column changes per table before a rebuild (255 from 9.1); not on tables with a `FULLTEXT` index or compressed row format |
| Add, drop or rename a secondary index; extend a `VARCHAR` within the same length-byte class | `ALGORITHM=INPLACE, LOCK=NONE`: no rebuild, writes continue |
| Change `NULL` ↔ `NOT NULL`, add or change the primary key, `OPTIMIZE TABLE` | In place but **rebuilds** the table: writes continue, replicas lag for the duration |
| Change a column's data type, shrink a `VARCHAR` or cross 255 bytes, `CONVERT TO CHARACTER SET`, add a `FULLTEXT` index, repartition | **Blocks writes** for the whole operation: use an online schema-change tool |
| Add a foreign key | In place only with `foreign_key_checks=0`; otherwise a copy |

- Native online DDL has no throttle; a rebuild doubles disk use; the replica
  starts the DDL only after the primary finishes and lags for its whole duration.
- **External tools** (gh-ost, pt-online-schema-change, Spirit, Vitess online DDL)
  copy the table in throttled chunks and swap. Each has hard limits: a primary
  key is required; gh-ost and Spirit refuse foreign keys and triggers;
  pt-online-schema-change can silently drop rows when adding a unique index over
  duplicates. Read the tool's requirements before choosing.
- **`MODIFY`/`CHANGE` must restate the whole column definition**; anything left
  out (`NOT NULL`, `DEFAULT`, `UNSIGNED`, collation) is dropped. Rename with
  `RENAME COLUMN`. A rename does not update views, stored programs or generated
  columns that mention the old name.
- **`NOT NULL` on an existing column**: backfill first, then alter (a rebuild).
  A new `NOT NULL` column needs a `DEFAULT`; an expression default forces a
  rebuild.
- **Unique index**: check for duplicates first; the build fails on them, even on
  a duplicate that existed only briefly during the build.
- **Backfill** in primary-key ranges, one short transaction per batch. A huge
  single `UPDATE` reaches each replica as one transaction.
- **`utf8mb3` → `utf8mb4`** is a planned migration: index byte limits change, the
  conversion blocks writes, both sides of every string join and foreign key must
  convert together, and the connection character set must change too.
- Before a major upgrade run MySQL Shell's `util.checkForServerUpgrade()`.

## Replication

- Row-based binary logging is the default and the only form to design for. Keep
  `binlog_row_image=FULL` for schema-change and change-capture tools.
- Statements that are non-deterministic are still worth avoiding in writes:
  `UUID()`, `RAND()`, `SYSDATE()`, `UPDATE`/`DELETE ... LIMIT` without `ORDER BY`.
- A transaction replicates as one unit after it commits: keep them small.
- **Replica reads are stale.** For read-your-own-write, read from the primary or
  wait for the transaction's GTID on the replica
  (`WAIT_FOR_EXECUTED_GTID_SET(gtid, timeout)`; always pass a timeout).
- Group Replication adds rules: a primary key on every table, InnoDB only, and in
  multi-primary mode no cascading foreign keys and no `SERIALIZABLE`.

## Security

- One account per application with only the DML it needs; no `ALL`, no
  `GRANT OPTION`, no `'user'@'%'` when hosts are known; a separate account for
  migrations.
- `caching_sha2_password` accounts and TLS with a verified server certificate
  (`--ssl-mode=VERIFY_IDENTITY`). The client default silently falls back to
  plaintext.
- Views and routines default to `SQL SECURITY DEFINER`: they run with the
  definer's privileges whoever calls them. Use `SQL SECURITY INVOKER` or a
  low-privilege definer; never leave a `root` definer from a dump.
- Leave `LOAD DATA LOCAL` off.
- Use `SHA2()`, not `MD5()`/`SHA1()`, for checksums; password hashing belongs in
  the application.

## Reading a plan

`EXPLAIN FORMAT=TRADITIONAL` for the table form (from 9.5 the default output is
the tree form). `EXPLAIN ANALYZE` executes the statement, including writes.

- `type`, best to worst: `const`, `eq_ref`, `ref`, `range`, `index` (whole index
  scanned), `ALL` (whole table). `index` and `ALL` on a large table are findings
  unless intended.
- `key` is the chosen index; `key_len` shows how many key parts are used for
  access; `rows` × `filtered` estimates the rows that survive.
- `Extra`: `Using index` (covering), `Using index condition` (filtered inside the
  index, not a narrower scan), `Using where` (filtered after reading),
  `Using filesort` (a sort step), `Using temporary` (a temp table),
  `Using join buffer (hash join)` (a join with no usable index).
- `EXPLAIN` mentions indexes so readily that it gives false comfort: check
  `key_len` and `rows`, not just that `key` is not `NULL`.

## Tells of generated SQL

| Pattern | Problem | Write |
| --- | --- | --- |
| `CHARSET=utf8`, `utf8mb4_general_ci` by habit | 3-byte alias; legacy collation that mixes badly | `utf8mb4`, the schema's collation |
| `INT(11)`, `TINYINT(4)` | Display width is deprecated | `INT`, `TINYINT` |
| `FLOAT`/`DOUBLE` money, `TIMESTAMP` for future dates, `DATETIME` expecting microseconds | Wrong type | `DECIMAL`, `DATETIME`, `DATETIME(6)` |
| `id CHAR(36)` with `UUID()` as primary key | 36 bytes in every index, poor insert order | `BINARY(16)`, time-ordered |
| `col INT REFERENCES t(id)` | Ignored up to 8.4 | Table-level `FOREIGN KEY` |
| `CREATE INDEX ... WHERE`, `CREATE INDEX CONCURRENTLY`, `ON CONFLICT`, `RETURNING`, `ILIKE`, `x::int`, `"identifier"`, `\|\|` | PostgreSQL dialect | Generated column, `ALGORITHM=INPLACE, LOCK=NONE`, `ON DUPLICATE KEY UPDATE`, `LAST_INSERT_ID()`, `LIKE`, `CAST()`, backticks, `CONCAT()` |
| `REPLACE INTO`, `INSERT IGNORE` as upsert | Delete-and-insert; hides errors | `ON DUPLICATE KEY UPDATE` |
| `(a, b) < (?, ?)` for paging | Not an index range | Expanded form |
| Several `ALTER`s inside `BEGIN ... COMMIT` | DDL commits | One statement per step |
| `ALTER TABLE` with no `ALGORITHM`, no timeout | Silent copy; lock pile-up | State both |
| `MODIFY col NEWTYPE` | Drops unstated attributes | Restate the definition |
| `SET sql_mode = ''`, `SET foreign_key_checks = 0` "to make it work" | Hides data errors | Fix the data |
| Catch error 1205 and continue | Half a transaction commits | `ROLLBACK`, retry |
| Read-modify-write without `FOR UPDATE` | Lost update | Atomic statement or lock |

Sources: MySQL 8.4 and 9.7 reference manuals and release notes; Jepsen's MySQL
8.0.34 analysis; gh-ost, pt-online-schema-change, Spirit and Vitess
documentation; Skeema lint options; PlanetScale on UUID keys and foreign keys.
Links in [sources.md](sources.md).
