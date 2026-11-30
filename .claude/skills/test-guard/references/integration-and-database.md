# Integration and database testing

An integration test is any test that is not a unit test — it trades speed and isolation for
running more real code. Its job is the wiring unit tests deliberately skip: controllers, ORM
mappings, SQL, serialization, transaction boundaries.

## Contents

- 1. What integration tests are for
- 2. Fail fast instead of testing the edge case
- 3. Managed vs unmanaged out-of-process dependencies — the central rule
- 4. When the real managed dependency is unavailable
- 5. Interfaces for dependencies
- 6. Design guidance
- 7. Logging
- 8. Database testing prerequisites
- 9. Transaction management
- 10. Test data lifecycle
- 11. Reusing code across AAA sections
- 12. Common questions

## 1. What integration tests are for

| | Unit test | Integration test |
|---|---|---|
| Covers | domain model, algorithms | controllers + glue to out-of-process dependencies |
| Protection against regressions | lower | **higher** |
| Resistance to refactoring | lower | **higher** |
| Fast feedback / maintainability | **high** | low |

An integration test loses on two pillars, so it must win bigger on the other two to earn its
place (`references/four-pillars.md`).

**Selection rule: cover the longest happy path — the single execution that touches every
out-of-process dependency — plus any edge case a unit test cannot express. All other business
branches go to unit tests.** Failure mode: one integration test per branch → slow suite that
still misses domain bugs, paid for twice.

- No single path reaches every dependency → add just enough tests to reach each one.
- Trivial and overcomplicated code get no tests (`references/what-to-test.md`).
- A controller test *can* be a unit test if every out-of-process dependency is mocked. Most
  apps have one that must not be mocked — the database (§3).

## 2. Fail fast instead of testing the edge case

**Skip the integration test when an incorrect execution of that path breaks the application
immediately and loudly without corrupting persisted state.** All three must hold:

1. immediate — the first execution of the path fails, not some rare input;
2. loud — an exception propagates; nothing swallowed, no silent default;
3. clean — nothing invalid reaches the database or an unmanaged dependency first.

If any fails — especially (3) — write the test. The production-side counterpart: preconditions,
startup-time config validation, throwing over sentinel returns. A precondition *inside* a
domain object still gets a unit test; the controller's duty to consult it needs no integration
test. Better no test than a test with no value.

## 3. Managed vs unmanaged out-of-process dependencies — the central rule

|  | Managed | Unmanaged |
|---|---|---|
| Who talks to it | only your application | your app **and** other parties |
| Communication is | implementation detail | **observable behavior** |
| In integration tests | **use the real instance** | **replace with a mock** |
| Assert on | final state | the interaction/message |
| Needs an interface? | no | yes, to enable mocking |
| Typical | application database, own cache, own file storage | SMTP, SMS/push, a bus other systems consume, third-party APIs, webhooks you emit |

**Managed → real.** Its schema is yours alone; no outsider observes how you store things.
Mocking it pins the test to that private schema, so a column rename or ORM swap turns the
suite red for nothing — a false-positive factory. The real instance also exercises reads and
writes together.

**Unmanaged → mock.** Other parties depend on the exact messages you emit, so backward
compatibility with those messages *is* observable behavior; a mock freezes the communication
pattern across refactorings. See `references/mocks.md`.

### Decision procedure

1. Out-of-process? No → no double at all.
2. Can any system other than yours read or receive what you put there? No → **managed**: real
   instance, assert final state.
3. Yes → **unmanaged**: mock, assert messages.
4. Partly → split it (below).

**Mixed case — a database another application reads.** The shared tables are a message bus
whose rows are messages: mock that portion and verify the communication pattern; treat the
rest of the same database as managed and verify final state. Never casually change the shape
or write pattern of shared tables — you cannot see who breaks. Integrating systems through a
shared database is a design failure; prefer an API or a real bus. This split is damage control.

## 4. When the real managed dependency is unavailable

**Do not mock the database as a consolation prize — write no integration tests at all and put
the effort into unit-testing the domain model.** A database-mocking "integration" test asserts
only which repository methods the controller called: near-zero added protection over existing
unit tests, brittle under refactoring, large plumbing bill.

Mitigations to try first: a containerized instance of the same engine (Docker/Testcontainers)
per suite; one instance per developer machine and per CI worker; a scratch schema or namespace
per worker on a shared server. A container running the *same* engine is fine — a *different*
engine is not a mitigation (§10).

## 5. Interfaces for dependencies

