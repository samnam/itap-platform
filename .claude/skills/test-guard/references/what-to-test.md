# What To Test — the four types of code, and what to refactor first

Given a codebase, this file decides **where tests belong** and **what must be restructured
before tests are worth writing**. Run the classification first; write tests second. Adding
tests without classifying is how a suite ends up 80% covered and 0% useful.

## Contents

- 1. The two-axis model
- 2. Recognizing each quadrant in real code
- 3. The Humble Object pattern — the universal splitter
- 4. The refactoring sequence (execute in this order)
- 5. Optimal coverage per quadrant
- 6. Preconditions and guard clauses
- 7. Conditional logic in controllers — the hard case

## 1. The two-axis model

Classify every class/function on two independent axes.

- **Vertical — complexity or domain significance.** Complexity = number of decision points.
  Domain significance = how directly the code serves a user-visible business rule. Either
  alone qualifies as "high": a branchless price calculation scores high, and so does a
  branch-heavy utility with no domain meaning.
- **Horizontal — number of collaborators.** A **collaborator** is a dependency that is
  mutable or out-of-process (or both). Values, value objects, immutable config → **do not
  count**. Implicit collaborators (global, singleton, static facade, service locator,
  `DateTime.now`, framework ambient context) **do count** as much as injected ones — you
  still have to arrange them in the test.

|  | **Few collaborators** | **Many collaborators** |
|---|---|---|
| **High complexity / domain significance** | **Domain model & algorithms** → unit-test thoroughly. Best return in the codebase. | **Overcomplicated code** → **do not test as-is. Split it.** This is the whole point of the model. |
| **Low complexity / domain significance** | **Trivial code** → do not test at all. | **Controllers** → a *small* number of integration tests. Not unit tests. |

**Core rule: the more important or complex the code, the fewer collaborators it may have.**
Code is allowed to be *deep* (complex) or *wide* (orchestrating many things) — never both.

**Why misclassification is the most expensive mistake:** the code-to-test ratio rises
steeply with complexity and collaborator count — a 3-collaborator class costs several times
the setup of a collaborator-free one for the same assertion. Spend that budget in the
top-right quadrant and you pay maximum cost for a test that is also brittle. Better no test
than a bad test.

## 2. Recognizing each quadrant in real code

**Cyclomatic complexity** = `1 + number of decision points`. Count each `if`, `else if`,
`for`/`while` with a condition, `case`, ternary, `catch`, and each `&&`/`||`/`??` (a
compound condition `if (a && b)` is two decision points, so complexity 3). It equals the
number of independent paths, i.e. the number of tests needed for full branch coverage.

Also count **hidden branches inside libraries you call**: index access, casts/parses,
date arithmetic, serialization. Code with complexity 1 on paper can still be test-worthy
because the library makes decisions on your behalf (a raw-data → object mapper is the
classic case: one visible branch, many latent failure modes).

| Quadrant | Signals to grep/read for |
|---|---|
| Domain model / algorithms | Branching on business rules (statuses, tiers, limits, permissions, money). Constructor takes 0–2 params, all values or other domain objects. No `import` of http/db/fs/clock/logger. Methods return values or mutate only own fields. |
| Trivial code | Constructors that only assign, one-line getters/setters, DTOs, enums, pass-through delegation, generated code, `toString`. Complexity 1, no rule. |
| Controllers | Long constructor parameter list (3+ injected services), sequence of `await` calls to repositories/clients/buses, few or no `if`s on business state, no arithmetic. Reads → calls one domain object → writes. |
| Overcomplicated code | **A method that both decides and performs I/O.** Business branching interleaved with `await repo.save(...)` / `httpClient.post(...)` / `bus.publish(...)`. Also: a domain entity that loads or persists itself (Active Record), a class needing 3+ mocks to instantiate in a test, a "fat controller" with domain rules inline, a UI/state class that computes eligibility and then calls a service. |

**Fast triage heuristic:** if you cannot instantiate the class in a test without a mock, and
it also contains a business `if`, it is overcomplicated → refactor before testing.

## 3. The Humble Object pattern — the universal splitter

