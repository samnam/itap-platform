# Review workflow

Use for a requested review, for a guard-pass over a diff, and as the last check
after writing database code. Report defects in the agreed scope, not every
possible improvement to the schema.

## Contents

- Establish evidence
- Inspect the affected behavior
- Verify proportionately
- Findings

## Establish evidence

1. **Scope.** What was asked: a diff, a migration, a query, a whole schema? For a
   diff, separate what the change introduced from what was already there, and
   say which is which.
2. **Engine and version**, from the project (compose file, driver, migration
   tool, CI image), not from the syntax of one file.
3. **The schema as it is**: the migrations in order, or a schema dump, or the
   ORM models plus the migration history. A review of a query without the
   tables, keys and indexes it touches is a guess.
4. **Size and traffic** of each table the change touches: rows, write rate, and
   whether it is read on a hot path. These decide the severity of most
   migration and index findings. If unknown, ask, or state the assumption next
   to the finding.
5. **Deploy model**: do old and new application code run at the same time? Do
   migrations run before, during or after the code rollout? Are there clients
   (mobile apps) that cannot be updated at once?
6. Load only the references the change needs
   ([SKILL.md](../SKILL.md), "Load details by surface").

## Inspect the affected behavior

| Change | Questions to resolve |
| --- | --- |
| Migration | Does running code survive each step? What lock does each statement take, for how long, and what queues behind it? Is the backfill batched and resumable? What is the way back, and does it lose data? Was an applied migration edited? ([migrations](migrations.md)) |
| Access control | Does every query on owned data carry the tenant or owner condition? What limits the writable fields? Which role does the application connect as? ([security](security.md)) |
| Data-access code | How many queries does one request issue? Is a transaction open across a network call? What happens on a duplicate request or a crash between two systems? Are timeouts and pool limits set? ([data access](data-access.md)) |
| Replicas, caches, several writers | Can a user read stale data right after writing? What wins when two writers conflict? Can a derived store be rebuilt? ([distributed data](distributed-data.md)) |
| Sensitive data | How are passwords and tokens stored? Which columns are personal data, and what deletes them? What reaches logs and error messages? ([security](security.md#sensitive-data)) |

Then read the "tells" table of the engine file, and use
[ai-failure-modes.md](ai-failure-modes.md) for generated code. A pattern match is
a place to read, not a finding.

## Verify proportionately

Run what is safe and say what ran. Safe by default: reading files, a linter on
the migration (squawk, strong_migrations, Atlas, Skeema, sqlfluff where the
project has one), `EXPLAIN` without `ANALYZE` on a development database, tests
that the project already runs against a disposable database.

Ask first: anything on a shared, staging or production database; `EXPLAIN
ANALYZE` (it executes the statement, including writes); any migration; any
statement that changes data or schema.

For a fix, choose proof that can fail for the reported reason:

- **Constraint**: the invalid row is rejected by the database, not by the test's
  own check.
- **Query correctness**: a small fixture with the awkward rows (a `NULL`, a
  duplicate, a tie, a boundary timestamp, a parent with no children, a parent with
  two) returns the expected
  literal result.
- **Index**: the plan before and after, on data of realistic size and
  distribution. A plan on ten rows says nothing.
- **Concurrency**: two real connections interleaved in the failing order, on
  the real engine. A mock cannot show a lock, an isolation level or a
  constraint.
- **Migration**: applied to a copy with the old schema and representative data;
  old code exercised against the new schema where both run together; the lock
  behavior judged from the engine file, since an idle test database never
  queues.
- **Injection**: the hostile input arrives as data and the statement text is
  unchanged.

Report missing proof as a gap with the concrete scenario. State what ran, what
did not, and why.

## Findings

For each finding: **priority, file and line, the trigger that reaches it, the
consequence, and the smallest concrete fix** (the corrected statement, not
"consider an index"). Give the causal chain in a few sentences. Use the host's
review format if one is set.

- **P1**: data loss or corruption, a broken invariant that the database will
  now accept, injection or cross-tenant access, a migration that blocks or
  rewrites a large busy table, a destructive step with no way back, a wrong
  result in something people act on (money, counts, access).
- **P2**: a reproducible defect with narrower reach: a race that needs specific
  timing, a query that is wrong on edge rows, a missing index on a path that
  will be slow at the stated size, a migration unsafe only under mixed versions.
- **P3**: a lower-impact, actionable defect: a redundant index, an inexact type
  with no present harm, a missing constraint on a rule the code already
  enforces in one place.

Rules for calling something a finding:

- **Severity follows consequence and reach.** `CREATE INDEX` without
  `CONCURRENTLY` is nothing on a new table and an outage on a large one.
- **A rule from this skill is not a finding by itself.** Name what goes wrong,
  for whom, and when. A project convention that differs from a default here
  (naming, soft delete, key type) is not a defect unless it causes one.
- **Unverified claims go under open questions**, with what would settle them:
  the table size, the plan, the isolation level in use.
- Disputed practices are listed in [sources.md](sources.md#defaults-not-rules):
  present them as a choice with its cost, not as an error.
- Pure style stays out unless a style review was asked for.

Lead with findings in descending priority. Then the checks that ran and the
open questions. Omit empty sections, compliments and whole-system "safe to ship"
verdicts that the reviewed scope cannot support.
