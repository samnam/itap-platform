# Anti-Patterns — the review checklist

Scan a test file top to bottom against this catalog. Each entry: what to grep for, which
pillar it destroys (`references/four-pillars.md`), the replacement.

## Contents

- 1. Testing private methods
- 2. Exposing private state to enable a test
- 3. Leaking domain knowledge into tests
- 4. Code pollution
- 5. Mocking concrete classes
- 6. Working with time
- 7. Further anti-patterns
- Suite-level smells

## 1. Testing private methods

### Testing a private method directly
**Signal:** reflection/`getattr`/`@ts-ignore`/`// ignore: invalid_use_of_visible_for_testing`
used to reach a member; a member whose visibility was widened in the same commit that added
its test; a test named after a helper (`_calculateTaxes`, `#normalize`) rather than a rule.
**Why it's wrong:** private members are a proxy for implementation details. Coupling a test
to one guarantees a false positive on the next refactoring that renames or inlines it —
resistance to refactoring collapses, and that pillar is the one you cannot buy back later.
**Fix:** drive the private code through the public entry point that uses it, and assert on
the outcome that entry point produces.

### The private method is not reachable through the public API
**Signal:** you cannot construct inputs that make the public method exercise the branch —
coverage stays low no matter what you feed the SUT.
**Why it's wrong:** this is a design report, not a testing problem. Two diagnoses only:
| Diagnosis | Evidence | Action |
|---|---|---|
| Dead code | No caller reaches the branch; leftover from a refactoring | Delete it. Do not test it. |
| Missing abstraction | The private method holds real business rules (pricing, eligibility, scheduling) while its public caller is thin | Extract it into its own class/function and test it publicly |
**Fix:** after extraction, the new unit takes plain inputs and returns a plain value → test
it output-based (`references/styles-and-architecture.md`). The original class keeps one
test proving it delegates and formats.
**Exception:** none. "Make it public just for the test" is never the third option.

### Genuinely private *and* observable
**Signal:** a private constructor or factory that exists to satisfy an ORM, deserializer,
or DI container — not to hide anything from the domain.
**Why it's wrong to hide behind the rule:** the member has a real client (the framework),
so it *is* observable behavior; refusing to test it leaves entity reconstruction unverified.
**Fix:** widen it, and put every invariant the type needs into it (an approved record must
carry an approval time, etc.). A precondition-checked public constructor improves the API.
**Exception:** if you want the public surface minimal, instantiate via reflection in tests
only — you are copying what the ORM already does. Never use reflection to reach logic.

**General principle — the rule the whole section reduces to:** test observable behavior
only. Visibility is a heuristic for that, not the definition. Ask "does a real client
depend on this?", not "is this keyword `private`?" See `references/mocks.md`.

## 2. Exposing private state to enable a test

**Signal:** a getter, setter, `@visibleForTesting`, `internal`, `public` field, or
`toJson()` used by no production caller; grep the accessor's name across `lib/`/`src/` and
find hits only in `test/`.
**Why it's wrong:** the test is given privileges production code does not have, so it
verifies a state shape rather than a behavior. Any restructuring of that state is a false
positive; the pillar lost is resistance to refactoring.
**Fix:** assert through whatever consumes the state. If `promote()` flips an internal
status, assert the *discount* that status produces, before and after. For value objects,
compare whole instances with structural equality instead of poking at fields.
**Exception:** once production code starts reading the member, it has become observable —
assert on it freely. The trigger is a production caller appearing, not test convenience.
See `references/styles-and-architecture.md`.

## 3. Leaking domain knowledge into tests

**Signal:** the expected value is computed, not written: `expect(add(a, b), a + b)`,
`expected = price * (1 - rate)`, an arrange block that mirrors the SUT's formula, a helper
in the test file that re-derives what the SUT derives.
**Why it's wrong:** the test asserts the formula against itself, so it passes for every
wrong formula → near-zero protection against regressions, and when it does fail the team
pastes the new formula in without diagnosing.
**Fix:** hardcode expected results computed by hand, by a domain expert, by a spreadsheet,
or by the legacy implementation you are replacing. `expect(add(11, 33), 44)`.
**Exception:** none. Parameterizing the same computation across ten cases multiplies the
mistake — the expected value must be a literal in each case row, not an expression over the
inputs.

## 4. Code pollution

**Signal:** in production code — `isTestEnvironment`, `if (kDebugMode)` guarding business
behavior, `NODE_ENV === 'test'`, `if (mock) return`, a boolean constructor flag a test sets.
**Why it's wrong:** the switch is production code that only tests need. It must itself be
tested, it adds a code path that can be reached in production by accident, and it welds
test concerns into the maintenance cost of the shipped system.
**Fix:** substitute at a real seam. Extract an interface / abstract class, ship the real
implementation, and let the test supply a fake. An interface is also test-driven surface,
but it is contract-only: no branches, no bugs, no path that can fire in production.
**Exception:** none for behavior switches. Note this doubles as a code-style violation —
no boolean parameters that switch logic; split the type instead.

## 5. Mocking concrete classes

**Signal:** `Mock<ConcreteClass>` with `CallBase`/`callThrough`, `jest.spyOn(realObj, ...)`
leaving the rest live, `mocktail` fakes extending a production class, a method made
`virtual`/`open`/non-final purely so a test can override it.
**Why it's wrong:** you are keeping half of a class and replacing the other half, which is
proof the class has two responsibilities — usually domain logic plus out-of-process
communication. Partial mocks freeze that mix in place and couple the test to which half is
which.
**Fix:** split along the seam you were about to mock. Gateway/repository (behind an
interface, stubbed) on one side; pure calculation taking plain inputs on the other. The
caller now receives both and orchestrates — Humble Object (`references/what-to-test.md`).
**Exception:** none. If splitting looks impossible, that is the finding to report.

