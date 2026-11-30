# Principles of Refactoring (Chapter 2)

Source: Fowler, *Refactoring* (2nd ed.), Chapter 2. Operational distillation for an agent deciding *whether*, *when*, and *how far* to refactor.

## Definitions (use the precise meaning, not the loose industry one)

- **Refactoring (noun):** a change to a program's internal structure that makes it easier to understand and cheaper to modify **without changing its observable behavior**.
- **Refactoring (verb):** to restructure software by applying a series of behavior-preserving refactorings.
- "Observable behavior" is deliberately loose: overall functionality must stay the same, but internals like call stack shape, or a published function's signature, can change. Fowler allows fixing a latent (unnoticed) bug along the way; here, any bug found while refactoring is flagged and asked about, and fixed as its own change, never inside the refactor (same rule as `clean-code-guard` and `/polish`).
- **Restructuring** is the general term for any code cleanup; refactoring is a disciplined *subset* of it — always in small, behavior-preserving, testable steps.
- Refactoring vs. performance optimization: both are behavior-preserving code manipulation, but refactoring optimizes for **understandability/modifiability**; perf optimization optimizes for **speed**, even at the cost of clarity, if truly required.

## The Two Hats (Kent Beck)

Wear exactly one hat at a time:

| Hat | You may | You may not |
|---|---|---|
| **Adding functionality** | Add new capabilities, add tests | Change existing code's structure |
| **Refactoring** | Restructure code | Add functionality or add tests (except a missed case) |

Agent rule: don't blend a feature-add and a refactor into one diff. Swap hats explicitly — refactor to make room, then add the feature, in separable steps/commits.

## Why refactor — the four paybacks

1. **Improves design** — chiefly by eliminating duplication ("say things once and only once").
2. **Makes code easier to understand** — for the next reader, who is often future-you.
3. **Helps find bugs** — clarifying structure clarifies assumptions, which surfaces bugs even to people who "can't normally spot them by reading."
4. **Helps you program faster** — the Design Stamina Hypothesis: good internal design lets cumulative functionality keep growing quickly over time; poor design flattens out (new features cost more and more to add).

![Poor design: functionality growth flattens over time](images/principles-design-stamina-poor.png)

**Image read notes:** a single rising-then-flattening curve labeled "poor design" on axes of cumulative functionality (y) vs. time (x) — velocity decays as the codebase rots.

![Good vs. poor design: functionality growth over time](images/principles-design-stamina-comparison.png)

**Image read notes:** two curves on the same axes — "poor design" rises fast then plateaus (as above); "good design" starts a bit slower but keeps climbing steeply, overtaking poor design and pulling away. This is the Design Stamina Hypothesis in one picture: investing in internal quality doesn't cost speed later, it buys sustained speed.

## When to refactor

All of these are **opportunistic** — refactoring is not a scheduled activity separate from programming, it's woven into it.

- **Rule of Three:** 1st time, just do it. 2nd time (duplication), wince but duplicate anyway. 3rd time, refactor.
- **Preparatory refactoring:** just before adding a feature, reshape the code so the feature becomes an easy addition (e.g., Parameterize Function (310) instead of copy-pasting a near-match function).
- **Comprehension refactoring:** while trying to understand code, rename/reshape it as you go so the understanding you build stays encoded in the code, not just in your head ("wiping the dirt off a window so you can see beyond").
- **Litter-pickup refactoring:** you see code done badly (not just hard to understand); improve it now if cheap, or note it and fix before you finish your current task if not. Camping rule: leave the code base healthier than you found it.
- **Long-term refactoring:** for multi-week efforts (swap a library, extract a shared component), don't block on a dedicated refactor sprint — nudge the code a little in the right direction every time you pass through it. For library swaps, introduce an abstraction interface first (Branch By Abstraction), migrate callers to it, then swap the implementation behind it.
- **During code review:** actually perform the suggested refactorings live rather than just describing them — you validate the idea and get a concrete result instead of an imagined one.
- **Planned refactoring** (a dedicated block of time) is legitimate but should be **rare** — most refactoring effort should be the unremarkable, opportunistic kind.

## When *not* to refactor

- Code you don't need to modify or understand right now — ugly-but-untouched code can be treated as an opaque API.
- When rewriting from scratch is genuinely easier than refactoring toward the same result (judgment call; often you only learn this by attempting the refactor).

## Problems refactoring runs into (and the mitigations)

| Problem | Mitigation |
|---|---|
| Perceived as "slowing down features" | Reframe: refactoring's *purpose* is to make you faster; justify it economically (faster feature delivery, fewer bugs), not on "clean code" moral grounds |
| Strong code ownership (can't edit callers) | Keep old declaration as a pass-through/deprecated shim when renaming published interfaces; prefer team-level ownership over individual gatekeeping |
| Long-lived feature branches | Prefer Continuous Integration / short-lived branches (ideally daily integration) — refactoring causes many small cross-cutting edits that are exactly what long branches make painful to merge |
| Lack of tests | Refactoring safety depends on **self-testing code**; without it, only rely on refactorings your tooling can *automatically* prove safe |
| Databases | Use evolutionary/parallel-change (expand-contract): add new schema alongside old, dual-write, migrate readers, then remove the old field — spread over multiple releases so each step is reversible |

## YAGNI and architecture

- Old model: architecture is finished before coding; afterward it can only decay.
- Refactoring-enabled model: build only for currently understood needs, but build that **well**; use refactoring to adapt the architecture as understanding grows.
- Flexibility mechanisms (extra parameters, hooks "just in case") are not free — most of the time speculative flexibility is guessed wrong and slows you down more than it helps.
- Rule of thumb: don't add a parameter/hook until you have an actual second caller/need for it (Parameterize Function (310) is cheap to apply later). Only pre-build flexibility if you can show that retrofitting it later via refactoring would be *substantially* harder than building it now.
- YAGNI depends on refactoring as its safety net; refactoring depends on self-testing code + CI to be practical at scale. These three practices reinforce each other.

## Refactoring and performance

- Refactoring can slow code down in the short term (extra function calls, extra passes). This is normal and usually **negligible**.
- Three general strategies for fast software, pick per system:
  1. **Time budgeting** — hard real-time systems only (e.g., pacemakers); give each component a resource budget.
  2. **Constant vigilance** — every programmer optimizes continuously. Usually counterproductive: hurts clarity, and most manual micro-optimizations target code that isn't actually the hot path.
  3. **Well-factored-then-profile** (recommended default) — write clear, tunable code first; ignore performance while refactoring; afterward, profile, find the actual hot spots (usually a tiny fraction of the code = ~90/10 rule), tune only those, in small measured steps (change → compile → test → re-profile; revert if no improvement).
- Well-factored code helps performance tuning in two ways: it frees up time (features are cheaper to build, leaving time for tuning) and it gives finer-grained profiling targets (small functions = precise hot-spot localization).
- Agent rule: **do not preemptively hand-optimize during a refactor.** Finish the refactor, then measure before touching anything for speed.

## Automated refactorings

- Prefer your IDE/tool's built-in automated refactoring (operates on the syntax tree) over manual text edits when available — it's safer and often doesn't require a full test run to trust.
- Crude text-manipulation "refactorings" (search/replace) are not safe by themselves; treat them as a first draft and always verify with tests.
- Static typing makes many automated refactorings (e.g., rename) fully safe/automatic; dynamically typed languages often require manual call-site review even with tooling help.
- Even with strong tooling, still run the test suite periodically — some edge cases (reflection, dynamic dispatch) can defeat automated safety.
- When both automated refactorings and tests are available, use both — they cover different failure modes.
