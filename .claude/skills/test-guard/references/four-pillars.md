# Four Pillars — the scoring model for "is this test worth keeping?"

Score every test on four axes, each 0..1, before writing it and again before keeping it.
The score decides: **write / rewrite / delete**.

## Contents

- 1. Protection against regressions — "would this catch a real bug?"
- 2. Resistance to refactoring — "will this fail when nothing broke?"
- 3. Fast feedback — "how often can this run?"
- 4. Maintainability — "how expensive to live with?"
- The multiplicative model
- False positives vs false negatives
- Root cause of false positives — testing *how*, not *what*
- Three extreme cases
- The Test Pyramid
- Black-box vs white-box
- Applying this to an existing test

## 1. Protection against regressions — "would this catch a real bug?"

How likely the test fails when someone breaks behavior. Driven by **how much code runs**,
**how complex it is**, **how much the domain cares**.

| Raises it | Lowers it |
|---|---|
| A real call chain runs inside the SUT | Every collaborator replaced by a double |
| Branching rules, invariants, money/permissions/state machines | Getters, DTOs, pass-through delegation |
| Real libraries, drivers, serializers in scope | Framework mocked so only your glue line runs |
| Assertions on the produced outcome | Assertions proving only "it didn't throw" |

**Code signals** → SUT built with a mock for every constructor argument; one act line plus
one `verify(mock).called()`; assertion compares a literal to itself; test named after a
field rather than a rule.

**Rule:** no branch, no rule, no arithmetic in the executed code → no regression to find →
don't write it.

## 2. Resistance to refactoring — "will this fail when nothing broke?"

Survival of implementation changes that preserve observable behavior; measured in false
positives. **The pillar agents violate most**, because mock-everything tests are the
easiest to generate.

| Raises it | Lowers it |
|---|---|
| Asserting the returned value or final observed state | Asserting an internal collaborator was called, and how |
| Driving the SUT through its public entry point | Reaching into private methods or exposed internals |
| Named after a domain rule | Named after a method or algorithm step |
| Readable from the requirement alone | Must be rewritten whenever the SUT is restructured |

**Code signals** → `verify` / `expect(...).toHaveBeenCalledWith` on anything that is not an
out-of-process dependency; assertions on the order of internal steps, on generated SQL, on
JSON key order, on injected component lists; accessors that exist only for tests; snapshots
of internal structures.

**Rule:** a test you can't trace to a requirement a non-programmer would recognize is
brittle → restructure around the outcome, or delete.

## 3. Fast feedback — "how often can this run?"

Slow suites get run rarely → bugs live longer → fixes cost more. Raises: in-process, no
I/O, no sleeps, no container/DB boot, no UI driver. **Code signals** of the opposite →
fixed `sleep`/`waitFor` delays, per-test migrations, live HTTP hosts, a `setUp` that boots
the app for every case.

## 4. Maintainability — "how expensive to live with?"

- **Hard to read** — long arrange blocks, many mocks, unexplained literals, `if`/loops in
  the body, bodies over ~20 lines, shared mutable fixture state.
- **Hard to run** — out-of-process dependencies someone must keep alive: DB, queue,
  third-party sandbox, environment-specific config.

Never compress a test artificially to shorten it. Test code is production code; the normal
readability and typing rules apply unchanged.

## The multiplicative model

```
value = protection × resistance × speed × maintainability      # each in [0..1]
```

A zero anywhere zeroes the product. The first three are mutually exclusive at the maximum —
maxing any two costs the third — so an ideal test doesn't exist; aim for balanced non-zero.

- **Before writing:** if you can predict a 0 on any pillar, don't write it. Mocking the
  whole world → protection 0. Asserting internal collaborator calls → resistance 0.
- **When reviewing:** find the *lowest* pillar, not the average. "Fast and readable" does
  not offset "fails on every rename".
- **Deletion is a valid outcome.** Test code is a liability; a few high-value tests beat
  many mediocre ones. But deleting a *worthless* test ≠ deleting a *failing* test — never
  remove or disable a test reporting a genuine defect.
- **Trade off deliberately:** max resistance and maintainability always, then slide between
  protection and speed by how critical the code is.

## False positives vs false negatives

| | Test passes | Test fails |
|---|---|---|
| **Code correct** | true negative ✔ | **false positive** — noise |
| **Code broken** | **false negative** — missed bug | true positive ✔ |

