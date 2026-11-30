# This Class Is Too Big and I Don't Want It to Get Any Bigger

**You're here because:** one class has picked up so many methods and fields that you can't predict what a change will affect, testing it means dragging in everything, and every iteration several people need to touch it for unrelated reasons.

## Strategy
Aim every big class toward the Single Responsibility Principle: one purpose, one reason to change. You rarely get to redesign it in one sitting, so the practical path is two-phase — stop the bleeding with `references/techniques/sprout-method.md` and `references/techniques/sprout-class.md` so new work doesn't add to the pile, then use a set of heuristics to find the responsibilities already hiding inside the class and peel them off one at a time, as you touch that code anyway. Extraction at the implementation level (delegate internally) is achievable in almost any legacy class; extraction at the interface level (give each kind of caller its own narrow view) costs more because callers must change too — do it when it earns its keep, not by default.

## Decision path
1. If you need to add behavior right now and don't have time to restructure → put it in a new method or new class instead of the existing one, so the class stops growing even if it doesn't shrink yet.
2. If you're hunting for hidden responsibilities, work through these in order, stopping as soon as one produces a real candidate:
   - group methods by name similarity and by access level — a knot of private/protected methods is often a whole second class trying to get out (if you feel the urge to unit-test a private method directly, that's the tell).
   - scan for hard-coded decisions (a specific API, a specific storage format) and extract them into their own named methods first — this surfaces responsibilities that a method name alone hides.
   - sketch which fields each method touches; fields and methods that cluster together and rarely touch the rest of the class are a extraction candidate, and the few calls crossing between clusters mark your future interface.
   - try to state the class's job in one sentence; whatever doesn't fit that sentence is a second responsibility.
   - if none of that lands, fall back to a scratch refactor per `references/playbooks/dont-understand-the-code.md` purely to see the shape of the class, then discard it.
   - notice what your current task is actually asking the class to do differently — that's often the clearest signal of a responsibility worth splitting out right now.
3. If the class already delegates internally to a few focused collaborators but its public interface still reads like it does everything → the implementation is fine; the remaining problem is interface-level. Give each group of callers its own narrow interface onto the class instead of decomposing further inside.
4. If you can get the methods you're moving under a test harness → extract mechanically: move the fields, move the methods, redirect calls, guided by the tests. See `references/playbooks/cant-instantiate-in-test-harness.md` and `references/playbooks/cant-run-method-in-test-harness.md` first if the class resists being instantiated or exercised in isolation.
5. If you can't get tests around it yet → extract by hand, conservatively: mark the fields and methods that belong in the new class, extract method bodies under a temporary distinguishing prefix (never touch the original method if it overrides or shadows a base-class member — move only the extracted copy), check that no other code references the fields you're about to move, then move everything at once and rename away the prefix. Lean on the compiler to catch what you missed.
6. Decide the pace deliberately: extract responsibilities as you touch the class for other reasons, not in one refactor-everything binge — a binge destabilizes the system for everyone else on the team unless you have real slack and accept the risk.

## Key techniques
- `references/techniques/sprout-class.md`, `references/techniques/sprout-method.md` — stop new work from adding to an already-too-big class.
- `references/playbooks/dont-understand-the-code.md` — scratch refactoring and disposable sketches, useful when the heuristics alone don't reveal a cluster.
- `references/playbooks/many-changes-in-one-area.md` — pinch points are the same idea as the thin connections between clusters in a feature sketch.
- `references/playbooks/cant-instantiate-in-test-harness.md`, `references/playbooks/cant-run-method-in-test-harness.md` — get tests around the methods you're about to move before you move them.

## Pitfalls
- Reading "single responsibility" as "single method" — a responsibility is a cohesive purpose, not a method count.
- Moving a method that overrides or shadows a base-class member without extracting its body first — the silent rebind to the base implementation is one of the hardest bugs to spot afterward.
- Declaring victory after fixing implementation-level SRP while the public interface still forces every caller to see the whole class.
- Running a large, ambitious decomposition all at once instead of extracting as-needed — usually costs more stability than it's worth.

## Modern notes
- TypeScript/Java/C#: use the Interface Segregation Principle directly — define one narrow interface per caller group and have the big class implement all of them, rather than exposing one fat public surface.
- Static analysis (SonarQube, ESLint complexity/max-lines rules, similar linters in other stacks) flags god-class growth automatically — wire it in as an early-warning trigger for heuristic #1.
- Python: `Protocol` types serve the same interface-segregation role without forcing inheritance.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\20_chapter_20_this_class_is_too_big_and_i_don_t_want_it_to_get_\chapter.md