**An interface with exactly one implementation is not an abstraction and buys no loose
coupling.** Real abstractions are discovered once a second implementation exists; inventing one
for a hypothetical future violates YAGNI and adds a file to read per file you write.

**The only legitimate reason to define one is to enable mocking:**

| Dependency | Interface? |
|---|---|
| Unmanaged out-of-process | **yes** — you will mock it |
| Managed out-of-process (database, repositories) | **no** — inject the concrete class |
| In-process / domain class (`IUser`) | **no** — a red flag; it exists only to mock domain interactions, which yields brittle tests |

In duck-typed languages (Python, TS, Dart) you can double a concrete class directly — the rule
still bans protocols/abstract classes written solely for tests.

## 6. Design guidance

- **Give the domain model an explicit boundary** — one module or package holding all domain
  knowledge and nothing else. That boundary is what makes "unit test vs integration test" a
  mechanical call.
- **Reduce layers.** Each layer adds indirection but no testable behavior, and invites a
  per-layer test that mocks the layer below — weak protection *and* zero resistance to
  refactoring. Three layers suffice for most backends: domain, application services
  (controllers), infrastructure.
- **Eliminate circular dependencies.** A cycle (typically a callback) forces an interface plus
  a mock purely to break the graph. Fix it by having the callee **return a value** instead of
  calling back. An interface only hides the cycle at compile time; it persists at runtime and
  costs the same to understand.

## 7. Logging

| | Support logging | Diagnostic logging |
|---|---|---|
| Audience | support staff, ops, business | developers only |
| Status | business requirement → **observable behavior** | **implementation detail** |
| Test it? | **yes**, mock the domain logger | **never** |

**Express support logging through a domain-language wrapper.** Define a `DomainLogger` with
one method per business-required event (`userTypeChanged(id, from, to)`) on top of the generic
logger; mock *that* and assert the event. Asserting formatted log strings is asserting on
implementation detail. Same spirit as structured logging: capture data, render separately. Put support and diagnostic
logging on separate interfaces so types enforce the distinction, not discipline.

**Keep the logger out of the domain model.** A domain object that must report a support event
records a domain event; the controller translates it into a `DomainLogger` call. Otherwise the
domain class slides into overcomplicated code. Unit-test the recorded event; integration-test
the resulting logger call. Controllers may call `DomainLogger` directly.

**How much:** support logging is fixed by the business. Diagnostic logging should be rare —
ideally unhandled exceptions only; it clutters code and wrecks the log's signal-to-noise ratio.
Add it to debug, then delete it.

**Pass loggers explicitly** (constructor or method parameter). Static/global lookup hides the
dependency and resists testing. If explicit injection feels unbearable, that is the signal: you
log too much or have too many layers.

## 8. Database testing prerequisites

**Rule: the schema lives in source control beside the code.** A "model database" instance as
the reference point gives you no change history and two competing sources of truth. No schema
change outside source control.

**Rule: reference data is part of the schema.** Reference data = data the application never
modifies but needs to run (lookup/enum tables, seeded roles). Test: *can the app write it?*
Yes → regular data; no → reference data. Ship it through the same mechanism as tables.

**Rule: every developer and every CI job gets its own instance.** Sharing means tests interfere
and one non-backward-compatible change blocks the team. Local (or a local container) is fastest.

**Rule: deliver schema through migrations, not state comparison.**

| | State-based (declare schema, tool diffs) | Migration-based (explicit ordered scripts) |
|---|---|---|
| State | explicit | implicit (assembled from migrations) |
| Migration | implicit (tool-generated) | explicit |
| Merge conflicts | easier | harder |
| **Data motion** | **cannot express it** | **expressed directly** |

Data motion — reshaping existing rows to fit a new schema — decides it. Splitting `name` into
`first_name`/`last_name` is not a schema diff; it needs domain rules no comparison tool can
infer, because schema is objective while data is context-dependent. Merge conflicts are a
weekly annoyance; unmigratable production data is unrecoverable. State-based is acceptable only
before the first production release.

**Never edit a committed migration — add a new one.** Only exception: the committed migration
would cause data loss.

Equivalents: Alembic, Django migrations, Flyway/Liquibase, Prisma Migrate / Drizzle Kit / Knex,
Doctrine Migrations, Drift (Dart), ActiveRecord migrations.

## 9. Transaction management

**Separate connections from units of work.** Two distinct decisions: *what data to change*
(repositories) and *whether to keep or discard it* (transaction / unit of work). A repository
is short-lived and always runs on top of the current transaction, which spans the operation.

