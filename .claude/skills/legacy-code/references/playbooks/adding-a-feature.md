# Adding a feature

**You're here because:** you need new behavior in legacy code and want a path that doesn't just pile on more untested code.

## Strategy
Once the target code is under test, TDD is the strongest tool: write a failing test describing the next slice of behavior, make it pass with the smallest change, remove duplication, repeat. This keeps writing and refactoring strictly separate — in legacy code that separation matters because it lets you add new logic without touching old logic until you deliberately choose to fold them together. If the class isn't under test yet, go there first (`references/playbooks/cant-instantiate-in-test-harness.md`, `references/playbooks/cant-run-method-in-test-harness.md`, `references/playbooks/dont-know-what-tests-to-write.md`); sprouting/wrapping is a fallback for time pressure only, not a substitute for this (`references/playbooks/urgent-change-no-tests.md`).

For a feature that varies an existing class's behavior in OO code, subclassing under test ("programming by difference") is a legitimate provisional step: subclass, override the one varying piece, get a test green — then decide whether that variation deserves to stay a subclass, become a configuration/strategy object, or fold back via composition. Don't let it default to staying a subclass: each variation as its own subclass blocks combining variations, since an object can't be two subclasses at once.

## Decision path
1. Target has no tests yet → get it covered first (see playbooks above); don't add the feature blind.
2. Target is under test, the feature is new logic with a clear contract → TDD it directly: failing test, compile, pass, deduplicate, repeat.
3. Feature is "do X differently for case Y" on an existing class → subclass and override the varying method (programming by difference), test through the subclass.
4. Two or more independent variations need to combine on the same instance → stop subclassing further; move the varying pieces into a parameter or strategy object the base class delegates to, using the existing subclass tests to confirm the refactor preserved behavior.
5. Before finalizing any override, check it against Liskov substitution (see Pitfalls) before deciding it's done.

## Key techniques
- `references/playbooks/dont-know-what-tests-to-write.md` — when the target has no spec to test against.
- `references/techniques/extract-method.md` — pull the duplicated part out of a copy-then-tweak variation into a shared, parameterized method.

## Pitfalls
- Overriding a *concrete* method in a subclass risks a Liskov Substitution Principle violation: code holding a base-class reference can silently get different behavior than the base class promises. Prefer overriding abstract/hook methods; if you must override a concrete one, have the override call the base implementation where it can.
- A hierarchy where no method is overridden more than once keeps "how does X work" answerable by reading a single class; letting that drift as you add subclasses is a signal to move variation into composition instead.
- Copy-modify-then-deduplicate is a legitimate mid-TDD move, but skipping the deduplication step turns it into ordinary, permanent duplication.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\08_chapter_8_how_do_i_add_a_feature\chapter.md
