# Data, Eloquent, and persistence

Use for models, queries, schema, consistency, and data-heavy workflows.

## Contents

- Choose an API and model contract
- Relationships and serialization
- Queries and bounded work
- Transactions and concurrency
- Bulk writes, events, and deletion
- Migrations and data evolution
- Alternate stores

## Choose an API and model contract

Use Eloquent for records with relationships, casts, scopes, and model behavior.
Query Builder suits bulk/set-based/reporting queries without hydration. Parameterized
SQL is valid when it clearly expresses a required query. Explain consequential
tradeoffs such as bypassed events; do not wrap Eloquent in a repository by default.

Respect existing key types, timestamps, table names, soft-delete rules, casts, and
connection selection. Properties versus newer attributes are version-specific;
do not modernize to attributes merely because `master` examples use them.

Use explicit mass-assignment allowlists where applicable and pass a selected writable
payload. Create through a relationship when that models ownership correctly, but
still authorize the parent/child and prevent input from overriding trusted ownership.
Individual property assignment and `new Model` are valid when clearer.

## Relationships and serialization

- Define correct relationship types and foreign/local keys. A relation method builds
  a query; its dynamic property accesses loaded data or can trigger lazy loading.
- Eager-load relations needed by lists/resources. Include primary/foreign keys in
  column-limited selections so Eloquent can match results.
- Use aggregate queries such as counts/existence instead of loading full relations
  just to count or check them. Query the database before collecting/filtering huge sets.
- Child-to-parent traversal can still cause N+1 after loading children. Load the
  parent deliberately or use a verified version-supported facility.
- Keep resource/accessor code from causing unbounded hidden queries. Development
  lazy-loading guards are useful when supported and consistent with the project.
- Polymorphic type values may persist class names. Renaming models or adding a morph
  map requires compatibility/data migration, not just changed imports.
- Pivot values require explicit retrieval/configuration. If the association needs
  complex lifecycle/soft deletion, consider a real model rather than forcing pivot behavior.

Define casts for dates, booleans, JSON, enums, and appropriate value objects. Handle
nullable fields explicitly; casts do not necessarily convert null to a non-null value.
Encrypted casts change storage/query capabilities. Keep expensive queries and ambient
user-dependent behavior out of general-purpose accessors. Serialization format is
distinct from database storage format.

## Queries and bounded work

Allowlist dynamic filters, identifiers, operators, and ordering. Bind values. Group
OR conditions so they cannot escape owner/tenant/global predicates. Use scopes for
repeated predicates; a dedicated query object can hold complex reusable reporting.

| Need | Choose |
| --- | --- |
| Page numbers and total count | `paginate`, accepting the count-query cost |
| Next/previous without total | `simplePaginate` |
| Large changing list with stable ordering | `cursorPaginate` with suitable unique deterministic order |
| Process bounded batches without changing traversal fields | Chunk/lazy iteration |
| Update records while traversing a mutable predicate | `chunkById`/`lazyById` with stable key and properly grouped predicates |
| Stream single models without eager relations | `cursor`, accounting for driver buffering |

Do not fetch the entire table and then paginate/chunk it in memory. Bound page sizes.
Cursor pagination is not snapshot isolation: concurrent changes to ordering values
can still affect results. Verify nullable/order-expression limitations for the version.
`cursor()` cannot eager-load relationships and may still buffer at the PDO driver;
lazy batches can be preferable for very large datasets.

Do not mutate traversal primary keys during ID-based iteration and assume nothing
will be missed. Design a stable worklist when identifiers/order change. Select needed
columns, add appropriate indexes, and inspect the query plan for actual bottlenecks.
Avoid exact query-count promises detached from relations, polymorphism, and app hooks.

## Transactions and concurrency

Define the invariant first: what must succeed together, what competing requests can
change, and which side effects cannot be rolled back. Enclose related database writes
on the same connection in a transaction. Keep network/file work out of long-held
locks; transaction rollback does not undo those side effects.

Use database unique/foreign-key constraints for durable invariants. Request validation
improves errors but races with other requests. Treat duplicate-key conflicts according
to the operation's contract. `firstOrCreate`/`updateOrCreate` are not substitutes for
the database constraint or a complete multi-record concurrency strategy.

Choose concurrency control from the actual invariant: conditional atomic updates,
row locks inside a transaction, uniqueness, or version checking. Check affected-row
counts when using a conditional update. Use a consistent lock order and handle deadlocks.
Never perform an external charge inside a retried transaction closure; retries may
execute it again. Test concurrency-sensitive SQL against the actual database engine.

Publish dependent jobs/listeners/mail after commit using the supported mechanism.
After-commit dispatch prevents early processing but is not atomic delivery to a
separate broker: a crash between commit and enqueue can lose work. Use a durable
outbox/reconciliation strategy only when the required delivery guarantee warrants it.
See [async/runtime](async-runtime.md) for idempotency and dispatch.

Read replicas can lag. The connection's sticky behavior may keep same-request reads
on the writer, but it does not ensure read-your-write consistency in later requests/jobs.
Choose the writer or another explicit consistency approach when the contract needs it.

## Bulk writes, events, and deletion

Query-level mass update/delete operations bypass per-model events because models
are not hydrated. An event-dependent observer or search-index hook may not run.
Choose per-model operations or explicit follow-up work if the invariant requires it;
do not assume changing to bulk SQL is behavior-preserving.

Query deletion is not SQL `TRUNCATE`; with a soft-delete scope it may issue an update
to the deletion timestamp instead. Soft deletes keep records, filters,
and unique-index implications; permanent deletion must be deliberate. Pruning can
permanently remove qualifying soft-deleted models. `destroy()` hydrates models and
can fire events; decide whether this fits memory/query costs and desired behavior.

Upserts need the correct database indexes and driver semantics; different engines
interpret conflict keys differently. `insertOrIgnore` may ignore more than duplicate
violations, so do not use it to conceal bad data.

## Migrations and data evolution

Add a new migration for changes already deployed rather than editing historical
migrations. For new undeployed work, follow the team's workflow. Match foreign-key
types/indexes and specify intentional cascade/restrict/null behavior.

Consider table size, lock duration, engine support, existing null/duplicate data, and
mixed app versions during rollout. Use expand/backfill/contract when an immediate
schema change would break deployed code. Backfill in bounded, restartable batches.
Make rollback honest: dropping new data is not a lossless rollback.

Verify retained modifiers when changing columns; omitted modifiers may be removed.
DDL can implicitly commit on some engines and is not universally transaction-safe.
Use schema inspection/migration status and an isolated test database for validation.
`migrate:fresh`, reset, and truncation destroy data; never use them on a shared or
unknown connection to fix tests. Production migration execution must be within the
user's scope and existing deployment process.

Seeders/factories can bypass mass-assignment safeguards and trigger model events.
Separate test/demo data from required production reference data. Do not rerun a
destructive seeder to fix a missing record. Keep deterministic shared fixtures small.

## Alternate stores

Redis connection, cache, sessions, queues, and key prefixes need distinct ownership;
flush operations may affect more than this application. MongoDB integration has its
own driver/package/extension and document semantics; do not copy SQL joins, schema,
foreign keys, or transaction assumptions into it. Verify driver-specific documentation.

Sources: database, Eloquent, factory, pagination, migration, Redis/MongoDB topics in
[the source map](source-map.md).
