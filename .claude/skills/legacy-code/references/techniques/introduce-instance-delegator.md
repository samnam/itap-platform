# Introduce Instance Delegator

**Purpose:** put an object seam in front of a static method (utility-class "static cling") by adding an instance method that delegates to it, then routing calls through an injectable instance
**Enables:** separation
**Safety:** compiler-checked for the delegator itself (preserve the signature); routing callers through an instance is a separate, manual refactor step

## Use when
- a static method is hard to depend on in tests (talks to a real resource, has global side effects, etc.) but you can't yet redesign the whole utility class
- you need an object seam without a large upfront redesign

## Steps
1. Identify the static method that's problematic under test.
2. Add an instance method with the same signature (preserve signature) that simply delegates to the static method.
3. At each call site, obtain an instance of the class and route the call through the instance method instead of the static one — thread the instance in via `references/techniques/parameterize-method.md` or another technique.

## Example sketch
```java
class MathUtils {
    public static double compoundInterest(double p, double r, int n) { ... }
    public double compound(double p, double r, int n) {                 // delegator
        return compoundInterest(p, r, n);
    }
}
// caller now takes a MathUtils instance and calls mathUtils.compound(...)
```

## Pitfalls
- The intermediate state — a utility class with a handful of one-line instance methods next to its statics — looks odd; that's expected, treat it as transitional.
- Only works if you can actually get an instance of the owning class to every call site; if you can't, you haven't solved anything yet.

## Modern notes
- JS/TS: replace a module of exported functions with a small injectable class/object wrapping them, or introduce a DI token for the function bundle.
- Python: wrap module-level functions in a class and inject the instance — or just monkeypatch the module function directly in tests, skipping this dance entirely.
- Once every caller goes through the instance method, delete the static and its delegator.

## Related
`references/techniques/parameterize-method.md`, `references/techniques/encapsulate-global-references.md`, `references/techniques/replace-global-reference-with-getter.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Introduce Instance Delegator")