**False positive** = fails though behavior is intact; a refactoring broke the test, not the
product → guarded by *resistance*. **False negative** = passes though behavior is broken →
guarded by *protection*. Accuracy = signal ÷ noise; a noisy test has zero accuracy even if
it could find every bug.

**The asymmetry is temporal.** Early on, false negatives dominate: code is fresh,
refactoring is rare, a missed bug is the real risk. As the codebase grows refactoring
becomes mandatory and false positives turn equally damaging — people stop reading failures,
then disable them, then a real failure ships. Most teams optimize only for protection
because most projects never reach that stage.

## Root cause of false positives — testing *how*, not *what*

```
# BRITTLE — asserts on the steps
formatter = Formatter()
sections  = formatter.sections            # internal structure exposed for the test
assert len(sections) == 3
assert sections[0] is HeaderSection       # any equivalent restructuring fails this
verify(sectionBuilder).build("header")    # collaborator call, not an outcome

# RESISTANT — asserts on the produced result
formatter = Formatter()
html: str = formatter.render(Message(header="h", body="b", footer="f"))
assert html == "<h1>h</h1><b>b</b><i>f</i>"   # the only thing a consumer sees
```

Same bug in other disguises: asserting the exact SQL a repository emits (many equivalent
queries return identical rows), asserting a private helper ran, asserting source text or
field order.

Pattern to match: **the assertion names something outside the SUT's public contract** →
rewrite it against the return value or observable state. Asserting a call to a
*collaborator* (shared or out-of-process dependency) can be legitimate — that call is
observable behavior; asserting a call to a private in-process dependency never is. See
`references/mocks.md`.

## Three extreme cases

| Case | Maxes | Zeroes | Rule |
|---|---|---|---|
| **End-to-end** | protection, resistance | speed, maintainability | Only for the few flows where a bug is unacceptable *and* cheaper tests can't give equal confidence. Never the bulk. |
| **Trivial** | speed, resistance | protection | Don't write. A one-line accessor or pass-through finds nothing; pushed further it becomes a tautology asserting a value against itself. |
| **Brittle** | speed, protection | resistance | Never keep. Re-assert on the outcome; if no outcome is observable, the design is the problem, not the test. |

## The Test Pyramid

A *consequence* of the model, not a rule. Width = test count; height = closeness to real
user behavior. Layers trade speed (bottom) against protection (top); **no layer trades away
resistance** — unit tests just work harder for it, sitting closest to the code.

| Application | Shape | Why |
|---|---|---|
| Rich domain logic | Classic pyramid | Unit tests are cheap and catch real rule bugs |
| Thin CRUD, few rules | Rectangle: unit ≈ integration, ~no e2e | Unit tests degenerate into trivial ones; integration still proves DB wiring |
| Headless API over one DB | Wider top | No UI → e2e runs fast and cheap, differing from integration only in entry point |

## Black-box vs white-box

Black-box derives tests from requirements: good resistance, weaker at finding untested
corners. White-box derives them from source: thorough, but brittle and untraceable to a
business need.

**Use black-box to decide *what* to test; use white-box only to decide *whether coverage is
adequate*.** Read a coverage report to spot unexercised branches, then write those tests
from the requirement side as if you hadn't read the code. Never let a coverage tool dictate
an assertion. Only exception: self-contained utility code with real algorithmic complexity.
Coverage-as-a-target is its own failure mode — see `references/core-model.md`.

## Applying this to an existing test

| Question | If "no" → |
|---|---|
| Can you state the requirement it verifies in one sentence, naming no class or method? | Rewrite around the outcome, or delete. |
| Does it assert only on return values, observable state, or calls to out-of-process collaborators? | Move the assertion to the result; drop `verify` on internals. |
| Would it still pass after renaming / extracting / reordering internals? | Brittle: resistance 0 — fix before anything else. |
| Could it plausibly fail if a real bug were introduced in the code it runs? | Trivial — delete. |
| Does it run with no network, DB, sleeps, or manual environment setup? | Push it down a layer, or justify it as one of the few integration/e2e tests. |
| Is the body readable in one pass — no branching, no shared mutable fixture? | Extract builders/factories; keep arrange minimal. |
| Is every pillar strictly above zero? | Value is zero — don't add it; if it exists and isn't reporting a real defect, remove it. |

Deep dive: D:\Code\pdf_work\output\unit_testing\book\07_ch04_the_four_pillars_of_a_good_unit_test\chapter.md
