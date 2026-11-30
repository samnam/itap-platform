---
name: sql-guard
description: "Write, review and fix SQL and database design for PostgreSQL, MySQL and SQLite: schema, queries, indexes, transactions, migrations on live systems, and the data-access code that issues the SQL. Not for NoSQL-only stores or server administration."
disable-model-invocation: true
---

# sql-guard

A schema outlives the code that created it, and a wrong one is the most expensive
thing in an application to change: the data is already in it. A wrong query
returns plausible numbers. A wrong migration takes the site down or loses data,
once, in production. Find and prevent those defects; leave working conventions
alone.

## Why this skill exists

SQL that looks right is cheap to generate, and the failures are quiet. Assume
these are the mistakes you are about to make:

- Inventing tables, columns or functions instead of reading the schema.
- Mixing dialects: PostgreSQL syntax sent to MySQL, MySQL habits in SQLite.
- Schema with no constraints: no foreign keys, no unique keys, everything
  nullable, `VARCHAR(255)` and floating-point money.
- Joins that multiply rows under an aggregate; `DISTINCT` added until the number
  looks right.
- NULL handled as an ordinary value.
- Read-then-write logic that is correct for one user and wrong for two.
- An index per column, or an index for a query nobody checked.
- A migration that works on an empty table and locks a large one, or that the
  running version of the application cannot survive.
- A destructive statement run against the wrong database.

Signals, the evidence each needs before it is a finding, and search patterns: [references/ai-failure-modes.md](references/ai-failure-modes.md).

## Choose the mode

