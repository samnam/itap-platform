# Subclass and Override Method

**Purpose:** the workhorse dependency-breaking technique — use inheritance to override one method in a test-only subclass, either nulling out unwanted behavior (separation) or capturing what happened (sensing). Most other OO techniques in this chapter are specializations of this one.
**Enables:** both
**Safety:** the override mechanics are compiler-checked; the faith-based part is judging whether the method you nulled out still leaves enough real behavior to trust the test

## Use when
- A single dependency is reachable through one method (or a small cluster) that you can isolate and override.
- Default first choice before reaching for the more specialized techniques below.

## Steps
1. Identify the smallest set of methods that, if overridden, get you the sensing or separation you need.
2. Make each overridable: `virtual` in C++ if not already, non-`final` in Java, explicitly overridable in most .NET languages.
3. Loosen visibility if the language requires it — Java/C# need at least `protected`; C++ private methods can stay private and still be overridden.
4. Create a subclass overriding those methods; confirm it builds and instantiates in your test harness.

## Example sketch
```java
class Invoice {
    protected void persist(Receipt r) { db.save(r); }   // was private
    Receipt close() { Receipt r = build(); persist(r); return r; }
}
class TestingInvoice extends Invoice {
    protected void persist(Receipt r) { /* no-op: separation from the DB */ }
}
```
Think of the subclass as a transparent sheet laid over the original class: wherever it defines a method, that version runs; everywhere else, the original shows through.

## Pitfalls
- Overriding a large method to reach one dependency nulls out everything else that method did too — check that's still an honest test of what you're targeting.
- Prefer overriding methods that already exist; extracting a brand-new method to override, with no tests yet, is itself a risky edit — see `references/techniques/extract-method.md` for doing that safely.

## Modern notes
- Still valid, but in composition-first codebases prefer injecting a fake collaborator (constructor/parameter) over subclassing when both are available — see `references/techniques/parameterize-constructor.md`.
- Python: monkeypatch the method directly rather than subclassing, when a full seam isn't warranted.

## Related
`references/techniques/pull-up-feature.md`, `references/techniques/push-down-dependency.md`, `references/techniques/replace-global-reference-with-getter.md`, `references/techniques/supersede-instance-variable.md`, `references/techniques/extract-and-override-call.md`, `references/techniques/extract-interface.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Subclass and Override Method")
