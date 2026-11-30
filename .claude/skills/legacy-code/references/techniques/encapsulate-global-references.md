# Encapsulate Global References

**Purpose:** pull a cluster of related globals (or free functions) that get used/modified together into one class, creating a single seam where you previously had many scattered ones
**Enables:** separation — first step; usually paired with another technique afterward to actually inject a fake
**Safety:** compiler-checked and mechanical — commenting out the globals and leaning on the compiler to find every reference makes this low-risk

## Use when
- several globals are always used near each other, or modified together, and deserve a name as a concept
- free functions scattered across multiple classes/methods make Parameterize Method or Extract and Override Call unwieldy (too many call sites for one dependency)

## Steps
1. Identify the globals (or free functions) you want to encapsulate.
2. Create a new class to hold them, naming it for what the data/functions mean together.
3. Copy the globals in as public members (or, for free functions, declare a virtual interface with one abstract method per function).
4. Comment out the original global declarations.
5. Declare a single global instance of the new class (for free functions: create production and fake subclasses, where the production one just delegates to the original global function).
6. Lean on the compiler to find every now-broken reference.
7. Qualify each with the new global instance's name (or route the call through the instance).
8. Later, replace the raw global instance with something injectable via `references/techniques/introduce-static-setter.md`, `references/techniques/parameterize-constructor.md`, or `references/techniques/parameterize-method.md`.

## Example sketch
```csharp
// Before: two globals always touched together
static Dictionary<string,string> ActiveConfig;
static Dictionary<string,string> PendingConfig;

// After: encapsulated, still global, but one seam
class ConfigState {
    public Dictionary<string,string> Active = new();
    public Dictionary<string,string> Pending = new();
}
static ConfigState configState = new();
// call sites become configState.Active[...] etc.
```

## Pitfalls
- This is only the first rung of the ladder — resist the urge to also move logic onto the new class in the same pass; leave behavior where it is until more tests exist.
- The new class's name might already be taken; renaming the existing user is usually the right fix, not a worse name for your new class.

## Modern notes
- JS/TS: replace a module's exported mutable state with a small injectable service class, then thread it through constructors instead of importing the module directly.
- Python: wrap module-level globals in a class instance, pass it explicitly; avoids relying on `import` side effects for test isolation.
- Java/C#: register the wrapped state as a singleton service in your DI container, then inject it — skips the manual global-instance step entirely once the container exists.

## Related
`references/techniques/introduce-static-setter.md`, `references/techniques/parameterize-constructor.md`, `references/techniques/parameterize-method.md`, `references/techniques/replace-global-reference-with-getter.md`, `references/techniques/link-substitution.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Encapsulate Global References")
