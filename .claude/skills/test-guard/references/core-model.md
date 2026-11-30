# Core model

The model to hold before writing, reviewing, or deleting a test.

## Contents

- 1. What to optimize for
- 2. Coverage metrics
- 3. A healthy suite
- 4. Definition of a unit test
- 5. Classical (Detroit) vs London (mockist)
- 6. Dependency taxonomy — the operational core
- 7. Unit vs integration vs end-to-end

## 1. What to optimize for

**Optimize for sustainable development speed, never for test count.** Untested code decays —
every edit adds disorder — and tests are the only mechanism that reliably reverses it. A
*badly* tested codebase stagnates too; it just takes longer to get there.

**Every test is a liability with a running cost:** refactoring it when production code moves,
running it on every change, investigating its false alarms, reading it to understand the
behavior it covers. → **A test whose cost exceeds its value must be rewritten or deleted, not
tolerated.** `references/four-pillars.md` makes that judgment concrete.

**When asked to "add tests", never answer with volume.** Add the smallest set covering the
behaviors most likely to break and most costly when broken; report what you deliberately left
untested and why.

**Testability is a one-way signal.** Hard-to-test code is almost always badly coupled code →
fix the design, don't reach for a mock. Easy-to-test code proves nothing.

## 2. Coverage metrics

| Metric | Formula | Fails because |
|---|---|---|
| Line / statement | executed lines ÷ total lines | Depends on formatting. Collapsing an `if` into one boolean return raises coverage with zero change in what is verified. |
| Branch | branches taken ÷ total branches | Format-independent, so strictly better — but still counts *execution*, not *verification*. |

**Neither may ever be a target.** Both measure that code ran, not that its result was checked.
Failure modes to recognize on sight:

- **Unverified secondary outcomes.** A function that returns a value *and* mutates state has
  two outcomes; asserting the return alone leaves the mutation untested at unchanged coverage.
- **Paths inside external libraries are invisible.** `parseInt(input)` shows full branch
  coverage from one happy-path test while null, empty, non-numeric, and overflow inputs go
  unexercised — which is why coverage can never tell you if tests are exhaustive.

**When asked to "get coverage to N%":** report the number as a diagnostic, not a goal; find
*uncovered behavior that matters* (domain logic, error paths, boundaries) and test that; never
exercise a line without asserting its outcome just to move the number; leave genuinely trivial
code uncovered and say so (`references/what-to-test.md`).

**The one legitimate use — a negative indicator.** Below ~60% on code carrying business logic
is proof of a real gap. Any high number proves nothing. A mandated floor produces gaming.

## 3. A healthy suite

- **Wired into the dev cycle** — runs on every change, locally, fast enough that nobody skips it.
- **Aimed at the code that matters** — domain model and complex algorithms get depth;
  infrastructure, external services, and glue get thin or indirect coverage. Requires the
  domain model to be *separable* from application concerns; if it isn't, fix that first.
- **Maximum value per unit of maintenance cost** — not maximum coverage, not maximum tests.

No automated way to grade a suite exists. Judge test by test.

## 4. Definition of a unit test

An automated test that (1) **verifies a single unit of behavior**, (2) **runs fast**, and
(3) **runs in isolation**.

The first two are uncontroversial ("fast enough" is whatever keeps the suite usable).
**The third is contested** — the two schools disagree on what isolation means, and every other
difference between them follows from that one disagreement.

## 5. Classical (Detroit) vs London (mockist)

| | Isolates | A unit is | Substitutes |
|---|---|---|---|
| **London / mockist** | the unit from its collaborators | one class | every dependency except immutable ones |
| **Classical / Detroit** | tests from each other | one behavior, however many classes | shared dependencies only |

**Default to classical.**

- **Test units of behavior, not units of code.** A test should read as a statement a
  non-programmer recognizes ("purchase fails when stock is short"), not a transcript of which
  method called which. Class-per-class granularity produces the transcript.
