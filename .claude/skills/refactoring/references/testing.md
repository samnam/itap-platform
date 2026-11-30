# Building Tests (Chapter 4)

Source: Fowler, *Refactoring* (2nd ed.), Chapter 4. Operational rules for how an agent should use tests as the safety net for refactoring.

## Why self-testing code is the precondition for refactoring

- Refactoring without tests is not refactoring — it's just risky restructuring. Tests are the mechanism that catches the mistakes a small, mechanical step can still introduce.
- **Self-testing code:** a suite that checks its own results and reports simply pass/fail (green/red) — no human reading console output to judge correctness.
- Running self-testing suites *frequently* turns them into a fast bug detector: if a test that passed a minute ago now fails, the bug is almost certainly in the few lines just changed — that's the entire value proposition (bugs found in minutes, not hours).
- Corollary for an agent: after every mechanical refactoring step, run the relevant tests immediately. Don't batch several refactoring steps before testing.

## Operational rules while refactoring

1. **Never refactor on a red bar.** If a test is failing, fix or revert before starting/continuing a refactor.
2. **Run tests exercising the code you're touching at least every few minutes; run the full suite at least daily** (more often for CI-style workflows — run it on every commit if it's fast).
3. **When a refactoring step breaks a test and the cause isn't obvious, revert to the last good commit** and redo the step in smaller increments rather than debugging forward.
4. **Always make a new test fail once**, on purpose, before trusting it. Temporarily inject a fault (e.g., multiply a return value by 2) and confirm the test goes red with the expected value shown — this proves the test actually exercises the code path, not a false-positive green.
5. **It is better to write and run incomplete tests than not to run complete tests.** Don't let "full coverage" perfectionism stop you from writing a handful of high-value tests.
6. Test **risk**, not every public method. Skip trivial accessors (plain getters/setters that just read/write a field) — bugs rarely hide there; concentrate effort where logic is complex or you're least confident.
7. Refactoring should not fix behavior a user could observe changing — but you *may* discard/ignore tests that exercise clearly out-of-scope, unanticipated error paths (see "Boundary probing" below) rather than trying to preserve every possible outcome.

## Fixture rules

- Use a `beforeEach`-style fresh fixture per test (or the equivalent setup hook in your framework), not a single shared object reused across tests. A shared **mutable** fixture is a classic source of nondeterministic, order-dependent test failures — one test's mutation leaks into the next test's assumptions.
- A shared fixture is only acceptable if it's provably immutable, or if speed genuinely requires it (and then you must audit that no test ever mutates it).
- Keep all tests within one `describe`/group operating on the *same* standard fixture shape, so a reader becomes familiar with one baseline and can reason about every test against it.
- Prefer one clear assertion focus per test case. Multiple assertions in one test are acceptable only when they're tightly related (e.g., two outputs of the same state change) — a first failing assertion hides information about any assertions after it.
- Remove test-setup duplication by factoring shared setup into the framework's hook (`beforeEach`), not into a shared constant computed once at file/module scope.

## The write-test-for-existing-code pattern

When adding tests to already-written (untested) code before refactoring it:

1. Write the test with a placeholder/guessed expected value.
2. Run it, read the actual value the code produces, and — having reasoned about whether that value is actually correct — substitute it in as the expected value.
3. Make it fail once on purpose (rule 4 above), then revert the fault; the test is now trustworthy.

## Boundary probing — what to test deliberately

Beyond the happy path, actively try to break the code:

- **Empty collections** (e.g., a list of producers with zero elements).
- **Zero** for numeric inputs.
- **Negative** numbers where only positive was expected/assumed.
- **Empty string** for a field that's normally numeric-but-typed-as-string (common when UI fields feed setters as strings).
- **Wrong type entirely** (e.g., a string where an array was expected) — this may surface as a framework-level *error* (an exception during setup) rather than a clean assertion *failure*. Both matter, but they're different failure modes and frameworks often report them differently.

For every boundary case found, ask: does the current behavior make domain sense, or did probing just reveal an unhandled/undecided case? If the case is genuinely out of the contract's scope (e.g., malformed input from a source you don't control) — decide explicitly:
- If the input is trusted/internal: it may be fine to leave unhandled and drop the test before refactoring (behavior for that case isn't "observable" in the sense refactoring must preserve).
- If the input can come from outside (user input, external API/JSON): add validation and a test for it — and consider **Introduce Assertion** to fail fast rather than let bad data propagate silently into hard-to-debug failures downstream.

![Sample fixture: production-plan UI mirrored by the test fixture](images/testing-fixture-ui.png)

**Image read notes:** a form-style UI mockup showing a province with `demand`/`price` inputs and three producers (Byzantium, Attalia, Sinope), each with editable `cost`/`production` fields and a computed `full revenue`, plus overall `shortfall` and `profit` totals at the bottom. This is the exact shape of `sampleProvinceData()` used as the chapter's standard test fixture — the lesson is to build one small, realistic, representative fixture and reuse it across a family of tests rather than inventing new data per test.

## Responding to bugs

- When you get a bug report, **first write a unit test that reproduces/exposes the bug** — confirm it fails — then fix the code until it passes. This guarantees the bug can't silently regress, and forces you to reason about why the test suite didn't already catch it (a clue to other coverage gaps).

## How much testing is "enough"

- There's no objective threshold; test coverage tooling tells you what's *untested*, not whether your tests are *good*.
- Subjective but practical bar: **if someone introduces a defect, are you confident some test will fail?** If yes, you have enough for now.
- Both directions are real risks, but under-testing is far more common and far more costly than over-testing. A sign of genuine over-testing: you spend more time maintaining tests than the production code they cover, and feel tests are actively slowing you down — rare, but possible.
- Testing is iterative, just like the code: expect to keep refining the test suite (adding tests, clarifying existing ones) as you learn more about the system, not just at the start.

## Quick checklist before starting any refactor

- [ ] You know how to run the relevant subset of tests quickly (seconds, not minutes) so you'll actually run them after every step.
