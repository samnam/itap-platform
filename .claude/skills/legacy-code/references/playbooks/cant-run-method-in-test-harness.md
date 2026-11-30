# Can't run the method in a test harness

**You're here because:** the class constructs fine, but the specific method you need to change won't run under test — it's inaccessible, hard to call, dangerous to run for real, or gives you nothing to assert on afterward.

## Strategy
Diagnose which shape you're facing: the method is private/inaccessible, a parameter it needs is hard to build, calling it for real would do something irreversible or slow, or it runs but leaves no observable trace of what it did to its collaborators. Where possible, prefer testing through the public method that calls the one you need — it keeps the private method's contract scoped to its actual callers instead of tempting you to generalize it for hypothetical ones. Only reach past a public entry point when none exists.

## Decision path
1. Can you exercise the target through an existing public method? → do that; skip the rest.
2. Method is private with no usable public entry point → widen its access (protected/public), or move it, with the data it needs, to a new class where it can be public — if the class itself is the real problem, see `references/playbooks/class-too-big.md`.
3. Method barely touches instance state → `references/techniques/expose-static-method.md` and test it without instantiating the class.
4. Method is long, tangled, and hard to reach any other way → `references/techniques/break-out-method-object.md` to move it into its own class built around its own locals.
5. A parameter's type is closed by the language or a library (sealed/final, no public constructor) → `references/techniques/adapt-parameter.md`: subclass an open ancestor if one exists, or wrap the type behind your own interface.
6. The method does its work through void calls on collaborators with nothing returned to assert on → extract the code that talks to each collaborator into its own command or query method (`references/techniques/extract-and-override-call.md`, `references/techniques/extract-and-override-getter.md`), then override those in a test subclass to record what was called.

## Key techniques
- `references/techniques/expose-static-method.md` — for logic that doesn't need instance state at all.
- `references/techniques/break-out-method-object.md` — give a monster method its own home so it can become testable.
- `references/techniques/adapt-parameter.md` — for parameters typed as sealed/final library classes you can't extend or fake directly.
- `references/techniques/extract-and-override-call.md` / `references/techniques/extract-and-override-getter.md` — isolate a side-effecting or hard-to-sense call so a test subclass can intercept it.

## Pitfalls
- Reflection or access-subverting tricks to reach private members work, but they hide how bad the design really is — fine as a stopgap, not a place to leave tests permanently.
- Command/query separation — a method either mutates and returns nothing, or returns a value and mutates nothing, never both — is what makes the extract-and-override moves possible; a method doing both resists this approach until it's split.
- Coarse first-pass extractions (weak names, awkward internals exposed) are fine to get a test in place; clean them up once the safety net exists, not before.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\10_chapter_10_i_can_t_run_this_method_in_a_test_harness\chapter.md
