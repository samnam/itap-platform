# Async work and runtime state

Use for jobs, events, scheduling, cache, locks, broadcasting, and persistent workers.
Read [data](data-persistence.md) for transaction boundaries.

## Contents

- Choose execution deliberately
- Jobs and payloads
- Commit timing and delivery
- Retries, idempotency, and locks
- Events, chains, batches
- Scheduler and commands
- Cache and rate limiting
- Broadcasting and long-lived workers

## Choose execution deliberately

| Requirement | Mechanism |
| --- | --- |
| Caller needs the result now | Direct application service/synchronous work |
| Slow work can complete later and needs retry/failure handling | Queued job |
| Independent consumers react to a fact | Event with synchronous or queued listeners chosen deliberately |
| Work runs on a calendar | Scheduler, usually dispatching a focused job/command |
| Independent operations need parallel results | Supported concurrency/HTTP pool mechanism, with measured benefit |
| Connected clients need updates | Authorized broadcasting with deliberate payload and delivery semantics |

Do not queue a trivial operation for architectural appearance. A synchronous queue
driver is not background execution. Work performed after sending a response is not
automatically durable/retryable; inspect the actual connection/driver semantics.

## Jobs and payloads

Define a focused job, an explicit queue/connection when necessary, and its successful,
retryable, permanently failed, missing-record, and cancellation outcomes. Use supported
interfaces/traits/property or attribute syntax for the installed version. Inject
runtime services into job handling rather than serializing service clients.

Keep payloads small. Serializing an Eloquent model commonly stores its identifier
and later reloads it; this is not an immutable snapshot of the original record.
Loaded relationship constraints are not necessarily preserved. Pass IDs/scalars or
an explicit snapshot according to the contract, avoid loaded graphs, and re-query
inside the correct tenant/authorization context. Do not serialize secrets needlessly.

Test the handler separately from the dispatch assertion. A fake queue cannot prove
serialization, retry behavior, or worker execution.

## Commit timing and delivery

Work that depends on committed rows must not become visible to a worker before the
transaction commits. Use the queue connection's `after_commit`, job `afterCommit()`,
or the event/listener/mail/notification contract appropriate to the version.
Do not assume a queued-listener setting also defers synchronous listeners. If the
event itself must wait, use supported event-level after-commit behavior.

Rollback should prevent dependent dispatch; test it where critical. After-commit
dispatch does not make the database and broker one atomic system. For must-deliver
events, decide whether a transactional outbox and reconciliation are needed.

## Retries, idempotency, and locks

Assume a queued operation may execute more than once. Define a durable idempotency
key and a duplicate outcome for payments, exports, emails, webhook processing, and
other non-repeatable operations when required. Use provider idempotency plus local
constraints/state transitions; merely checking a flag before acting can race.

| Control | What it solves; what it does not |
| --- | --- |
| Unique-job mechanism | Reduces duplicate dispatch; not a durable exactly-once guarantee |
| Overlap middleware/lock | Coordinates concurrent execution; lock expiry/crashes still need safe retry behavior |
| Database unique constraint | Enforces a persisted uniqueness invariant; not remote side-effect atomicity |
| External idempotency key | Deduplicates according to the provider's documented scope/lifetime |
| Durable operation state | Records progress/results for reconciliation and duplicate outcomes |

Configure finite retries or a justified retry window, backoff, external I/O timeouts,
and failure reporting. Distinguish transient failures from permanent business rejection.
Do not catch an exception and return success if the job should fail/retry. Releasing
a job back to the queue does not itself stop subsequent PHP statements; return when
the remaining work must not run. Account for release attempts consumed by middleware.

Set worker/job timeout below the queue's redelivery interval (`retry_after` where
applicable); SQS uses its visibility-timeout configuration. Allow time for cleanup
and network timeouts. Check runtime extension support instead of assuming timeouts
work identically on native Windows and Unix.

Shared uniqueness/overlap/scheduling locks need a compatible shared store across the
workers that coordinate. Local memory is not a distributed lock. Size lock lifetimes
for expected work/crash recovery and release only locks owned by the caller.

## Events, chains, batches

Events describe facts; use explicit calls for essential synchronous workflow steps
when hidden listeners would obscure control flow. Register listeners in their actual
feature locations. Avoid discovery plus manual registration dispatching twice.

Chains model sequential dependencies. Batches coordinate a group with explicit failure,
completion, and cancellation semantics. Do not capture unserializable state or `$this`
in serialized callbacks. Check cancellation in long-running work. Unique-job behavior
may differ inside batches; verify the installed implementation before relying on it.

## Scheduler and commands

Use the existing scheduler entry point and deployment trigger. Verify timezone and
daylight-saving behavior for wall-clock tasks. `withoutOverlapping` avoids overlapping
runs; `onOneServer` coordinates schedulers on multiple nodes with a supported shared
cache. These are different guarantees and may both be needed.

Keep commands focused on arguments/options, explicit actor/system context, progress,
and exit codes. Put reusable work in a service/job. Design import/replay commands to
be bounded and restartable; offer dry-run behavior when writes are significant.
Custom command directories need registration. A skipped isolated execution can be
a successful exit, so exit status alone may not prove the work ran.

Do not assume background scheduling applies to every task type. Verify the supported
API and worker process. Monitor last successful execution, not only cron presence.

## Cache and rate limiting

Choose keys with application/tenant/user/locale and relevant input scope. Set a TTL
and invalidation rule based on tolerated staleness. Do not cache authorization results
or personalized responses under a global key. Handle null values deliberately because
existence helpers differ in their interpretation of stored null.

Use cache-aside/remember for replaceable data. Coordinate expensive fills only if a
stampede matters. Avoid warming a shared cache from uncommitted data. Driver features
such as tags and atomic locks are not universal; inspect actual support.

`flush()` can ignore application prefixes and erase unrelated keys on a shared backend.
Prefer scoped invalidation. A cache prefix is not an isolation guarantee for clearing.
Use an appropriate shared backend for rate limits across processes/hosts; choose keys
from trusted identity and carefully configured client IPs.

## Broadcasting and long-lived workers

Authenticate private/presence channels and authorize each subscription. Channel binding
does not automatically enforce parent scope. Minimize broadcast payloads; public model
properties can leak more than intended. Dispatch after commit when clients query state
in response. Clients need a reconciliation/refetch strategy for missed events.

Reverb is a server, Echo is a client integration, and Laravel events define delivery;
installing one does not complete all three. Preserve channel/event naming conventions.

Queue, Horizon, Octane, and other persistent workers retain code/state. Do not capture
request/config snapshots or actor/tenant state in process-lifetime services. Reset
scoped context and avoid accumulating static arrays. Reload/restart through the
existing process manager during deployment. See [operations](operations.md).

Concurrency child processes do not share the parent's open transaction or in-memory
state. Ensure closures/payloads serialize and worker boot cost is justified; do not
parallelize dependent writes under a false assumption of a shared transaction.

Sources: runtime, queues/events, cache, broadcasting, scheduler, Horizon/Octane/Reverb
topics in [the source map](source-map.md).
