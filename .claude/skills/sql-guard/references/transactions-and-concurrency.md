# Transactions and concurrency

Use when code reads data and then writes based on it, when several statements
must succeed or fail together, and when choosing an isolation level or a lock.
These bugs do not show up in tests or code review by luck: they need unlucky
timing. They have to be prevented by how the code is written.

Sections: [what a transaction gives you](#what-a-transaction-gives-you) ·
[spot the race](#spot-the-race) · [remedies, in order](#remedies-in-order) ·
[recipes](#recipes) · [isolation levels](#isolation-levels) ·
[retries and deadlocks](#retries-and-deadlocks) · [transaction hygiene](#transaction-hygiene)

## Contents

- What a transaction gives you
- Spot the race
- Remedies, in order
- Recipes
- Isolation levels
- Retries and deadlocks
- Transaction hygiene

## What a transaction gives you

- **Atomicity** is abortability: after an error, none of the transaction's writes
  remain. It says nothing about what concurrent transactions see.
- **Consistency** is the application's job. The database checks only the
  constraints you declared; a transaction that breaks any other rule commits
  without complaint.
- **Isolation** is rarely serializable by default. PostgreSQL defaults to read
  committed, MySQL to repeatable read; both allow races described below. "It is
  in a transaction" is not an argument until the isolation level is named.
- **Durability** has limits: with asynchronous replication, a commit acknowledged
  by the primary can vanish in a failover.

A transaction is what runs between `BEGIN` and `COMMIT` **on one connection**.
Statements sent through a pool without holding one connection, a batch API, or
several autocommit statements are not a transaction.

## Spot the race

Any decision made from a read and applied by a later write is suspect.

| Code shape | Race | Example |
| --- | --- | --- |
| Read a value, compute in the application, write it back | **Lost update** | Two increments count once; two edits, one vanishes |
| Check that no row exists, then insert | **Phantom** | Two users claim one username; a room is booked twice |
| Read a set of rows, decide, then change one of them | **Write skew** | Two doctors both go off call; the last two admins both demote themselves |
| Insert a row, then sum rows to check a limit | **Write skew** | Double spend against a balance or quota |
| Select a pending item, then mark it taken | **Lost update / double claim** | Two workers run one job; one seat sold twice |
| Several reads in separate statements, combined | **Read skew** | A report or backup whose totals do not add up |
| Load an object, change a field, save the whole object (ORM) | **Lost update** | A concurrent change to another field is overwritten |
| Parse a JSON value, edit, write it back | **Lost update** | Same, inside one column |

Read committed prevents none of these. Snapshot isolation prevents only read skew
and, on some engines, lost updates.

## Remedies, in order

Prefer the first one that fits. Each later one is easier to get wrong.

1. **A constraint.** `UNIQUE`, foreign key, `CHECK`, PostgreSQL exclusion
   constraint. The database then decides at write time and the second writer gets
   an error. Handle the violation as a normal outcome ("already taken"); do not
   retry it.
2. **One atomic statement.** `UPDATE t SET n = n + 1 WHERE id = ?`; `INSERT ...
   ON CONFLICT`; `UPDATE ... WHERE id = ? AND stock >= ?`. No read-then-write
   window exists.
3. **A conditional write, with the row count checked** (compare-and-set). `UPDATE
   ... WHERE id = ? AND version = ?`; zero rows changed means someone else got
   there first. Never ignore the count.
4. **An explicit lock** on the rows the decision depends on: `SELECT ... FOR
   UPDATE` in the same transaction as the write. Every code path that changes
   those rows must take it. It cannot lock rows that do not exist yet.
5. **Serializable isolation plus a retry loop.** Covers every race above,
   including phantoms, at the price of aborts that the application must retry.
6. **A row to lock on purpose** (materialized conflict): lock the parent row (the
   room, the account) before checking its children. Last resort; it leaks
   concurrency control into the data model, but it works on every engine.

## Recipes

**Counter, balance, stock**
```sql
UPDATE items SET stock = stock - :n WHERE id = :id AND stock >= :n;
-- 0 rows affected: not enough stock
```

**Read-modify-write that needs application logic**
```sql
BEGIN;
SELECT body, version FROM documents WHERE id = :id FOR UPDATE;
-- validate and compute in the application
UPDATE documents SET body = :body, version = version + 1 WHERE id = :id;
COMMIT;
```
Or optimistically, when the user may take minutes (an edit form): no lock, and
`UPDATE ... WHERE id = :id AND version = :seen`; on zero rows, report the
conflict. Update only the columns the request changed.

**Uniqueness and get-or-create**
```sql
INSERT INTO users (email, name) VALUES (:email, :name);   -- UNIQUE (email)
-- on unique violation: taken. For get-or-create use the engine's upsert,
-- or insert-then-select, never select-then-insert.
```

**Invariant over a set of existing rows** ("at least one on call")
```sql
BEGIN;
SELECT id FROM doctors WHERE shift_id = :s AND on_call FOR UPDATE;
-- if count > 1:
UPDATE doctors SET on_call = false WHERE id = :me;
COMMIT;
```

**Absence check** (no overlapping booking, limit computed from inserted rows).
`FOR UPDATE` has nothing to lock. Options: a constraint that expresses the rule
(PostgreSQL `EXCLUDE USING gist (room_id WITH =, during WITH &&)`); serializable
plus retry; or lock the parent first:
```sql
BEGIN;
SELECT id FROM rooms WHERE id = :room FOR UPDATE;
SELECT 1 FROM bookings WHERE room_id = :room AND starts_at < :to AND ends_at > :from;
-- none found:
INSERT INTO bookings (room_id, starts_at, ends_at, user_id) VALUES (...);
COMMIT;
```

**Transfer.** Both writes in one transaction, each as `balance = balance ± :amt`,
the debit conditional on sufficient funds (or a `CHECK (balance >= 0)`). Lock
accounts in a fixed order (lowest id first) to avoid deadlocks. If the balance is
a sum over ledger rows, lock the account row before summing.

**Claim a job or item**
```sql
-- PostgreSQL 9.5+, MySQL 8.0+
BEGIN;
SELECT id FROM jobs WHERE state = 'queued' ORDER BY run_at
LIMIT 1 FOR UPDATE SKIP LOCKED;
UPDATE jobs SET state = 'running', owner = :me WHERE id = :id;
COMMIT;
```
Without `SKIP LOCKED`: `UPDATE jobs SET state = 'running', owner = :me WHERE id =
:id AND state = 'queued'` and check that one row changed. Decide what happens to
a job whose worker dies (a lease with an expiry, or keep the transaction open
only for short jobs).

**Consistent multi-statement read** (report, export, integrity check): run it in
one snapshot transaction (`REPEATABLE READ` on PostgreSQL and MySQL), not as
separate read-committed statements.

## Isolation levels

What each level allows:

| Anomaly | Read committed | Snapshot isolation | Serializable |
| --- | --- | --- | --- |
| Dirty read, dirty write | Prevented | Prevented | Prevented |
| Read skew | Possible | Prevented | Prevented |
| Lost update | Possible | Engine-dependent | Prevented |
| Write skew, phantoms in read-write transactions | Possible | Possible | Prevented |

What the names mean per engine:

| | PostgreSQL | MySQL (InnoDB) | SQLite |
| --- | --- | --- | --- |
| Default | Read committed (a new snapshot per statement) | Repeatable read | Serializable: one writer at a time |
| `REPEATABLE READ` | Snapshot isolation; a concurrent update of the same row aborts with a serialization failure | Snapshot for plain `SELECT`; `UPDATE`, `DELETE` and locking reads see the latest committed rows. Lost updates are **not** detected | n/a |
| `SERIALIZABLE` | Serializable snapshot isolation: no blocking, aborts at commit, must retry | Locking: plain `SELECT` becomes a shared locking read; expect waits and deadlocks | Always |
| Row locks | `FOR UPDATE`, `FOR NO KEY UPDATE`, `FOR SHARE`, `NOWAIT`, `SKIP LOCKED` | `FOR UPDATE`, `FOR SHARE`, `NOWAIT`, `SKIP LOCKED` (8.0+); locks ranges of the index scanned, so an unindexed predicate locks far more than intended | None; `BEGIN IMMEDIATE` takes the write lock up front |
| Conditional `UPDATE ... WHERE version = ?` | Safe at read committed (the condition is re-checked on the current row); at higher levels a conflict aborts instead | Safe (the update reads the current row) | Safe |

Consequences:

- The same code can be correct on one engine and lose updates on another. Say
  which engine and level a review assumes.
- On MySQL, a plain `SELECT` followed by `UPDATE` inside a repeatable-read
  transaction is a lost update waiting to happen: the `SELECT` read the snapshot,
  the `UPDATE` writes over the current row. Use an atomic update or `FOR UPDATE`.
- On SQLite, a transaction that reads and then writes should start with `BEGIN
  IMMEDIATE`; a deferred transaction that upgrades to a write can fail with
  `SQLITE_BUSY` that no timeout resolves ([sqlite.md](sqlite.md)).
- Serializable needs indexes on the predicates it reads: without one, lock-based
  engines lock the whole table and snapshot-based ones abort more than necessary.
- Locks and conditional writes assume one up-to-date copy. With multi-primary or
  leaderless replication they do not hold ([distributed-data.md](distributed-data.md)).

## Retries and deadlocks

- **Retry the whole transaction from its first read**, never a single statement
  of an aborted transaction: the decisions made from earlier reads are stale.
- **Retry only transient failures**: serialization failure, deadlock, lock
  timeout, lost connection, failover. A constraint violation is permanent.
- **Bound the attempts and back off** with jitter. Unbounded retries turn
  overload into an outage.
- **A failed commit may have succeeded.** If the connection drops after `COMMIT`
  was sent, the outcome is unknown. A retry must be idempotent: a unique
  operation id written in the same transaction as the effect
  ([data-access.md](data-access.md#idempotency)).
- **No external side effects inside the retried block.** Emails, HTTP calls,
  queue publishes and file writes are not rolled back and repeat on every retry.
  Do them after a confirmed commit, or record them in an outbox table inside the
  transaction.
- Most ORMs do not retry for you; a serialization failure surfaces as an
  exception. Code that opts into `SERIALIZABLE` or `FOR UPDATE` needs the loop.
- **Deadlocks** come from taking the same locks in different orders. Lock rows in
  a consistent order (sort the ids), keep transactions short, touch tables in the
  same sequence everywhere. Treat the remaining ones as retryable.

## Transaction hygiene

- **Short.** Begin as late and commit as early as possible. Long transactions
  hold locks, keep old row versions alive (bloat, purge lag), block schema
  changes and exhaust the pool.
- **Never wait for a person or a network call inside a transaction.** No
  transaction spans several HTTP requests, a user prompt, an API call or a file
  upload. Fetch what you need first, then open the transaction.
- **Use the transaction's connection for every statement in it.** A helper that
  grabs another connection from the pool runs outside the transaction and can
  deadlock against it.
- **Writes that must stay in step go in one transaction**: rows that reference
  each other, a counter and the rows it counts, a row and its outbox event.
  Hand-written "undo" code after a failure is a sign that one is missing.
- **Set timeouts**: a statement timeout and a lock timeout for application
  sessions, and an idle-in-transaction timeout where the engine has one, so a
  stuck client cannot hold locks forever.
- **Know your autocommit setting.** Drivers and frameworks differ; a missing
  commit leaves a transaction open, a surprise autocommit splits one in two.
- **Errors abort.** After an error inside a transaction, roll back before reusing
  the connection. On PostgreSQL the transaction is unusable until you do; on
  MySQL some errors roll back only the statement, leaving a half-done transaction
  that still commits ([mysql.md](mysql.md)).

Sources: Kleppmann, *Designing Data-Intensive Applications*, ch. 7; engine
documentation on isolation and locking listed in [sources.md](sources.md).
