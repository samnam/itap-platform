# My Project Is Not Object Oriented. How Do I Make Safe Changes?

**You're here because:** the codebase is procedural (C, a scripting language used as a bag of functions, COBOL, or similar) and the usual object-seam techniques don't apply — there's no constructor or interface to slot a fake behind.

## Strategy
Procedural code has fewer seams than OO code, not none. Before reaching for the heavier, less precise seams (link-time substitution, macros), look for the cheap win: split pure computation out of the function that also does I/O, so the computation is trivially testable and only a thin wrapper touches the dangerous dependency. When the language has no seam that reaches a troublesome call at all, fall back to link substitution or, in C, preprocessor tricks — and if the language has an OO path (C compiled as C++, VB6 → VB.NET, COBOL OO extensions), spend the effort migrating toward it, because object seams are strictly more flexible than anything link-time or macro-time gives you.

## Decision path
1. If a function mixes real computation with one troublesome call (writes to a socket, calls a vendor library, hits I/O) → extract the computation into its own function that takes plain data in and returns plain data out; test that function directly and leave a thin wrapper holding the one dangerous call. See `references/techniques/extract-method.md`.
2. If a function's entire body is a sequence of external calls with no extractable logic (e.g. `save(); notify(); log();` in order) → don't force a test around it; verify it at a higher level instead, or, in C, restructure it to take a struct of function pointers for its dependencies so tests can swap in recording stand-ins. See `references/techniques/replace-function-with-function-pointer.md`.
3. If the troublesome call comes from a whole library you consider peripheral to the logic you're testing → build a stub library with the same function signatures that do nothing, and link your test binary against that instead of the real one. See `references/techniques/link-substitution.md`. Reach for this when you just need the call gone, not when you need different return values per test — link seams give you exactly one substitute body per test binary, which gets unwieldy fast.
4. If you're in C and need a substitute that can vary per test, or the call is buried too deep for a link seam to be worth the linker setup → use a preprocessor macro guarded by a test-only define to redirect or no-op the call. See `references/techniques/definition-completion.md` and `references/techniques/text-redefinition.md`.
5. If the codebase has real changes concentrated in one area and dependencies are tangled between many functions → look for a pinch point before breaking every dependency individually; see `references/playbooks/many-changes-in-one-area.md` — it applies to procedural call graphs the same way it applies to class graphs.
6. If your language has an object-oriented successor (C→C++, VB6→VB.NET, COBOL/Fortran OO extensions) → migrate the file/module toward it. Wrap a risky global function behind a class with one method of the same name and signature, introduce a global instance so callers don't change yet, then parameterize the constructor so tests can supply an alternate instance. This is mechanical and behavior-preserving — it does not need to produce good design, only a seam.

## Key techniques
- `references/techniques/extract-method.md` — pull pure logic out of a function that also has a dependency you can't test around.
- `references/techniques/replace-function-with-function-pointer.md` — give a procedural function pointer-based indirection so tests can swap in a recording stand-in.
- `references/techniques/link-substitution.md` — replace an entire library's behavior at link time when the calls are peripheral to what you're testing.
- `references/techniques/definition-completion.md`, `references/techniques/text-redefinition.md` — C preprocessor seams for redirecting or blanking a call under a test-only build flag.
- `references/playbooks/class-too-big.md` — once functions are grouped into a class as a mechanical wrapper, use this to grow it into an actual design instead of one giant object.

## Pitfalls
- Treating "wrap everything in one class" as done — a single-class wrapper around 100 global functions is a seam, not a design; keep grouping related functions into smaller classes afterward.
- Reaching for link seams when you need different fake behavior per test — you'll end up hand-rolling conditionals inside the stub instead of just using a function pointer or object seam.
- Letting test-only macros leak into non-test builds — guard every one behind the same build flag and keep that flag out of production compiles.

## Modern notes
- Plain-function JS/Python/Go modules face the identical problem — no constructor to hook into. Use each language's native substitution instead of link/macro tricks: Jest/Vitest module mocks, Python's `unittest.mock.patch`/monkeypatching, or Go's interface-typed function fields set at package or struct level.
- Dependency injection via a passed-in "ops" struct (the C function-pointer trick) maps directly to passing a small interface value in Go or a plain options object in JS — same idea, no macro required.
- Extracting pure logic first (decision path #1) is language-agnostic and usually the highest-leverage move regardless of stack.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\19_chapter_19_my_project_is_not_object_oriented_how_do_i_make_s\chapter.md
