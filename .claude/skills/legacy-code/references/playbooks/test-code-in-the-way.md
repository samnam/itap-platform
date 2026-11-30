# My Test Code Is in the Way

**You're here because:** the project has grown enough test code that you can't tell test from production at a glance, or the sheer bulk of it is making navigation and deployment painful.

## Strategy
This is an ergonomics problem, not a design problem — fix it with naming conventions and placement, not new abstractions. Pick one convention for each of test classes, fakes, and testing-subclasses, apply it everywhere, and let alphabetical listing do the organizing for you. Then decide where the files physically live based on real deployment constraints, not aesthetics.

## Decision path
1. If you can't tell at a glance which class is under test and which is the test → pick one suffix/prefix convention (e.g. `Widget` / `WidgetTest`) and apply it project-wide; a suffix convention keeps a class and its test adjacent in an alphabetical file listing.
2. If you have hand-written stand-ins for collaborators cluttering the same namespace as real classes → prefix them distinctly (e.g. `Fake*`) so they alphabetize together, away from production classes.
3. If you're using `references/techniques/subclass-and-override-method.md` to make a class testable → give the testing subclass its own consistent prefix (e.g. `Testing*`) so these, too, cluster together instead of scattering among unrelated classes.
4. If deployment size is unconstrained (you control the server) → keep test and production files in the same directory; it's the cheapest to navigate and the deploy-size cost doesn't matter.
5. If deployment size is constrained (shipped binary, embedded target) → either split test and production into parallel directory trees that your language still treats as one namespace/package, or keep them together and strip test files at build time — but only pay this cost if the constraint is real, not for aesthetics.

## Pitfalls
- Separating test and production trees purely because it "looks cleaner" — the navigation tax discourages people from writing tests at all.
- Inconsistent conventions across packages — the whole win is alphabetical grouping, which breaks the moment naming varies.

## Modern notes
- Most JS/TS, Python, and Go tooling defaults to colocated or mirrored-tree test files (`*.test.ts`, `test_*.py`, `*_test.go`) and excludes them from production bundles/builds automatically — check your bundler/build config before hand-rolling exclusion.
- Fixture/factory libraries (e.g. Faker, `pytest` fixtures, test data builders) have mostly replaced hand-written `Fake*` classes for simple data objects; reserve hand-written fakes for behavioral collaborators.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\18_chapter_18_my_test_code_is_in_the_way\chapter.md
