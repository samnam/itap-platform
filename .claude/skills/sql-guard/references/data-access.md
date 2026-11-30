# Data access from application code

Use when the change is in code that talks to the database: repositories, ORM
models and queries, handlers, jobs, queue consumers. SQL text rules are in
[queries.md](queries.md); races are in
[transactions-and-concurrency.md](transactions-and-concurrency.md); injection is in
[security.md](security.md).

Sections: [see the SQL](#see-the-sql) · [N+1 queries](#n1-queries) ·
[fetch and write only what is needed](#fetch-and-write-only-what-is-needed) ·
[connections and pools](#connections-and-pools) · [timeouts](#timeouts) ·
[idempotency](#idempotency) · [database plus another system](#database-plus-another-system) ·
[pagination in APIs](#pagination-in-apis) · [bulk work](#bulk-work) ·
[ORM schema tools](#orm-schema-tools) · [procedures and triggers](#procedures-and-triggers) ·
[errors and logs](#errors-and-logs)

## Contents

- See the SQL
- N+1 queries
- Fetch and write only what is needed
- Connections and pools
- Timeouts
- Idempotency
- Database plus another system
- Pagination in APIs
- Bulk work
- ORM schema tools
- Procedures and triggers
- Errors and logs

## See the SQL

An ORM call is a SQL statement you have not read yet. Before judging data-access
code, turn on statement logging in development and read what is actually sent:
how many statements one request makes, which columns each selects, where the
transaction begins and ends. Most findings in this file are visible in that log
and invisible in the code.

## N+1 queries

One query loads a list, then one more query runs per row. It is a join executed
by the application with a network round trip per iteration.

```python
orders = Order.where(customer_id=cid)        # 1 query
for o in orders:
    print(o.items.count())                    # +1 query per order
```

- **Fix per query, not globally**: ask for the relation where the list is loaded
  (eager load, fetch join, `IN (...)` batch load, or a join with an aggregate).
  Making a relation eager in the mapping loads it everywhere, including where
  nobody needs it.
- **Know what the eager load emits.** A fetch join repeats the parent per child
  and may add `DISTINCT`; two joined collections multiply each other (the fan-out
  in [queries.md](queries.md#grouping-and-aggregates)); a batch load is a second
  query with an `IN` list, which has a size limit.
- **Spot it**: a query, lazy attribute or repository call inside a loop over query
  results; serializers and templates that touch relations; GraphQL resolvers
  without batching; the same statement repeated in the log with different ids.
- Per-ORM vocabulary: ActiveRecord `includes`/`preload`; Django
  `select_related`/`prefetch_related`; SQLAlchemy `selectinload`/`joinedload`;
  Hibernate/JPA `JOIN FETCH`, entity graphs, batch size; Eloquent `with()`;
  Entity Framework `Include`; Prisma `include`; TypeORM `relations`; Drift and
  Room: write the join. Check the installed version's documentation for the form.
- Small, slow-changing reference lists (countries, plans) can be held in memory
  instead of joined.

## Fetch and write only what is needed

- **Select the columns the code uses.** Whole-entity loads carry large text and
  JSON columns across the network and rule out covering indexes. Use the ORM's
  projection (`select`, `only`, `values`, DTO queries) on list endpoints and hot
  paths.
- **Bound every list.** No query returns "all rows" of a table that grows. A
  `LIMIT`, a key range or a date range, always.
- **Filter, sort, count and aggregate in the database**, not by loading rows and
  doing it in code. `exists()` instead of `count() > 0`; `count()` instead of
  loading the collection to take its length.
- **Write only changed columns.** Full-object saves overwrite concurrent changes
  to other fields (a lost update) and touch every index. Use partial updates.
- **Do arithmetic in the statement**: `SET n = n + 1`, not load-increment-save.
- **Compute once.** A value used by many requests and expensive to derive belongs
  in a column, a materialized view or a cache with a stated refresh rule
  ([schema-design.md](schema-design.md#duplicated-and-derived-data)).

## Connections and pools

- **Reuse a pool**; never open a connection per query. Release connections on
  every path, including errors (`finally`, context manager, scope guard).
- **Size the pool to the database, not to the traffic.** The useful number of
  active connections is small (roughly the number of cores the database can use,
  plus some for waits). Count **all** clients: every app instance, worker,
  serverless function and admin tool shares the server's connection limit.
- **A request that needs two connections at once can deadlock the pool**: under
  load every connection is held by a request waiting for a second one. Use the
  transaction's connection for everything inside it.
- **Set a pool wait timeout** so exhaustion fails fast and visibly.
- **Pool exhaustion is usually a symptom**: a slow query, a transaction held
  across a network call, or a leak. Raising the limit hides it briefly.
- Session state (temporary tables, session variables, advisory locks, prepared
  statements) does not survive a transaction-level pooler such as PgBouncer in
  transaction mode. Check before relying on it ([postgresql.md](postgresql.md)).

## Timeouts

Every database call needs a bound, or one stuck statement takes the service down.

- A **statement timeout** for application sessions, shorter than the request
  timeout in front of it.
- A **lock wait timeout**, so a blocked statement gives up instead of queueing.
- An **idle-in-transaction timeout** where the engine has one.
- Migrations, backfills and reports run under their own role or session settings
  with their own limits.

A timeout on a write means **outcome unknown**, not failure. See the next section.

## Idempotency

A client, proxy, job runner or user can send the same request twice, and a
response can be lost after the commit succeeded. Database transactions, TCP and
"exactly-once" queues each cover one hop; none covers the whole path.

**Pattern: an operation id under a unique constraint, in the same transaction as
the effect.** The client generates the id once and resends it unchanged.

```sql
CREATE TABLE transfer_requests (
  request_id  CHAR(36) PRIMARY KEY,          -- UUID from the client
  payer_id    BIGINT NOT NULL,
  payee_id    BIGINT NOT NULL,
  amount      BIGINT NOT NULL CHECK (amount > 0),
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

BEGIN;
INSERT INTO transfer_requests (request_id, payer_id, payee_id, amount)
VALUES (:request_id, :payer, :payee, :amount);   -- duplicate: unique violation
UPDATE accounts SET balance = balance - :amount WHERE id = :payer AND balance >= :amount;
UPDATE accounts SET balance = balance + :amount WHERE id = :payee;
COMMIT;
```

- On a duplicate, return the result of the first attempt, not a bare error.
- With "insert or ignore" forms, skip the effect when zero rows were inserted.
- Store a hash of the payload if the same id with different content must be
  refused. Decide how long ids are kept.
- De-duplicating by "same user, same amount, last five minutes" or a disabled
  submit button is not idempotency.
- **Prefer writes that are idempotent by construction**: set a value rather than
  add to it; insert with a natural unique key; "mark as paid" rather than "add a
  payment".
- **Queue consumers**: assume redelivery and reordering. Record the processed
  message id (or the position) in the same transaction as the effect, and
  acknowledge only after commit. Carry a version in change messages and ignore
  older ones.

## Database plus another system

A commit covers one database. Emails, HTTP calls, queue publishes, cache writes,
search index updates and file writes are outside it.

- **No dual writes.** Updating the database and then a second store from the same
  handler fails two ways: a crash between them leaves them different forever, and
  two concurrent requests can reach the two stores in opposite orders.
- **Transactional outbox**: write the event as a row in the same transaction as
  the state change; a relay reads the table and publishes. Delivery is then at
  least once, so consumers must be idempotent. Change data capture from the
  database log is the same idea without the extra table.
- **Order**: commit first, then do the external effect, when losing the effect is
  tolerable and repeating it is not (a courtesy email). Use the outbox when the
  effect is required.
- **Never hold a transaction open across the external call.**
- **Compensation is a new action**, not a rollback: it can fail too and needs its
  own idempotency.
- Two-phase commit across different technologies exists (`PREPARE TRANSACTION`,
  XA) but a prepared transaction holds its locks until a coordinator resolves it,
  through restarts. Do not introduce it without an owner for stuck transactions.

More on replicas, sharding and derived stores: [distributed-data.md](distributed-data.md).

## Pagination in APIs

- Treat the cursor as opaque to clients; validate it on the way in.
- Cap the page size on the server.

## Bulk work

- Stream large reads with a server-side cursor or keyset loop instead of loading
  the whole result into memory.
- Heavy reports and exports go to a replica or a warehouse copy.

## ORM schema tools

- **No automatic schema sync against production**: TypeORM `synchronize: true`,
  Hibernate `ddl-auto=update`/`create`, Prisma `db push`, Sequelize `sync({ alter
  })`, Django `--run-syncdb`, Room `fallbackToDestructiveMigration`. They apply
  changes nobody reviewed and can drop columns or tables. Production schema
  changes are reviewed migrations ([migrations.md](migrations.md)).
- **Read the generated migration.** Auto-generated migrations rename by drop and
  add, choose default types (`VARCHAR(255)`, 32-bit keys), skip indexes on
  foreign keys on some engines and know nothing about locks.
- A model-level validation (`validates_uniqueness_of`, a `unique` check in code)
  is a check-then-insert race. The database constraint is the rule; the model
  validation is a nicer error message.
- Declare in the schema what the ORM declares in code: foreign keys, `NOT NULL`,
  defaults, unique keys. Other writers do not load the model.

## Procedures and triggers

- Keep logic in application code by default: it is tested, versioned, debugged
  and deployed with the tools the team already uses, and it scales out.
- Use a stored procedure when it removes many round trips over a slow link, runs
  with no application (maintenance jobs), or wraps a privileged operation so
  callers get `EXECUTE` and nothing more.
- Triggers are invisible at the call site. Good for audit rows and for keeping a
  derived column in step; a poor home for business rules. A trigger that does
  heavy work makes every write slow, and cascaded deletes do not fire triggers on
  every engine.
- A procedure that builds SQL from its arguments is as injectable as application
  code.

## Errors and logs

- Check the outcome of every call. A swallowed database error reappears later as
  a null or an empty page with the cause gone.
- Map constraint violations to domain outcomes on purpose (unique violation on
  `email` is "already registered"); do not turn every database error into a 409
  or a 500.

Sources: Kleppmann, *DDIA*, ch. 2, 7, 11-12; Winand, *SQL Performance Explained*,
ch. 4 and 8; Karwin, *SQL Antipatterns* 2nd ed., ch. 19, 23-25;
[sources.md](sources.md) for the outbox, idempotency-key and pooling references.