**One unit of work per business operation, committed by the controller at the very end.** Any
early return or thrown error then leaves the database untouched. Without it, each repository
call opens its own transaction, a mid-operation failure persists half the change, and the data
goes silently inconsistent. Most ORMs give this for free (SQLAlchemy `Session`, EF `DbContext`,
Doctrine `EntityManager`, Prisma `$transaction`, Drift transactions). Multiple transactions are
fine for read-only operations. Document stores without multi-document transactions solve it by
shaping documents so one business operation touches exactly one document (one aggregate).

**Rule: an integration test must use transactions separate from the SUT's — at least three,
one per arrange / act / assert.** Sharing the unit of work puts the test in a setup production
never has: the ORM identity map hands the assert section the same cached objects the act
section mutated, so assertions pass without anything reaching the database — a false negative
hiding a broken mapping or a missing commit. Arrange and assert must also be separate, so the
assert section re-reads persisted state instead of the objects it just inserted. Read back
through the same code the production path uses, so the test exercises writes *and* reads.

## 10. Test data lifecycle

**Run integration tests sequentially** against a shared instance, or give each parallel worker
its own database/schema. Parallelizing against one instance demands globally unique test data
and conflict-free cleanup — rarely worth it. Most runners can disable parallelism for a tagged
group (pytest markers/`-p no:xdist`, `vitest --no-file-parallelism`, xUnit collections, PHPUnit
groups).

**Clean up at the *start* of a test, in one place shared by all integration tests.**

| Strategy | Verdict |
|---|---|
| Restore backup / recreate container per test | correct but far too slow |
| Delete at the **end** | skipped whenever the run crashes, is killed, or stops in a debugger → poisoned next run |
| Wrap the test in a never-committed transaction | hides bugs: the overarching transaction is a setup production never has — same defect as sharing a unit of work |
| **Delete at the start** | **use this** — fast, self-healing, production-identical semantics |

No teardown phase needed; cleanup is the first thing arrange does. Write the deletion script by
hand in foreign-key order — auto-resolving dependencies or disabling constraints is needless
complexity. **It must delete all regular data and none of the reference data**, which belongs
to migrations alone.

**Avoid in-memory database substitutes** (SQLite standing in for Postgres, in-memory ORM
providers, fake drivers). They offer speed and free isolation but differ in types, constraint
enforcement, transaction semantics, SQL dialect, and concurrency — and every divergence becomes
a false positive or, worse, a false negative. A suite passing against a different engine has
not verified what you ship. **Use the same DBMS vendor as production; a different version or
edition is usually fine.**

## 11. Reusing code across AAA sections

| Section | Technique |
|---|---|
| Arrange | **factory helpers with default arguments** (`createUser(email: …, type: …)`) — pass only what the scenario cares about, so the test shows what is relevant. Prefer these over fluent builders where the language has named/optional arguments. |
| Act | a **decorator helper** wrapping the controller call with creation and disposal of the unit of work, reducing act to one line. |
| Assert | **query helpers** (`queryUser(id)`) plus a small fluent assertion API (`user.shouldExist().withEmail(…)`) via extension methods, helper functions, or custom matchers. |

**Where they live:** the test class by default; extract to a shared helper only once
duplication is real (rule of three). **Do not hoist them into a base class** — reserve that for
what must run in *every* integration test, i.e. the data cleanup.

These helpers create more transactions than a hand-rolled test. Accept it: a little feedback
speed traded for a lot of maintainability, the right trade when the database is local.

## 12. Common questions

**Should you test reads?** Far less than writes. A bad write corrupts data and can damage
external systems; a bad read shows one wrong screen. Raise the bar: cover only the most complex
or business-critical reads, with integration tests against a real database — reads have no
domain model, so there is nothing for a unit test to grip. Reads need no ORM either; plain
queries are simpler and faster.

**Should you test repositories separately?** No. Repositories are controller-quadrant code:
little complexity, out-of-process dependency. A repository test therefore carries full
integration-test maintenance cost while its protection almost entirely overlaps the integration
test of the operation it serves. **Cover repositories inside that overarching test.** If a
repository holds real mapping complexity, extract it into a pure collaborator-free mapper and
unit-test the mapper; with an ORM the mapping cannot be verified without touching the database,
so accept the overarching test. Same reasoning for thin dispatcher/translator classes that turn
domain events into calls on unmanaged dependencies — too little protection for too much mock
machinery.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\12_ch08_why_integration_testing\chapter.md and D:\Code\pdf_work\output\unit_testing\book\14_ch10_testing_the_database\chapter.md
