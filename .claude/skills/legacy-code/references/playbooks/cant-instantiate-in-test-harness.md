# Can't instantiate the class in a test harness

**You're here because:** every attempt to construct the class in a test pulls in half the system, or the test doesn't even compile.

## Strategy
Try construction first, before analyzing: write a test that just calls the constructor and let the compiler enumerate exactly what's missing. What blocks you almost always fits one of a handful of shapes — one parameter that's expensive or unsafe to build for real, a dependency the constructor reaches for internally instead of accepting, a constructor that builds a tangle of collaborators itself, a global or singleton wired in behind a static accessor, or a required parameter that itself needs a chain of other hard-to-build parameters. Match the shape you actually have; don't reach for the heaviest technique by default.

## Decision path
1. One specific constructor argument is slow or unsafe to build for real (network, disk, hardware) → replace it with a fake behind the same surface: `references/techniques/extract-interface.md`, or `references/techniques/extract-implementer.md` in C++. If the argument isn't even used by the behavior you're testing, passing null/None and letting a failure at first use confirm that is a fine test-only shortcut — never do it in production code.
2. The constructor reaches for a dependency itself instead of taking it as an argument → `references/techniques/parameterize-constructor.md`; keep the original public constructor delegating to the new parameterized one so existing callers don't change.
3. The constructor builds a nest of collaborators internally and the one you need to sense is buried a few objects deep → `references/techniques/extract-and-override-factory-method.md` where overriding a method called from a constructor is safe (Java, C#), or `references/techniques/supersede-instance-variable.md` to swap the collaborator in right after construction (mind manual memory management in C++).
4. The dependency comes through a global or singleton accessor → `references/techniques/introduce-static-setter.md` so tests can install a test instance; if the singleton's own public methods are enough to configure it, that alone may suffice, otherwise `references/techniques/subclass-and-override-method.md` on it, or `references/techniques/extract-interface.md` if references to it are scattered widely.
5. A required parameter itself needs a chain of other hard-to-build parameters → `references/techniques/extract-interface.md` on the nearest link in the chain, not the whole chain; extend the interface further up only if a field's declared type forces you to.
6. A parameter's type is sealed/final or otherwise closed by a library you don't control → `references/techniques/adapt-parameter.md` to wrap it behind your own interface at the boundary.

## Key techniques
- `references/techniques/extract-interface.md` / `references/techniques/extract-implementer.md` — the default move for any hard-to-construct or hard-to-fake collaborator.
- `references/techniques/parameterize-constructor.md` — externalize a dependency the constructor currently creates itself.
- `references/techniques/supersede-instance-variable.md` — swap a constructor-created collaborator after the fact when parameterizing the constructor isn't an option.
- `references/techniques/introduce-static-setter.md` — relax a singleton enough to substitute a test instance.
- `references/techniques/subclass-and-override-method.md` — override just the problematic call inside a constructor you don't otherwise want to touch.
- `references/techniques/adapt-parameter.md` — wrap a sealed/final library type you can't extend or fake directly.

## Pitfalls
- Passing null to satisfy a constructor is a test-only shortcut, not a production pattern — treat every occurrence as a marker of debt.
- Extracting an interface at every link of a long dependency chain produces near-1:1 class/interface clutter; stop as soon as the test's actual needs are met.
- Relaxing a singleton's constructor for testability is a real trade-off — you lose the compiler-enforced single-instance guarantee. Decide it deliberately; a team convention can substitute for the enforced one.
- In C++, header-inclusion chains can drag in far more than the constructor logically needs; when that's the actual blocker, a same-directory test file with hand-supplied fake definitions for the worst offenders is a pragmatic last resort, at the cost of a second build target to maintain.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\09_chapter_9_i_can_t_get_this_class_into_a_test_harness\chapter.md