When code is hard to test because it is fused to something untestable (I/O, a message bus,
a UI framework, threads/timers, the clock), **extract the logic into a separate object and
leave behind a humble shell that only wires things together**. The shell contains no
decisions, so it needs no unit tests.

```text
BEFORE  Thing.doWork():   load → decide → branch → persist → notify     (untestable)

AFTER   Shell.doWork():   data   = port.load()          # no decisions
                          result = Core.decide(data)    # pure, testable
                          port.persist(result)
                          port.notify(result.events)
        Core.decide(data) -> Result                     # no collaborators
```

Same idea under other names: **functional core / mutable shell**, hexagonal architecture's
domain vs application-service split, MVP/MVVM (the Presenter/ViewModel is the humble object
gluing view and model), DDD Aggregates. See `references/styles-and-architecture.md` for the
styles this unlocks (output-based and state-based instead of communication-based) and
`references/mocks.md` for which remaining calls may be mocked.

**Flutter/Dart, specifically:** a `StatefulWidget`, `State`, `ChangeNotifier`, or `Cubit`
that decides *and* calls a repository is exactly the overcomplicated quadrant. The
widget/state class must be the humble object — layout, `setState`, navigation, service
calls. Eligibility rules, validation, derived state, and transitions belong in a plain Dart
object with no Flutter import, unit-tested with plain `test()` — no pump, no `mocktail`.
Equivalents: React hook vs. pure reducer, Django view vs. domain service, Laravel
controller vs. action class.

## 4. The refactoring sequence (execute in this order)

1. **Make implicit dependencies explicit.** Replace globals/statics/`new Database()` inside
   the class with constructor injection. → Mock count *rises*; testability improves only
   slightly. **This step alone is not enough** — an out-of-process dependency behind an
   interface is still out-of-process, and mocking your own DB produces brittle tests. It is
   a stepping stone, not a destination.
2. **Introduce an application-service / controller layer** owning all orchestration and I/O.
   Move every read and write out of the domain class; the domain method now takes plain
   data and returns plain results. → Domain class drops to **zero collaborators**, mock
   count in its tests **0**. The controller is now ugly but shallow.
3. **Push non-trivial decisions out of the controller back into the domain model.** Two
   moves cover most cases: (a) extract raw-data → object *reconstruction* into a factory or
   ORM mapping (utility code, top-left quadrant, worth testing); (b) when a domain method
   returns something that isn't about itself ("here's the company's new headcount"), that's
   a **missing abstraction** — create the class that owns that data and give it behavior
   (`company.isCorporateEmail(x)`, `company.changeHeadcount(delta)`), per tell-don't-ask.
   → Domain classes gain 1–2 *in-process* collaborators; acceptable, barely dents
   testability.
4. **Keep pulling until the controller has no business branching left.** Target shape:
   prepare → call one domain method → act on its result. → The controller needs only a
   handful of integration tests, and side effects stay in memory until the final write, so
   domain tests assert on returned values and object state, never through mocks.