- **Bug localization is a weak argument.** "Only the broken class's tests fail" is real but
  low-value: you know what you just edited, and one fix clears the cascade. A failure rippling
  across many tests tells you how load-bearing the broken code is.
- **Over-mocking couples tests to implementation** — the decisive objection. Mocked
  collaborators freeze the *how*, so behavior-preserving refactoring still breaks tests →
  false positives → the suite loses resistance to refactoring (`references/four-pillars.md`).
- **"Mocks let me test a huge object graph" solves the wrong problem.** A graph too big to
  assemble in a test is a design defect; mocking hides it.

**Where London genuinely wins:** outside-in TDD (mocks specify collaborators before they
exist), and legacy code whose graph cannot yet be untangled. Both are temporary positions.

## 6. Dependency taxonomy — the operational core

Classify **every constructor parameter and function argument** before deciding how to test.

- **Shared** — reachable by more than one test, so tests can change each other's outcome:
  database, filesystem, static mutable state, a singleton the tests actually reuse.
- **Private** — each test can hold its own instance. A config object injected via the
  constructor is private even if production has exactly one.
- **Out-of-process** — outside the app process, a proxy to data not in memory. Usually shared,
  but a per-test containerized DB or a read-only API is out-of-process *and* private.
- **Volatile** — any marker: (1) needs runtime setup beyond a default dev machine (DB, broker,
  API service); (2) non-deterministic in time (clock, timers); (3) non-deterministic in value
  (RNG, UUID, network responses).

**The axes overlap but are not the same thing.** A DB is all three. The filesystem is shared
and out-of-process but *not* volatile (installed everywhere, deterministic). An RNG is volatile
but private (give each test its own seeded instance). Never infer one property from another.

**Collaborator ≠ dependency.** A collaborator is a dependency that is shared *or* mutable.
Values and value objects (an enum, a `Money`, a date, the literal `5`) are dependencies but not
collaborators — **never substitute them**. Mocking a value object means the design or the test
is wrong.

### Decision table — apply to a real parameter

| The parameter is… | Do this |
|---|---|
| Immutable value / value object | Real thing, constructed inline. |
| Private + in-process + deterministic (domain object, pure calculator) | Real thing. Substituting is over-mocking. |
| Private + volatile (clock, RNG, UUID) | Inject a deterministic instance — fixed clock, seeded generator. Prefer a fake over a mock; assert state, not calls (`references/anti-patterns.md`). |
| Out-of-process but private (read-only API, per-test container) | Real if fast and stable enough, else substitute for speed. Judgment call. |
| Shared (DB, filesystem, static mutable state, reused singleton) | Substitute in unit tests; cover it for real in an integration test. |

Once you decide to substitute, `references/mocks.md` decides *how* — mock (verify interactions)
vs stub (supply data), and when verifying a call is legitimate.

## 7. Unit vs integration vs end-to-end

An **integration test** is any test failing at least one of the three criteria.

| Criterion violated | Typical cause |
|---|---|
| Not isolated from other tests | touches a shared dependency |
| Not fast | crosses a process boundary (hundreds of ms per call) |
| Verifies more than one unit of behavior | merged slow tests, or spanning modules owned by different teams |

A test hitting a real DB violates all three at once.

**End-to-end is a subset of integration testing**, not a separate category — it differs only in
how many out-of-process dependencies are in scope. Integration typically drives one or two
(those you can reset automatically); e2e drives all or nearly all, from the user's vantage
point. "UI tests", "GUI tests", "functional tests" are loose synonyms for e2e. Because e2e
costs the most to maintain, run it last in the pipeline, and expect to still substitute
dependencies you cannot reset — the line is genuinely blurry.

None of this is framework-specific: pytest, jest/vitest, `flutter_test` with mocktail, and
PHPUnit supply the same primitives. The classification decides what you reach for, not the library.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\03_ch01_the_goal_of_unit_testing\chapter.md and D:\Code\pdf_work\output\unit_testing\book\04_ch02_what_is_a_unit_test\chapter.md
