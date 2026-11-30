---
name: test-guard
description: "Write, review and refactor tests so they are worth their upkeep, and flag production code that makes good tests impossible. Not for production code review (clean-code-guard), documentation (docs-guard) or getting untested legacy code under test (legacy-code)."
disable-model-invocation: true
---

# Test Guard

A test suite is not an asset by default. Every test costs maintenance forever, and a bad
test costs more than it returns — it fails when nothing is broken, it has to be rewritten
every time the code is refactored, and it teaches the team to distrust red builds. The job
is not to produce tests; it is to produce a suite whose value exceeds its upkeep.

This matters more when an agent writes the tests. The cheapest test to generate is the
worst one: mock every collaborator, assert that each was called, achieve high coverage,
verify nothing. Such a suite passes review, raises the coverage number, and catches no
bugs while blocking every future refactoring. Assume that is the failure mode you are
walking into.

## Core doctrine

- **Test observable behavior, never implementation details.** This single rule generates
  most of the others. If a pure refactoring — one that changes no behavior — breaks your
  test, the test was wrong, not the refactoring.
- **The four pillars are multiplicative.** Protection against regressions, resistance to
  refactoring, fast feedback, maintainability. A test scoring zero on any one of them is
  worth zero, whatever it scores on the rest. `references/four-pillars.md`
- **Resistance to refactoring is non-negotiable.** The other three pillars are dials you
  trade against each other. This one is binary: a test that produces false positives is a
  liability, and no amount of coverage compensates.
- **Coverage is a negative indicator only.** Low coverage in domain logic proves a problem;
  high coverage proves nothing. Never target a coverage number, and never write a test
  whose purpose is to raise one. `references/core-model.md`
- **Untestable code is the finding.** When a test is hard to write, the default diagnosis
  is that the production code mixes decisions with side effects, or leaks internals through
  its API. Fix the code; do not reach for a more powerful mocking library.
- **Mock across the application boundary, never inside it.** Interactions with parties
  outside your system are observable behavior. Interactions between your own classes are
  implementation details. `references/mocks.md` One exception: the `legacy-code` skill
  may fake the app's own classes as temporary scaffolding, until the code is under test.
- **Not all code deserves tests.** Trivial code deserves none. Overcomplicated code
  deserves refactoring before tests. Effort belongs in the domain model.
  `references/what-to-test.md`

## Adapt to the project first

1. Read CLAUDE.md / AGENTS.md and the test runner config. Project conventions win on
   conflict with this skill.
2. Read two or three existing test files. Match their framework, layout, naming, assertion
   style, and fixture approach. Never introduce new test tooling to satisfy this skill.
3. Identify which of the project's dependencies are out-of-process, and which of those are
   managed vs unmanaged. That decision shapes the whole suite.
   `references/integration-and-database.md`

## Modes

**Guard-pass** (default): tests have just been written or edited — yours or another
agent's. Run the self-check below before presenting them, with the references the table
under *References* names for these tests.

**Live**: invoked before writing tests. Classify the code first, then write. Procedure A
or B in `references/workflow.md`.

**Review**: the user asks you to review, audit, or fix a suite. Procedure C in
`references/workflow.md`. Report findings with `file:line`; do not rewrite unless asked.

## The decision spine

Four questions, in order. Each has its own reference file.

1. **Is this code worth testing?** → four quadrants: domain model, controllers, trivial,
   overcomplicated. `references/what-to-test.md`
2. **What is the observable behavior here?** → what a caller could notice; everything else
   is off-limits to assertions. `references/mocks.md`
3. **What should the test assert against?** → output first, state second, interactions only
   at the system edge. `references/styles-and-architecture.md`
4. **What may I substitute?** → mock unmanaged out-of-process dependencies; use managed
   ones for real; never substitute in-process collaborators.
   `references/core-model.md`, `references/integration-and-database.md`

If the answer to 1 is "overcomplicated" or the answer to 2 is "I can't tell", stop writing
tests and refactor. That is the intended outcome, not a detour.

## Self-check before presenting any test

1. Would a pure refactoring of the production code break this test? If yes, fix the test.
2. Does any assertion name a private member, an internal collaborator, or a call count on
   a query? If yes, it is over-specified.
3. Has this test ever failed? If it has only ever passed, break the production code
   deliberately and confirm it fails for the expected reason.
4. Could someone who knows the domain but not this code read the test name and body and
   say what behavior is guaranteed?
5. Is there an `if`, a loop, or a second act section in the test body?
6. Did you mock anything that lives inside the application boundary?
7. Does every branch of business logic have a test — and does any trivial code have one?
8. If you added anything to production code to make the test possible, is that thing
   justified by production needs alone?

Any wrong answer gets fixed before the user sees it.

## References

The doctrine and the self-check above are enough for most diffs. Read a reference only for
the row that matches what the changed tests do, and read that file whole.

| The changed tests | Read |
| --- | --- |
| Use a mock, stub, fake or spy, or assert that something was called | `references/mocks.md` |
| Touch a database, the file system, the network or another process | `references/integration-and-database.md` |
| Cover trivial code, or code that both decides and does I/O; or you can't tell what is worth a test | `references/what-to-test.md` |
| Have unclear names, shared fixtures, several acts, or are parameterized | `references/test-anatomy.md` |
| Assert on internal state or on interactions where an output was available | `references/styles-and-architecture.md` |
| Were written by an agent, or the suite is under review: the catalog of bad patterns, with search signals | `references/anti-patterns.md` |
| Are argued over on value: coverage targets, false positives, the pyramid | `references/four-pillars.md`, `references/core-model.md` |
| Live or review mode: the three procedures and the report format | `references/workflow.md` |
| What this skill leaves to other skills, and its source | `references/about.md` |

A guard pass skips `workflow.md`, `four-pillars.md` and `core-model.md` unless a finding is
contested.

## Hard rules that override convenience

- **Deleting a worthless test is a legitimate verdict — but not yours to execute.** A test
  that scores zero on a pillar is a liability and removing it is the right call; say so
  plainly with the reason, and let the user pull the trigger. Never delete, skip, or
  comment out a test on your own initiative.
- **Never weaken a failing test to make it pass.** A red test means the production code is
  wrong until proven otherwise. Change the test only when it is demonstrably wrong — wrong
  expected value, wrong setup, wrong requirement — and say which.
- **Never add production code that exists only for tests** — no test-only flags, no
  environment switches, no getters that nothing else uses. Substitute at a real seam.
- **Never compute an expected value using the same formula the SUT uses.** Hardcode it.
