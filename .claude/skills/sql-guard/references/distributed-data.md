# Replicas, shards, clocks and derived stores

Use when the database is not one node that every reader and writer sees
identically: read replicas, failover, sharding or partitioning, offline or
multi-writer sync, queues and caches fed from the database, or logic that orders
events by timestamp. On a single-node database most of this file does not apply;
do not add its machinery to a design that does not need it.

Sections: [replicas and failover](#replicas-and-failover) ·
[several writers and offline sync](#several-writers-and-offline-sync) ·
[time and ordering](#time-and-ordering) · [partitioning and sharding](#partitioning-and-sharding) ·
[derived stores](#derived-stores) · [integrity, audit and deletion](#integrity-audit-and-deletion)

## Contents

- Replicas and failover
- Several writers and offline sync
- Time and ordering
- Partitioning and sharding
- Derived stores
- Integrity, audit and deletion

## Replicas and failover

- **"Committed" means what the replication mode says.** With asynchronous
  replication, a commit acknowledged by the primary is lost if the primary dies
  before shipping it. Anything coordinated with that write elsewhere (a cache
  entry, a message, a payment call) then refers to data that no longer exists.
- **Design every replica read for minutes of lag.** Lag is usually under a second
  and has no upper bound. Ask what the feature does when the replica is five
  minutes behind.
- **Read your own writes.** After a user writes, read what they may have changed
  from the primary: route that user's reads to the primary for a short period, or
  remember the write's log position and wait for a replica to reach it. Symptom
  when missed: "my change disappeared", followed by a duplicate submission.
- **No time travel.** Reads by one user spread across replicas with different lag
  can go backwards. Pin a session to one replica.
- **A job enqueued inside or right after a transaction can run before a replica
  (or even the commit) is visible.** Enqueue after commit, read from the primary
  in the job, or carry the data in the message.
- **Locks, uniqueness claims and counters do not survive asynchronous failover.**
  A promoted replica that was behind reissues auto-increment values the old
  primary had already handed out. Never let a serial id be the only link to data
  held outside the database (cache keys, object storage paths, another service).
- **Statement-based replication** replays SQL text and diverges on
  non-deterministic statements (`NOW()`, `RAND()`, `UUID()`, `LIMIT` without
  `ORDER BY`, triggers with side effects). Use row-based logging; if a system
  still runs statement-based, keep such statements out of writes.
- Large transactions replicate as one unit and stall replicas behind them. Batch
  bulk changes.

## Several writers and offline sync

Applies to multi-primary databases, mobile or desktop clients that write offline
and sync, and collaborative editing. Each device is a writer.

- **Avoid it when you can**: route all writes for a record through one writer.
  Constraints checked locally by each writer (uniqueness, "room is free",
  balances) do not hold globally, and row locks and conditional updates assume
  one up-to-date copy.
- **Last-write-wins loses data.** Picking the row with the newest `updated_at`
  silently drops a write that was reported as successful, and with clock skew it
  drops the later one. Acceptable only where losing one of two near-simultaneous
  writes is harmless.
- **Order competing writes with a version from one authority**: a row version
  checked in the `UPDATE`'s `WHERE`, incremented by the server. The loser is
  rejected or merged explicitly.
- **Merges must preserve intent.** A union of two sets resurrects deleted items,
  so deletions need tombstones (a `deleted_at` or a deletions table), kept long
  enough for every client to sync. Resolve per field or per item where two edits
  to different fields should both survive.
- **Client-generated ids** (UUIDs) let offline clients create rows without a
  round trip and make create requests naturally idempotent.
- **Never trust a device clock alone.** Store when the device says the event
  occurred, when the device sent it, and when the server received it. The last
  two give the device's offset; use server time for anything that enforces a
  rule.

## Time and ordering

- **Timestamps are not an order of events.** Clocks on different machines differ
  by milliseconds to seconds, and a clock can jump backwards. Two rows written by
  different servers can have timestamps in the wrong order. Use timestamps for
  display, reporting and coarse ordering.
- **Order comes from one authority**: a sequence or version incremented by the
  single primary. Even then a sequence value is taken before commit, so id order
  is not commit order: a "poll for id > last seen" loop can skip a row that
  commits late. Poll with a safety margin, or consume the database's change log.
- **Ids from several generators** (per-shard sequences, time-based ids, random
  UUIDs) identify rows; they do not say what happened first.
- **Durations use a monotonic clock** in the process. A shared expiry
  (`locked_until`, a lease, a token lifetime) is set and judged by one clock: let
  the database do both with its own `now()`.
- **A lease or lock is not enough to make a write safe.** A worker can pause
  (garbage collection, VM migration) past its lease and then write. Make the
  write itself conditional on still owning the claim:
  ```sql
  UPDATE jobs SET result = :r, state = 'done'
  WHERE id = :id AND owner = :me AND lease_token = :token;   -- 0 rows: lost the claim
  ```
- **Event time and ingest time are different columns.** Rows filled by a queue,
  an import or a sync need the time the event happened (from the event) and the
  time the row was written. Aggregate on the first; a backlog otherwise shows up
  as a spike in the hour it was processed.

## Partitioning and sharding

Two different things share the vocabulary. **Partitioning inside one database**
(one logical table, several physical pieces) is an operational tool for large
tables: dropping old data cheaply, keeping indexes small. **Sharding** spreads
data over several databases and changes what queries and transactions can do.

- **Do not shard until one node cannot hold the data or the write load.** Read
  load goes to replicas first; a bigger machine is the simplest answer for a long
  time. Sharding costs cross-shard queries, transactions and constraints.
- **Do not partition a table that fits comfortably in one.** "Fewer rows per
  table" is not a goal; an index lookup costs about the same in ten million rows
  as in a billion. Partition when retention (dropping whole partitions) or
  maintenance on a very large table demands it, and check the engine's limits on
  unique keys and foreign keys first (engine files).
- **Choosing a partition or shard key**
  1. The frequent queries include it, so they touch one partition.
  2. Rows written together in one transaction share it (tenant, account, order).
  3. It spreads load: no monotonically increasing leading value (all writes land
     on the last partition), no single dominant value (one giant tenant).
  4. A compound key partitions by the first column and sorts by the rest:
     `(tenant_id, created_at)` gives ordered scans within a tenant.
- **Range partitioning** keeps range scans cheap and creates hot spots on ordered
  keys. **Hash partitioning** spreads load and turns range queries on the key
  into scatter-gather.
- **A query without the partition key asks every partition.** A secondary index
  is either local (each partition indexes its own rows; reads fan out) or global
  (reads go to one place; usually updated asynchronously, so a read after a write
  can miss).
- **Uniqueness across shards holds only for the routing key.** A unique email
  across a table sharded by user id needs a separate lookup table keyed by email,
  written in a way that survives partial failure.
- **Never route with `hash(key) % node_count`**: changing the count moves almost
  every key. Use many fixed logical partitions mapped to nodes.
- **Hot keys are not fixed by hashing.** One key lives on one partition whatever
  the scheme. Plan for the largest tenant separately.
- **Cross-shard writes**: record the whole request once, with its unique id, in
  one atomic write; derive each side's effect from that record and apply each at
  most once by that id. Two independent writes in two databases with a `catch`
  block that "rolls back" is not a transaction.

## Derived stores

Search indexes, caches, read models, analytics copies, materialized views,
counters and summary tables are all the same thing: data derived from a system of
record.

- **Name one system of record per fact.** Every other copy is derived and must be
  rebuildable from it. If a copy cannot be rebuilt, it has become a second source
  of truth and the two will disagree.
- **Feed derived stores from the database's ordered stream of changes** (an outbox
  table read in order, or change data capture), not by writing to both from the
  application ([data-access.md](data-access.md#database-plus-another-system)).
- **Let the database maintain the derived structure when it can**: an index, a
  generated column, a materialized view, a trigger-maintained total in the same
  transaction. These cannot drift. A copy maintained by application code or an
  asynchronous pipeline can.
- **A read through an asynchronous view can miss a write just made.** Decide per
  feature whether that is acceptable; do not check uniqueness or permissions
  through a lagging copy.
- **Caches**: state the invalidation rule and the maximum staleness; invalidate
  after commit, not before; never treat a cache as the place where a rule is
  enforced.
- **Rebuilds and backfills are rerunnable**: read-only input, output built aside
  and switched in, no side effects per row.
- **Event sourcing** (store immutable events, derive current state) buys a full
  history and rebuildable views at the price of asynchronous reads, schema
  evolution for old events and hard deletion of personal data. Validate a command
  before recording its event; nothing downstream may reject an event. Do not
  adopt it for an application whose needs a history table would meet.

## Integrity, audit and deletion

- **Integrity before timeliness.** A stale read is temporary; a lost or duplicated
  write is permanent. Spend the strong guarantees (constraints, transactions,
  idempotency keys) on correctness, and let non-critical reads lag.
- **Decide per rule whether it must hold before the write or can be detected and
  compensated afterwards.** Uniqueness of a username must hold before; an
  oversold flight is handled by an apology and a refund. Do not buy coordination
  the business does not need.
- **Correct recorded facts with a new entry**, not by editing or deleting: a
  reversing ledger row, a status change with a reason. Record why state changed
  (who, which request), not only the new values.
- **Verify continuously.** Reconcile derived totals against their source on a
  schedule; test that backups restore; alert on orphan and duplicate counts where
  a constraint cannot be declared.
- **Design erasure before choosing append-only storage**; include backups, logs,
  derived stores and events.

Sources: Kleppmann, *Designing Data-Intensive Applications*, ch. 5-6, 8-12.
