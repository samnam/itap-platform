# I'm Changing the Same Code All Over the Place

**You're here because:** one behavior change means editing near-identical code in half a dozen places.

## Strategy
Don't wait for a grand redesign — pull duplication out in the smallest steps you can find, running tests after each one. Start with the tiniest repeated fragment inside a single method, not the biggest structural overlap between classes; removing the small stuff first makes the larger shape of the duplication legible, and there's rarely one "correct" grouping to aim for anyway — several groupings of the same repeated calls are usually equally valid structurally, so let the name you'd naturally give a chunk decide which one you pick.

As you extract, name each piece for what it actually does — when two classes end up with identically named, identically implemented members, that's the signal an abstraction (often a shared base class or delegate) is ready to be pulled out, not invented. The payoff isn't cosmetic: once the duplicate logic lives in one place, a new variant can add itself by overriding a couple of hooks, and most future changes land in exactly one spot — the Open/Closed principle showing up as a side effect, not a goal you designed for.

## Decision path
1. If you don't have characterization tests running around this code yet → get them in place first, see `references/playbooks/dont-know-what-tests-to-write.md`; every step below assumes you can rerun them after each edit.
2. If duplication is inside one method (repeated statement pairs/triples) → extract the smallest named fragment first, see `references/techniques/extract-method.md`.
3. Once each involved class has its own small extracted helper with the *same* name and body → pull it up into a shared superclass or shared helper, see `references/techniques/pull-up-feature.md`.
4. If the classes differ only in a couple of constant values (a code, a label, a byte) → introduce an abstract getter/override in the base class rather than duplicating the whole method around it, see `references/techniques/extract-and-override-getter.md`.
5. Once the shared method skeleton is pulled up and only per-class field lists differ → generalize to a collection (e.g., a list of fields populated per subclass) so the shared method needs no further per-class branching.
6. Once subclasses shrink to almost nothing → resist collapsing them into static methods just because they're thin; keep them if client code already depends on the distinct types, and revisit only when adding a new type is harder than it should be.
7. If you're asked to add a genuinely new variant after dedup → subclass the shared abstraction directly instead of copy-pasting from the nearest sibling; needing to copy-paste again means the abstraction didn't fully capture the shared shape, and it's worth another extraction pass.

## Key techniques
- `references/playbooks/am-i-breaking-anything.md` — the signature-preserving, one-intention-at-a-time discipline behind every extraction above.

## Pitfalls
- Don't plan the whole target hierarchy up front — over-thinking the end state stalls you; small mechanical extractions get you there without a grand design.
- Two ways of grouping the same repeated calls are usually equally valid structurally — pick the grouping that gives you a name you'd actually use, not the "correct" one.
- Chase even tiny leftover duplication (a repeated one-line size or format calculation) zealously — it's cheap to remove and it's often where the next abstraction hides.
- Once behavior is unified, unify the naming too (consistent suffixes, no ad hoc abbreviations) — inconsistent names make readers doubt the duplication is really gone.
- Duplication removal isn't a one-time cleanup — if teammates keep copy-pasting instead of extending the shared abstraction, it creeps back in behind you.
- Pulling a field or method up "temporarily" as `protected` just to get things recompiling is fine mid-refactor, but don't forget the last step: tighten visibility back down once nothing outside the hierarchy needs it.
- Don't rename the classes involved until the structural dedup is done — a rename mid-refactor doubles the diff you have to reason about for no functional gain, and it's easy to do once the shapes are settled instead.

If duplication spans more than two or three classes, see `references/playbooks/class-too-big.md` for when the resulting shared base is itself getting overloaded with responsibilities.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\21_chapter_21_i_m_changing_the_same_code_all_over_the_place\chapter.md