## 6. Working with time

**Signal:** `DateTime.now()`, `Date.now()`, `new Date()`, `datetime.now()`, `time.time()`
inside domain or application code; tests that compare timestamps with a tolerance, or that
fail near midnight / month boundaries / in another timezone.
**Why it's wrong:** ambient time is a hidden input, so the value in *act* differs from the
value in *assert* → flaky false positives, and the failure teaches the team to distrust the
suite.
**Fix (ranked, take the highest one you can):**
| Rank | Approach | Note |
|---|---|---|
| Best | Pass the instant in as a plain parameter: `approve(now)` | Domain code becomes a pure function; test passes a fixed literal |
| Acceptable | Inject a clock abstraction as a constructor dependency | Use at the edge — controller resolves the clock, then passes the value inward |
| Never | Static/ambient mutable holder (`Clock.setNow(...)`, module-level patched global) | Shared mutable state across tests → order dependence, and it pollutes production code |

One-liners: Dart — inject `DateTime now` or a `Clock`, avoid `clock` package globals in
domain code; Python — parameter over `freezegun`/`monkeypatch` of `datetime`; TS —
parameter over `jest.useFakeTimers()`.

## 7. Further anti-patterns

### Assertion-free test
**Signal:** a test body with no `expect`/`assert`; or the only check is "did not throw"
(`await sut.run(); // no exception`), an empty `catch` around the act, a bare `expect(result, isNotNull)`, or a print.
**Why it's wrong:** it can only fail on a crash → almost no protection against regressions
while inflating coverage numbers, which is worse than no test because it buys false
confidence.
**Fix:** assert the returned value, the resulting observable state, or the message sent to
an out-of-process dependency.
**Exception:** a deliberate "does not throw" test for a validator whose contract *is* not
throwing — state it in the name and assert the thrown/not-thrown outcome explicitly.

### Asserting on stub interactions
**Signal:** `verify(stub.getX()).called(1)` / `expect(repo.find).toHaveBeenCalledWith(...)`
against something that only *supplies* data.
**Why it's wrong:** a stub is an input; checking that you read your input asserts how the
SUT is written, not what it does → guaranteed false positive on refactoring. Only
communications with unmanaged out-of-process dependencies deserve verification.
**Fix:** delete the verification; assert on the result the data produced. See
`references/mocks.md`.

### Tests mirroring production structure one-to-one
**Signal:** one test class per production class, one test method per public method, names
like `getUser_returnsUser`; the test tree is a mirror of `src/`.
**Why it's wrong:** it makes the test suite a second copy of the design, so every rename or
move forces test churn, and behaviors that span classes go untested.
**Fix:** organize tests by behavior/use case and name them as a rule a non-programmer would
recognize (`references/test-anatomy.md`). One production class may deserve six behavior
tests or zero.

### Shared mutable state / order-dependent tests
**Signal:** module-level or `static` variables mutated in tests, a fixture built once in
`setUpAll`/`beforeAll` and mutated per test, singletons and DI containers not reset, tests
that pass alone but fail in a full run (or vice versa).
**Why it's wrong:** the tests share a dependency, so they are no longer unit tests — results
depend on execution order → both false positives and false negatives, and the suite loses
trust.
**Fix:** construct fresh state per test in a private factory method; reset registries in
teardown. Share only immutable data and pure builders.
**Exception:** genuinely read-only fixtures (a constant sample payload) may be shared.

### One test asserting several unrelated behaviors
**Signal:** multiple act blocks, `// and then` comments, arrange/act/assert cycles repeated,
a name joined by "and", ten assertions spanning unrelated fields.
**Why it's wrong:** the first failure hides the rest, and the name no longer describes a
single rule → diagnosis time goes up, maintainability down.
**Fix:** one behavior per test, one act. Multiple assertions on *one* outcome are fine —
multiple *acts* are not.

### Conditional logic inside a test
**Signal:** `if`, `switch`, `try/catch` around the act, loops that build expectations, a
ternary choosing the expected value.
**Why it's wrong:** a test with branches has untested branches of its own, and you cannot
tell by reading which path ran → the test stops being a specification.
**Fix:** split into one test per branch, or make it a parameterized case table with literal
expected values per row.
**Exception:** a loop asserting the same invariant over a collection is acceptable, and a
property test (generated inputs, one invariant asserted for each) is that case; a loop
that *computes* the expectation is leak (#3).

## Suite-level smells

Review these across files, not inside one:

- **Mock count per test trending upward.** Averages above 2–3 doubles per test mean the
  design has no functional core to test directly — fix the architecture, not the tests.
- **A test file that must change every time its production file is refactored.** Check git
  history: test and production file always co-changing without a behavior change is the
  signature of implementation coupling.
- **High coverage, low confidence.** Coverage climbing while bugs still ship → assertion-free
  or stub-verifying tests. Sample ten tests and ask what real bug each would catch.
- **Uniform test size and shape across the whole suite.** Every class tested the same way
  means the suite ignores the four-code-type distinction (`references/what-to-test.md`);
  trivial code is being tested at the same cost as domain logic.
- **Flaky list that never shrinks.** Almost always time, shared state, or real I/O in a
  unit test (`references/integration-and-database.md`).
- **Tests deleted or skipped to make CI green.** Treat any `skip`/`@Ignore`/`xit` without a
  linked ticket as a failing test.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\16_ch11_unit_testing_anti_patterns\chapter.md
