# Introduce Static Setter

**Purpose:** get a fake in front of a singleton (or bare global) by adding a static setter that swaps the held instance, after loosening the constructor so a test subclass can exist
**Enables:** both — separation from the real singleton, sensing via a subclassed fake
**Safety:** faith-based, not compiler-checked — nothing verifies the setter disposes the old instance correctly, or that every caller goes through the accessor after the swap; also mutates shared state across the whole test run

## Use when
- the dependency is a textbook singleton (private constructor, static instance field, static accessor) or an unguarded global you can't remove yet
- you need a seam now and can tolerate temporarily loosening access protection

## Steps
1. Loosen the singleton's constructor visibility (private → protected) so it can be subclassed.
2. Add a static setter accepting a replacement instance; have it dispose of the current instance first, in languages without GC.
3. Subclass the singleton for testing, overriding whatever behavior/data the test needs.
4. Reset to a known state in `setUp`/`tearDown` around every test that touches it, to avoid leaking state between tests.

For a global *factory* (returns a fresh object each call, rather than holding one instance), delegate its static method to a swappable strategy object instead of holding a fixed instance.

## Example sketch
```csharp
class ConfigRegistry {
    protected ConfigRegistry() { }              // was private
    private static ConfigRegistry _instance;
    public static ConfigRegistry Instance => _instance ??= new ConfigRegistry();
    public static void SetTestingInstance(ConfigRegistry replacement) { _instance = replacement; }
}
class FakeConfigRegistry : ConfigRegistry { /* override accessors used in test */ }
// setUp: ConfigRegistry.SetTestingInstance(new FakeConfigRegistry());
// tearDown: ConfigRegistry.SetTestingInstance(null);
```

## Pitfalls
- This mutates global state shared by the entire test run — a missing teardown leaks state into unrelated tests, producing order-dependent failures.
- Loosening constructor access invites accidental multiple-instantiation in production; document why the protection was relaxed.
- Treat it as a bridge toward removing the global entirely (thread the dependency through constructors via `references/techniques/parameterize-constructor.md`), not a final design.

## Modern notes
- Node/Python: reset module-level singletons per test via `jest.resetModules()` / `importlib.reload()`, or scope a DI container per test instead of hand-writing a setter.
- Java/C#: a DI container (Spring, .NET DI) registers the singleton and tests simply supply a different container configuration or module — no setter needed.
- New code: skip singletons altogether and inject the dependency; this technique is for existing ones you can't yet remove.

## Related
`references/techniques/encapsulate-global-references.md`, `references/techniques/parameterize-constructor.md`, `references/techniques/extract-interface.md`, `references/techniques/replace-global-reference-with-getter.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Introduce Static Setter")