Stop condition: the top-right quadrant is empty and no controller contains an `if` on
business state (an `if (error != null) return error;` acting on a domain decision does not
count — that's the acting phase, not decision-making).

## 5. Optimal coverage per quadrant

| Code | Unit tests | Integration tests | Leave untested |
|---|---|---|---|
| Domain model (entities, rules, invariants) | **Yes — thorough.** One test per business branch, plus each domain-significant precondition. | No | — |
| Algorithms / utility (parsers, mappers, factories, formatters, calculators) | **Yes — same thoroughness as domain.** Domain significance is not required; complexity is enough. Parameterize the cases. | No | — |
| Controllers / application services | **No.** | **Yes — one per use case happy path, plus branches that only exist because of I/O outcomes** (uniqueness checks, external failures). | Their delegation to domain objects |
| Trivial (constructors, getters, DTOs, enums) | No | No | **All of it** |
| Overcomplicated | Neither — **refactor first** (§4) | | |

**Rule: every branch of business logic deserves at least one test.** Enumerate the branches
by computing cyclomatic complexity of the domain method; that number is your test count
floor. Combine cheap cases with parameterized tests (`@pytest.mark.parametrize`,
`test.each`, `@DataProvider`, a `for` over a const table in Dart) rather than duplicating
bodies — see `references/test-anatomy.md`.

## 6. Preconditions and guard clauses

**Test a precondition if it encodes a real domain requirement; skip it if it only exists to
catch programmer error.**

| Guard | Test it? | Why |
|---|---|---|
| `require(headcount + delta >= 0)` | **Yes** | A class invariant a domain expert would state out loud. |
| `require(amount > 0)` on a payment | **Yes** | Business rule with a user-visible consequence. |
| `require(rawRow.length >= 3)` in a mapper | **No** | Defensive check against a coding/mapping bug; no domain meaning. |
| Null/type assertions the type system already enforces | **No** | Noise. |
| Argument checks on an internal helper | **No** | Implementation detail; will move on the next refactor. |

Ask: "would a non-programmer stakeholder recognize this as a rule?" Yes → test it. No →
keep the guard in production code, write no test.

## 7. Conditional logic in controllers — the hard case

The clean read → decide → write shape breaks when a decision mid-operation determines
whether to hit an out-of-process dependency. You then have three attributes and can keep
only two:

- **Domain model testability** (few/no out-of-process collaborators in domain classes)
- **Controller simplicity** (no business decision points in the controller)
- **Performance** (no unnecessary out-of-process calls)

| Response | Keeps | Gives up | Verdict |
|---|---|---|---|
| **A. Push all reads/writes to the edges** — load everything up front, decide, then write unconditionally | Controller simplicity, domain testability | Performance (extra calls that are often wasted) | Fine when the extra call is cheap or rare. Start here. |
| **B. Inject the out-of-process dependency into the domain model** | Performance, controller simplicity | Domain testability | **Usually the worst option — avoid.** It drags the domain model straight back into the overcomplicated quadrant and reintroduces mock machinery in exactly the tests that should be mock-free. |
| **C. Split decision from action** | Performance, domain testability | Controller simplicity (mitigable) | **Default recommendation.** |

**Default: C, with the two mitigations that keep the controller from drifting into
overcomplicated code.**

**`canDoX()` / `doX()` pair.** Expose the check as a domain method returning a result/error,
and make its success a *precondition* of the action:

```text
Domain:      canChangeEmail() -> Error?        # all validations live here
             changeEmail(...)  { require(canChangeEmail() == null); ... }
Controller:  err = user.canChangeEmail(); if (err != null) return err;   # acting, not deciding
             ...load what's now certainly needed...
             user.changeEmail(...)
```
The controller cannot skip the check, so no business logic leaks out of the domain model,
and you **do not test that `if` in the controller** — unit-testing the precondition on the
domain class is sufficient.

**Domain events.** When the controller would have to work out *what happened* in order to
notify the outside world, have the domain object record immutable past-tense events
(`EmailChanged(userId, newEmail)`) in a collection, and let the controller drain it into the
bus/webhook/queue after the operation. → The "should we notify?" decision returns to the
domain model and becomes assertable in a plain unit test
(`expect(user.events, [EmailChanged(1, 'x@y.z')])`) instead of via a mock on the bus.
Note the asymmetry: DB writes may stay unconditional (private, managed dependency — see
`references/integration-and-database.md`), while messages to external systems are observable
behavior and must be emitted only when the change truly occurred.

**Accept residual fragmentation.** Some decisions cannot leave the controller — uniqueness
checks requiring a query, branching on an external call's failure. Put those in the
controller, cover them with integration tests, and don't contort the domain model to absorb
them.

**Assertions across layers:** test each layer from its caller's point of view and never
verify the calls it makes downward. A controller test asserts final state and the message
actually sent — not that it called `user.changeEmail()`. A `User` test asserts
`company.headcount` changed — not that `company.changeHeadcount()` was invoked. Each
layer's internals become the next layer's observable behavior. See `references/mocks.md`.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\10_ch07_refactoring_toward_valuable_unit_tests\chapter.md