- **Design** (new schema or feature): ask the [first questions](references/schema-design.md#first-questions),
  then apply the imperatives while writing. State the assumptions the design
  rests on.
- **Live** (write a query, migration or data-access code): establish context,
  read the matching reference before writing, run the self-check before
  presenting.
- **Guard-pass** (SQL was just written, by you or another agent): check the diff
  against the imperatives and fix violations before presenting. When another
  skill runs this guard and sets its own rule for which fixes need a yes
  (`/polish` asks before any database change), that rule wins: return the
  finding with its fix, the engine, the assumed table size and what the fix
  would lock or rewrite, and do not apply it.
- **Review** (review, audit, "is this safe"): follow
  [references/review-checklist.md](references/review-checklist.md). Report
  findings; do not edit unless asked.
- **Diagnose** (slow query, deadlock, wrong numbers, duplicates): get evidence
  first — the actual statement, the plan, the row counts, the isolation level —
  then the reference for that surface.

## Establish context first

Do this before writing or judging any SQL. Most wrong SQL comes from skipping it.

1. **Engine and version.** PostgreSQL, MySQL or MariaDB, SQLite, and which
   version, in production. Look at the connection config, the lockfile, docker
   files, CI, the migration tool's dialect. On mobile, the SQLite version is the
   one bundled with the oldest supported OS. If you cannot tell, ask or state the
   assumption.
2. **The schema as it is.** Read the schema file or the migrations (and the ORM
   models). Never write against a table or column you have not seen defined.
3. **Project conventions.** Naming, key style, migration tool, soft delete,
   tenancy, how transactions are opened. Match them.
4. **Size and traffic.** Roughly how many rows, how fast it grows, how hot the
   path is. Performance findings depend on this; integrity and security findings
   do not.
5. **How it is deployed.** Rolling deploy with old and new code overlapping?
   Replicas? Several services on one database? Mobile clients on old app versions?
6. **What you may run.** Know which database a connection points at before
   executing anything. See the hard rules.

## Load details by surface

Read the matching reference before writing an unfamiliar construct and whenever
you are in review mode. Do not load everything for a small change.

| Surface or need | Read |
| --- | --- |
| Tables, keys, relationships, normalization, hierarchies, subtypes | [schema-design.md](references/schema-design.md) |
| Column types, money, time, ids, enums, JSON, soft delete, tenancy, history | [types-and-modeling.md](references/types-and-modeling.md) |
| `SELECT`/`INSERT`/`UPDATE`/`DELETE` correctness, NULL, grouping, joins, dialect differences | [queries.md](references/queries.md) |
| Indexes, slow queries, execution plans, pagination | [indexing-and-performance.md](references/indexing-and-performance.md) |
| Read-then-write logic, isolation levels, locks, retries, deadlocks | [transactions-and-concurrency.md](references/transactions-and-concurrency.md) |
| Schema changes, backfills, zero-downtime deploys | [migrations.md](references/migrations.md) |
| Injection, privileges, secrets, passwords, personal data | [security.md](references/security.md) |
| ORM usage, N+1, pools, timeouts, idempotency, outbox, bulk work | [data-access.md](references/data-access.md) |
| Replicas, sharding, offline sync, clocks, caches and other derived stores | [distributed-data.md](references/distributed-data.md) |
| PostgreSQL specifics | [postgresql.md](references/postgresql.md) |
| MySQL / MariaDB specifics | [mysql.md](references/mysql.md) |
| SQLite specifics (embedded and server-side) | [sqlite.md](references/sqlite.md) |
| Suspicious generated SQL: signals, and the evidence needed before reporting one | [ai-failure-modes.md](references/ai-failure-modes.md) |
| Review procedure and report format | [review-checklist.md](references/review-checklist.md) |
| Where a rule comes from; version-sensitive claims | [sources.md](references/sources.md) |
| Pushback on a rule, what this skill leaves out, its sources | [about.md](references/about.md) |

Always read the engine file for the engine in use when the change involves DDL,
types, locking or a migration.

## Always-applied imperatives

Defaults with reasons, not style preferences. Each has stated exceptions in its
reference; an exception needs a reason the project can say out loud.

### Schema

1. **Every table has a primary key, and the real identity is constrained.** A
   surrogate `id` does not stop duplicates: add `UNIQUE` on what the business
   calls unique. Intersection tables are keyed on the pair.
2. **Every reference is a foreign key** with a chosen `ON DELETE`, and its
   referencing column is indexed unless the engine does that for you.
3. **Data in rows, names in the schema.** No delimited lists in a column, no
   numbered columns (`tag1..3`), no table or column per year or customer, no
   entity-attribute-value table, no `(type, id)` reference to "some table".
4. **Say what is required.** `NOT NULL` wherever a row is meaningless without the
   value, NULL (never `-1`, `''`, `'N/A'`) for missing, `CHECK` and `UNIQUE` for
   rules. Constraints bind every writer; application validation binds one.
5. **Types state the value.** Exact numeric or integer minor units for money,
   never floating point. An instant type with known zone handling for instants.
   64-bit keys on tables that grow. The engine's native type over a string.
6. **One fact, one place.** Normalize first. A copy (cached count, denormalized
   name, summary table) needs a named source, an update path and a rebuild path.
   A point-in-time fact (price paid) is copied on purpose.

### Queries

7. **Bind every value.** Never build SQL from input by concatenation or
   interpolation. Identifiers, sort directions and keywords come from a fixed map
   in code.
8. **NULL is not a value.** `IS NULL`, `IS DISTINCT FROM`; `NOT EXISTS` instead
   of `NOT IN` over anything nullable; `<>` and `NOT` skip NULL rows; aggregates
   ignore NULL.
9. **Aggregates need a checked join.** Ask of each join whether it can multiply
   rows. Two one-to-many joins under one `GROUP BY` inflate counts and sums;
   `DISTINCT` is not the fix. Select only grouped columns and aggregates.
10. **Name columns, bound results, fix the order.** No `SELECT *` or column-less
    `INSERT` in application code; every list query has a limit or a range;
    `LIMIT` comes with an `ORDER BY` that ends in a unique column.
11. **Time ranges are half-open on the bare column**: `col >= :start AND col <
    :next`. No function around an indexed column, no `BETWEEN` on timestamps.
12. **Every `UPDATE` and `DELETE` has a verified `WHERE`**, and the affected-row
    count is checked when the statement encodes a decision.

### Indexes and performance

13. **An index serves a named query.** Read the plan before and after, on data of
    realistic size. No index per column, no index that repeats another's prefix.
14. **Column order: equality columns, then one range column, then the sort.** Not
    "most selective first".
15. **Do not defeat the index**: no function, cast or arithmetic on the column, no
    leading-wildcard `LIKE`, no `(col = :p OR :p IS NULL)`, no type or collation
    mismatch in a comparison or join.
16. **Lists that grow page by key**, not by `OFFSET`; no `ORDER BY RANDOM()` on
    them; no query per row in a loop.

### Transactions and concurrency

17. **A decision made from a read and applied by a later write is a race** until
    shown otherwise. Use, in order: a constraint, one atomic statement, a
    conditional write whose row count you check, a row lock, serializable
    isolation with retry. Uniqueness is a constraint, never check-then-insert.
18. **Name the isolation level.** "It runs in a transaction" proves nothing: the
    defaults (read committed, MySQL repeatable read) permit lost updates and
    write skew.
19. **Short transactions on one connection.** No network call, user wait or large
    loop inside. Retry serialization failures and deadlocks from the first read,
    bounded and with backoff, and only if the work is idempotent.
20. **Retries and second systems need design.** A request that must not apply
    twice carries an operation id stored under a unique constraint in the same
    transaction as its effect. Database plus queue, cache or search index is an
    outbox or change stream, not two writes.

### Migrations

21. **Every schema change is a new, reviewed migration.** Never edit one that has
    been applied anywhere; no ORM auto-sync against production.
22. **Old code and new code run at the same time.** Expand, backfill, switch,
    contract. A rename, drop, type change or new required column that ships in
    one step with the code that depends on it breaks the deploy or the rollback.
23. **Know what each DDL statement locks and rewrites on this engine at this
    table size.** Use the online form, set a lock timeout, backfill in batches,
    never in the same transaction as the schema change.
24. **Destructive steps are deliberate**: say what is lost, how to get it back,
    and get an explicit yes.

### Security and data access

25. **Least privilege and no secrets in code.** The application's role cannot run
    DDL. Passwords are stored as a password hash. Sensitive columns are known,
    minimized and kept out of logs. Tenant or owner scoping is in every query.
26. **Read the SQL the ORM emits.** No N+1, no whole-entity load for one field,
    no full-object save over a concurrent change.
27. **Bound every call**: statement, lock and pool timeouts. A timeout on a write
    means the outcome is unknown.
28. **Prove it on the real engine.** Constraint, dialect, plan and concurrency
    claims are checked against the production engine and version, not a mock or
    a different database.

## Hard rules that override convenience

- **Never run a destructive or schema-changing command against a database you
  have not confirmed is disposable** unless the user asked for that command on
  that database in this conversation. This covers `DROP`, `TRUNCATE`, `DELETE` or
  `UPDATE` without a narrow `WHERE`, `ALTER`, and tool commands such as migrate
  reset, db drop, schema push, clean, or seed with truncation. Check where the
  connection string points first. A measured plan (`EXPLAIN ANALYZE`) executes
  the statement.
- **Never weaken integrity to get past an error.** Do not drop a constraint,
  disable foreign key checks, relax the SQL mode, widen a type, swallow a
  constraint error or add "ignore conflicts" to make a failure disappear. The
  error is evidence; find what produced the bad row.
- **Never edit, reorder or delete an applied migration**, and never hand-edit the
  migration history table to make a tool agree with you.
- **Never invent schema.** If a table, column, function or setting was not seen
  in this project or in version-matched documentation, look it up or say it is
  an assumption.
- **Never claim a check you did not run.** "The plan uses the index", "this is
  safe under concurrency", "the migration is online" are claims about a specific
  engine, version and data size. Say what was run and what was reasoned.

## Apply judgment

- **Prove the defect.** A finding needs a reachable trigger and a consequence: the
  input that returns the wrong rows, the interleaving that loses the update, the
  table size at which the lock hurts. A pattern match is a lead, not a finding.
- **Scale the performance bar to the data.** `OFFSET` on a 200-row admin table is
  fine. A missing foreign key or an injectable query is a finding at any size.
- **Project conventions win over this skill's defaults** (naming, `id` style,
  soft delete, plural or singular) unless the convention itself causes a
  demonstrated integrity, security or availability defect. Say so and move on.
