# Schema changes and migrations

Use when writing or reviewing a migration, a backfill, or any change to a table
that already holds data or is used by running code. Lock levels, rewrite rules
and online syntax differ per engine: always read the engine file as well
([postgresql.md](postgresql.md#schema-changes), [mysql.md](mysql.md#schema-changes),
[sqlite.md](sqlite.md#schema-changes)).

Sections: [two questions](#two-questions) · [process rules](#process-rules) ·
[expand and contract](#expand-and-contract) · [change by change](#change-by-change) ·
[backfills](#backfills) · [rollback](#rollback) · [destructive changes](#destructive-changes) ·
[tooling](#tooling) · [client apps with a local database](#client-apps-with-a-local-database)

## Contents

- Two questions
- Process rules
- Expand and contract
- Change by change
- Backfills
- Rollback
- Destructive changes
- Tooling
- Client apps with a local database

## Two questions

Every schema change has to pass both. They fail independently.

1. **Can the code that is running right now survive it?** During a deploy, old
   and new application versions run against the same database: for minutes on a
   rolling deploy, for months when clients are mobile apps. A database row written
   by the new version may be read by the old one a moment later. So a change is
   safe only if both versions work before, during and after it. A rollback is the
   same problem in reverse: the old code must be able to read what the new code
   wrote.
2. **What does the statement do to a large, busy table?** Which lock it takes,
   whether it rewrites or scans the table, how long that lasts at production
   size, and what queues behind it. A statement that is instant on a development
   database can block every query on the table in production.

A migration tested on an empty or idle database has answered neither.

## Process rules

- **Every change is a migration file in the repository**, applied by the tool, in
  order, in every environment. No manual DDL on a server. A hotfix applied by
  hand is drift that the next migration will run into.
- **Never edit a migration that has been applied anywhere shared.** Tools record
  applied versions and often checksums: an edited file is skipped or makes
  environments diverge. Add a new migration. A file that exists only on your
  branch and your database can still be rewritten.
- **One concern per migration.** One table, one lock-taking step where the table
  is busy. A file that fails halfway is hard to rerun, and several exclusive
  locks held together invite deadlocks.
- **Schema change and data backfill are separate migrations**, and the backfill
  never runs inside the transaction that altered the table: the `ALTER`'s lock is
  held until that transaction ends.
- **Relax before, tighten after.** Loosen a constraint (drop `NOT NULL`, widen a
  type) before the code that needs it deploys. Tighten (add `NOT NULL`, add a
  check, shrink a type) only after all running code already complies and the
  data has been fixed.
- **Fail fast on locks.** Set a short lock timeout before DDL and retry, rather
  than waiting. A DDL statement that waits for its lock makes every later query
  on the table wait behind it.
- **Make migrations safe to re-run**: `IF NOT EXISTS` / `IF EXISTS`, explicit
  index and constraint names. Essential where DDL is not transactional (MySQL) or
  for statements that cannot run in a transaction.
- **Plain SQL or the migration DSL, not application models.** The model changes
  later and the old migration then behaves differently.
- **Reference data the code depends on** (status codes, currencies, roles) is
  part of the schema: change it through migrations. Sample and test data is seed
  data: keep it out of migrations.
- **Say which engine version the migration needs** when it uses a
  version-dependent feature.

## Expand and contract

Any change that old code cannot tolerate is split into steps that it can.

**Compatible with running code** (one step): add a table; add a nullable column
or one with a constant default; add an index (built online); remove `NOT NULL`;
widen a type where the engine does it in place; add a constraint that all
existing rows and writers already satisfy (using the engine's validate-later
form).

**Not compatible** (needs the sequence below): rename a column or table; drop a
column or table; change a type; add `NOT NULL` or a new required column; tighten
a constraint; change the meaning of a column; rename or remove an enum value.

### Rename a column or change its type

1. **Expand**: add the new column, nullable.
2. **Dual-write**: deploy code that writes both columns (or a trigger that keeps
   them in sync). Reads still use the old column.
3. **Backfill** old rows in batches, idempotently (`WHERE new_col IS NULL`). For a
   type change, first prove every existing value converts.
4. **Verify** zero mismatching rows; add the constraints and indexes the old
   column had, online.
5. **Switch reads**: deploy code that reads the new column, still writing both.
   This is the last cheap rollback point.
6. **Stop writing** the old column; make the ORM ignore it.
7. **Contract**: drop the old column in a later release.

A table rename follows the same list with a new table; a lighter alternative is
to rename and leave a view under the old name for a transition period (test that
writes through the view work on your engine).

Never give an existing column a new meaning, and never re-create a dropped name
with different semantics while old rows or old code remain.

### Drop a column

1. Release N: remove every read and write of the column in code, and tell the ORM
   to ignore it. ORMs cache the column list at start-up; a process started before
   the drop still names the column in its SQL.
2. Release N+1: drop the column. Recreate dependent views first.

### Add a required column

1. Add it nullable (or with a constant default).
2. Deploy code that always writes it.
3. Backfill existing rows in batches.
4. Add `NOT NULL` using the engine's online recipe.

`ADD COLUMN ... NOT NULL` with no default fails on a non-empty table and breaks
inserts from code that does not know the column yet.

### New enum or status value

Old code may not handle a value it has never seen. Deploy code that can read the
new value before anything writes it.

**The contract step is part of the task.** A schema left half-migrated (two
columns, a sync trigger, a compatibility view) is worse than either end state.
State the remaining steps in the delivery note.

## Change by change

| Change | Danger | Safe sequence |
| --- | --- | --- |
| Add nullable column | Brief exclusive lock that can queue behind a long transaction | Lock timeout and retry |
| Add column with default | Table rewrite when the default is volatile or an expression (engine-dependent) | Constant default, or add nullable → set default → backfill |
| Add `NOT NULL` | Fails on existing NULLs; full scan under a blocking lock | Backfill first, then the engine's validate-later recipe |
| Rename column or table | Old code breaks at once | Expand and contract, or a compatibility view |
| Change column type | Table rewrite under lock | New column, dual-write, backfill, switch, drop |
| Drop column or table | Running code and ORM caches break; data is gone | Stop using it first; drop a release later |
| Add index | Plain build blocks writes for its whole duration | The engine's online build, outside a transaction, named |
| Add unique constraint | Fails on duplicates; index built under lock | Find and resolve duplicates; build the unique index online; attach |
| Add foreign key | Validating existing rows blocks writes on both tables | Index the referencing column; add unvalidated then validate, where the engine allows |
| Add `CHECK` | Full scan under lock | Unvalidated then validate, where the engine allows |
| Change a default | Old processes still write the old default | Set the value explicitly in code first |
| Int → bigint key | Rewrites the table and every table that references it | New column with sync, backfill, swap; several releases |
| `TRUNCATE` | Irreversible in practice; exclusive lock; cascades on some engines | Explicit approval only |
| Several DDL statements in one file | Partial application where DDL is not transactional | One concern per file; idempotent statements |

Engine summary (details in the engine files):

- **PostgreSQL**: DDL is transactional. Most `ALTER TABLE` takes a lock that
  blocks reads; `CREATE INDEX CONCURRENTLY`, `NOT VALID` + `VALIDATE CONSTRAINT`
  and constant-default `ADD COLUMN` are the online forms.
- **MySQL**: every DDL statement commits implicitly, so a migration is not atomic.
  State `ALGORITHM=INSTANT` or `ALGORITHM=INPLACE, LOCK=NONE` so the statement
  fails rather than silently copying the table; use an online schema-change tool
  for the rest. A long-running transaction blocks DDL through the metadata lock.
- **SQLite**: `ALTER TABLE` supports only a few changes; everything else is a
  table rebuild inside a transaction, with foreign key enforcement handled
  explicitly. One writer at a time, so every migration blocks writes.

## Backfills

A backfill is a data change over many rows. One statement over the whole table
holds row locks until commit, bloats the log, lags replicas and cannot resume.

- **Batches by primary-key range**, each batch its own short transaction:
  ```sql
  UPDATE orders SET total_minor = round(total * 100)
  WHERE id > :last_id AND id <= :last_id + 1000 AND total_minor IS NULL;
  ```
- **Idempotent**: the `IS NULL` (or "not yet converted") guard makes a re-run a
  no-op.
- **Resumable**: record the last key done.
- **Throttled**: pause between batches; back off when replica lag or lock waits
  rise.
- **Batch by key range, not by `OFFSET`** or `LIMIT` without a key, which rescan
  the rows already done.
- **Finished before anything depends on it**: a later migration that adds
  `NOT NULL` first checks that no unconverted rows remain.
- New rows written during the backfill must already be correct: deploy the
  dual-write (or trigger) before starting.
- A small table can be backfilled in one statement. Say how small.

The same rules apply to mass deletes (retention jobs, purges) and to any one-off
data fix.

## Rollback

- **Plan to roll forward.** After the read switch or any destructive step, a down
  migration loses data written since.
- **Write a `down` for what can truly be reversed** (add column, add index, add
  table) if the project uses them, and test it. For the rest, say plainly that
  the step is irreversible and what the recovery path is.
- **Rolling back code must not require rolling back schema.** That is what the
  expand phase buys: the old release still works against the expanded schema.
- Dropping the new column to "undo" an expand after writes have started discards
  those writes.

## Destructive changes

`DROP TABLE`, `DROP COLUMN`, `TRUNCATE`, `DELETE` or `UPDATE` without a narrow
`WHERE`, shrinking a type, a migration reset.

- Name the statement and what it destroys, and get an explicit yes for that
  statement on that database.
- A tested backup that lives outside the thing being changed, and a stated way to
  restore.
- Prefer a reversible first step: rename the table or column and wait a release
  before dropping; revoke access before deleting.
- Reset, push, clean and "re-create the database" commands of migration tools
  are for a disposable local database only.

## Tooling

Lint migrations in CI where a linter exists for the engine; they encode the
tables above and do not get tired.

| Tool | Engines | Catches |
| --- | --- | --- |
| squawk | PostgreSQL | Blocking DDL, missing `CONCURRENTLY` or `NOT VALID`, renames and drops, missing timeouts, risky types |
| strong_migrations | PostgreSQL, MySQL, MariaDB (Rails) | Blocks unsafe operations at migrate time and prints the safe sequence |
| Atlas lint | PostgreSQL, MySQL, SQLite | Destructive, data-dependent and backward-incompatible changes, table rewrites |
| Skeema | MySQL, MariaDB | Refuses destructive diffs by default; charset, engine, duplicate index and key-headroom lint |
| sqlfluff | Many | Style and structure only; not a safety linter |

A declarative diff tool cannot tell a rename from drop-and-add: read what it
generated. Test migrations on a copy with production-sized data **and**
concurrent traffic; an idle snapshot has nothing to block.

## Client apps with a local database

Mobile and desktop apps (SQLite through Room, Drift, sqflite, GRDB, Core Data)
migrate on each user's device, at app start, from whatever version that user last
ran.

- Every released schema version must migrate to the current one. Keep every
  migration step; test upgrades from the oldest version still in the field, not
  only from the previous one.
- Export and commit the schema of each version so migration tests have something
  to compare against.
- A destructive fallback (drop and recreate when a migration is missing) deletes
  user data. Acceptable only for a pure cache of server data.
- Run the migration in one transaction; a failed migration must leave the old
  schema intact, not a half-migrated file.
- The server-side API must stay compatible with old app versions for as long as
  they are in use: the "old code" in the two questions above is every app version
  not yet updated.

Sources: Kleppmann, *DDIA*, ch. 4; Karwin, *SQL Antipatterns* 2nd ed., ch. 24;
Fowler, "Evolutionary Database Design" and "ParallelChange"; strong_migrations;
GitLab database migration guides; Stripe "Online migrations at scale"; squawk,
Atlas and Skeema documentation. Links in [sources.md](sources.md).
