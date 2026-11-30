# The First Example (Chapter 1): The Process Arc

Source: Fowler, *Refactoring* (2nd ed.), Chapter 1. This is the worked example that establishes the rhythm of refactoring. Read this for **process**, not for the exact play-billing domain.

## The setup

A `statement()` function prints a text bill for a theater company (JSON in, formatted string out). It's short but has a `switch` on play type buried inside a loop, several accumulator variables, and no separation between calculation and presentation. Two upcoming changes expose the design problem:

1. Need an **HTML** version of the same statement → copy-pasting the function duplicates all calculation logic.
2. Need to support **new play types** with their own pricing/credit rules → the `switch` will grow and duplicate across call sites.

> When you have to add a feature to a program but the code is not structured in a convenient way, first refactor the program to make it easy to add the feature, then add the feature.

## Precondition: tests first

Before touching anything: build a small suite of **self-checking** tests (generate statements for a few invoices, compare against hand-verified reference strings). Never start refactoring without this safety net — see `testing.md`.

## Stage 1 — Decompose into nested functions

Goal: turn tacit understanding ("this chunk computes the charge for one performance") into named code, in small, test-after-every-step increments.

Sequence of moves (each followed by compile-test-commit):

1. **Extract Function** the `switch` block into `amountFor(perf, play)`.
2. Rename extracted locals to convention (`result` for the return value, `aPerformance`/indefinite-article naming for parameters like Kent Beck's style).
3. **Remove a redundant parameter** (`play`) by turning it into a query:
   - Extract the lookup into its own function (`playFor`).
   - **Inline Variable** the old `play` temp so all call sites call `playFor(perf)` directly.
   - **Change Function Declaration** to drop the now-unused parameter from `amountFor`.
   - (Recomputing `playFor` a few extra times per loop is not a real performance risk — see the performance callout below.)
4. Repeat the same "extract → remove temp → inline" pattern for `volumeCredits` (per-performance) → `volumeCreditsFor(perf)`.
5. Replace a **temp holding a function** (`format`) with a plain declared function; rename it to something intention-revealing (`usd`), and fold the duplicated "divide by 100" into it.
6. Remove the **accumulator temps** (`totalAmount`, `volumeCredits` totals) with a 4-step micro-sequence, compile-test-commit after each:
   1. **Split Loop** to isolate the accumulation into its own loop.
   2. **Slide Statements** to move the variable's declaration next to that loop.
   3. **Extract Function** the whole accumulation loop into a query function.
   4. **Inline Variable** to delete the now-redundant temp, calling the query directly.

**Result:** the top-level function shrinks to ~7 lines that just lay out the report; all calculation logic lives in small, well-named supporting functions.

**Lesson:** breaking down a long function is mostly about **removing local variables first** — fewer locally-scoped names make every subsequent extraction easier. Do temp-removal before extraction when possible.

## Stage 2 — Split Phase (separate calculation from formatting)

Goal: let text and HTML rendering share one calculation path, with zero duplication.

1. **Extract Function**: pull the entire rendering body (plus its nested helper functions) into `renderPlainText(...)`.
2. Introduce an empty intermediate data object (`statementData`) passed into the renderer.
3. Incrementally move each piece of data the renderer needs — `customer`, `performances`, then per-performance `play`, `amount`, `volumeCredits`, then the `totalAmount`/`totalVolumeCredits` — from being computed *inside* the renderer to being computed in a new `createStatementData()` phase and attached to the data object. Each move is a small **Move Function** + compile-test-commit.
4. Use **Replace Loop with Pipeline** for the total calculations once they're simple reduces.
5. Extract all first-phase code into `createStatementData(invoice, plays)` and move it to its own file/module.
6. Now writing `htmlStatement()` / `renderHtml()` is trivial: both renderers consume the same `statementData`, so there is no duplicated business logic.

**Lesson:** the intermediate data structure is the seam that decouples "what to calculate" from "how to display it." Once that seam exists, formatting changes and calculation changes can't collide.

**Note on code volume:** this stage *increases* total line count (44 → 70 lines). That's fine — the added structure buys separation of concerns. More code is only bad when it isn't paying for clarity.

> Brevity is the soul of wit, but clarity is the soul of evolvable software.

## Stage 3 — Replace Conditional with Polymorphism

Goal: make adding a new play type a matter of adding a class, not editing a growing `switch`.

1. Introduce a `PerformanceCalculator` class; construct one per performance inside `enrichPerformance`.
2. **Move Function** the `amount` and `volumeCredits` calculations into the calculator one at a time: copy the logic in, adapt it to `this.performance`/`this.play`, turn the original free function into a delegating wrapper, compile-test-commit, then **Inline Function** the wrapper away.
3. **Replace Constructor with Factory Function**: JS constructors can't return a subclass instance, so introduce `createPerformanceCalculator(...)` as the single place that decides which class to instantiate.
4. **Replace Type Code with Subclasses**: create `TragedyCalculator` / `ComedyCalculator` extending `PerformanceCalculator`; the factory function's `switch` picks the subclass.
5. **Replace Conditional with Polymorphism**: push each `case` branch of the `amount` getter down into the matching subclass. The superclass keeps a `throw new Error('subclass responsibility')` tombstone once all cases are moved (kinder to future readers than silently deleting it).
6. For `volumeCredits`, keep the common-case formula on the superclass as the default and override only in the subclass that differs (`ComedyCalculator` calls `super.volumeCredits` and adds its extra bit). Push down only the *variation*, not everything.

**Lesson:** polymorphism pays off in proportion to how many functions share the same type-based conditional. Here two functions (`amountFor`, `volumeCreditsFor`) collapsed into one dispatch point (`createPerformanceCalculator`) — the more call sites depend on the same type switch, the more valuable this refactoring becomes.

## Diagram insights

Chapter 1's two embedded images are both decorative "tip" bulb icons (marking the "leave the code base healthier" and "true test of good code" callouts) — they carry no diagram content, so nothing was copied into `images/` for this file. The structural narrative above (three stages, each with before/after code shape) fully captures the chapter's teaching.

## Operating rhythm

- Commit locally often; squash into meaningful commits before pushing to a shared repo.

## Key callouts from the chapter

> The true test of good code is how easy it is to change it.

> A common sequence is: Read the code, gain some insight, and use refactoring to move that insight from your head back into the code.

> The key to effective refactoring is recognizing that you go faster when you take tiny steps, the code is never broken, and you can compose those small steps into substantial changes.
