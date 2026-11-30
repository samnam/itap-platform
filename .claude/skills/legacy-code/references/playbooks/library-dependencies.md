# Dependencies on Libraries Are Killing Me

**You're here because:** direct calls into a third-party library are scattered across the codebase, and you can feel how expensive it would be to ever swap, upgrade, or fake that library.

## Strategy
Never let a library become load-bearing everywhere it's used. Every direct call to a library class is a seam you gave up. Put your own interface in front of it instead, so your code depends on that interface and only one thin layer depends on the library itself.

## Decision path
1. If the library exposes interfaces for its concrete types → depend on and inject those interfaces, not the concrete classes; see `references/techniques/extract-interface.md`.
2. If the library's types are final/sealed/concrete-only, or its key methods can't be overridden → write a thin wrapper class with your own interface that delegates to the real library underneath; see `references/techniques/wrap-class.md`.
3. If the library assumes exactly one instance system-wide (a singleton, a static factory) → wrap the singleton behind your own accessor rather than calling the library's static entry point from many call sites; see `references/techniques/introduce-static-setter.md`.
4. If the library's methods are sealed/non-virtual by default → treat your own public methods as effectively non-overridable in production, but keep them just overridable enough that a test subclass can substitute behavior; see `references/techniques/subclass-and-override-method.md`.

## Pitfalls
- A library that enforces "good design" through language constructs (final classes, sealed methods, one-instance assumptions) is optimizing for production and ignoring test environments — expect friction and budget for a wrapper layer.
- Wrapping costs real effort; don't wrap reflexively before you've felt the pain — but never let more than the wrapper call the library directly.

## Modern notes
- TS/JS: put the SDK behind a module you own; mock that module (`vi.mock`/`jest.mock`) in tests instead of the vendor package.
- Python: wrap the client in your own class; `monkeypatch`/`unittest.mock.patch` the wrapper, not the library internals.
- C#/Java: register the wrapper's interface in your DI container; mock the interface with Moq/Mockito, never the vendor's concrete or sealed type.

## Related
`references/playbooks/app-is-all-api-calls.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\14_chapter_14_dependencies_on_libraries_are_killing_me\chapter.md
