# Workflow: three procedures

Pick the procedure that matches the request, run it in order, and read only the reference
files each step names.

---

## Contents

- A. "Add tests to this codebase"
- B. "I just changed this code — test it"
- C. "Review / refactor these tests"
- Reporting format

## A. "Add tests to this codebase"

The request is almost never "write tests for every file". The valuable answer is a small
suite aimed at the code that carries risk. Do not start writing tests until step 4.

**1. Learn the project's conventions before writing anything.**
Follow "Adapt to the project first" in SKILL.md.

**2. Find the out-of-process dependencies.**
Grep for database clients, HTTP clients, SMTP, message-bus publishers, filesystem access,
clock and randomness sources. Classify each as managed or unmanaged
(`references/integration-and-database.md`). This determines the whole shape of the suite:
managed ones get used for real, unmanaged ones get mocked at the edge.

**3. Map the code into the four quadrants** (`references/what-to-test.md`).
Produce an explicit list before writing tests.

**4. Write the domain-model tests first.**
Highest value per unit of effort, and they are output-based or state-based with no mocks
(`references/styles-and-architecture.md`). One test per branch of business logic.
Structure per `references/test-anatomy.md`.

**5. Then the integration tests.**
Cover the longest happy path that touches every out-of-process dependency, plus edge cases
unit tests cannot express. Mock only unmanaged dependencies, at the system edge
(`references/mocks.md`).

**6. Report what you deliberately left untested and why.**
Trivial code and untouched quadrants are conscious omissions, not gaps. Say so — otherwise
the next person "fixes" it by adding worthless tests.

**Stop condition:** every branch of business logic has a test, every out-of-process
dependency is exercised by at least one integration test, and no test asserts on an
internal collaborator interaction. Coverage percentage is not a stop condition
(`references/core-model.md`).

### When the code is overcomplicated

Do not test it in place, and do not write a mock-heavy test to "get it covered". Either:
- apply the Humble Object split (`references/what-to-test.md`) and then test the extracted
  logic, or
- if refactoring is out of scope, say so explicitly and write a small number of integration
  tests around it rather than fragile unit tests. Flag the debt.

### When there are no tests at all and the code resists testing

That is the **legacy-code** skill's job first: break dependencies, get a harness, write
characterization tests to pin current behavior. Come back here to decide which of those
tests are worth keeping long-term and to reshape them into valuable ones.

---

## B. "I just changed this code — test it"

1. Classify the changed code by quadrant. Trivial → no test. Controller → integration test.
   Domain logic → unit tests.
2. Write the test against the **observable behavior** the change produced, not the code
   path it took (`references/mocks.md`). Ask: what would a caller notice?
3. Prefer output-based assertions. Fall back to state-based. Use a mock only if the change
   is an outgoing interaction with an unmanaged dependency.
4. Run the suite. A test that passes on the first run without ever having failed has not
   been verified — break the production code deliberately (or write the test before the
   fix) and confirm the test fails for the expected reason.
5. Self-check with the list in SKILL.md before presenting.

---

## C. "Review / refactor these tests"

**1. Read the production code first.** You cannot judge whether a test couples to an
implementation detail without knowing what the observable behavior is.

**2. Scan for anti-patterns** (`references/anti-patterns.md`). This is a mechanical pass —
grep-able signals first: assertions on stub calls, private-member access, test-only
production flags, `DateTime.now()`/`time.time()`/`Date.now()` in the SUT's path, `if`
statements in tests, tests with no assertion.

**3. Score the survivors against the four pillars** (`references/four-pillars.md`). The
decisive question for each test: *would a pure refactoring of the production code break
this test?* If yes, the test produces false positives and is a liability regardless of its
coverage contribution.

**4. Classify each finding into one of four outcomes:**

| Outcome | When |
|---|---|
| Rewrite the assertion | the behavior is worth testing but the test grabs an implementation detail |
| Refactor the production code | the test is hard to write because the API leaks internals or the class does two things |
| Merge / parameterize | several tests assert one behavior with different data |
| Propose deletion | the test asserts trivial code, duplicates another test, or is tautological |

**5. Recommend deletions, don't perform them.** A worthless test is a liability and
removing it is often the correct verdict (`references/four-pillars.md`) — but a deleted
test also destroys the only record of an intended behavior. State the recommendation and
the reason; the user executes it.

**6. Never weaken a failing test to make it pass.** A red test means the production code is
wrong until proven otherwise. Only change the test if it is demonstrably wrong — wrong
expected value, wrong setup, wrong understanding of the requirement — and say which.

---

## Reporting format

```
**<Rule or anti-pattern>** in `test/path_test.dart:42`
- Problem: <what the test does>
- Consequence: <which pillar it destroys, concretely>
- Fix: <one sentence, or the diff>
```

Lead with tests that produce false positives (resistance to refactoring), then missing
coverage of business-logic branches, then maintainability. If a suite is healthy, say so in
one line — do not manufacture findings.