- **Smallest change that removes the defect.** Do not redesign a schema to fix a
  query, or migrate a working table to a preferred style.
- **When two rules conflict**, integrity beats convenience, and a measured result
  beats a rule of thumb.

## Self-check before delivery

Before presenting SQL, a schema or a migration:

1. Is every table, column and function real, and is every statement in this
   engine's dialect and available in its production version?
2. For each new table: primary key, real-identity unique key, foreign keys with
   delete rules, `NOT NULL` decided per column, types chosen on purpose?
3. For each query: what happens with NULLs, with zero rows, with duplicates and
   ties? Can any join multiply rows under an aggregate?
4. For each read-then-write: which constraint, atomic statement or lock makes it
   safe with two concurrent callers, at which isolation level?
5. For each migration: can the previous release run against the new schema and
   the new release against the old? What does it lock, for how long, on the
   largest table? How is it rolled back?

Any "no" or "don't know" is fixed or stated before the user sees the work.

## Deliver

- **Review**: findings first, ordered by impact, each with `file:line`, the
  trigger, the consequence and the smallest fix. No style nits unless asked, no
  quota of praise. State the engine, version and isolation level you assumed, and
  what you could not check.
- **Implementation**: what changed and why, the assumptions (sizes, engine
  version), what was verified by running it and what was not, and any follow-up
  migration step that still has to ship (the contract half of an expand and
  contract).
- **Design**: the tables with keys and constraints, the queries they were shaped
  for, the invariants and where each is enforced, and the decisions left open.
