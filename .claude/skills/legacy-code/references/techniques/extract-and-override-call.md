# Extract and Override Call

**Purpose:** break a dependency on a single problematic call (a static method, a global, a troublesome collaborator method) inside another method
**Enables:** both — override to sense the value passed in, or to substitute a safe result instead of the real side effect
**Safety:** compiler-checked when you follow the steps exactly (copy the signature verbatim, extract, replace); an automated "Extract Method" refactor does this in one move if your tooling has it

## Use when
- only one or a handful of call sites reference the same problematic dependency
- the dependency is a static method, global function, or a call you don't want executing for real under test
- prefer `references/techniques/replace-global-reference-with-getter.md` instead if there are many calls to the same global scattered around — extracting each one individually doesn't scale

## Steps
1. Find the call to extract and copy its exact method signature (preserve signature).
2. Create a new method on the current class with that signature.
3. Move the call's body into the new method; replace the original call site with a call to the new method.
4. Create a testing subclass, override the new method to return/do whatever the test needs.

## Example sketch
```java
class InvoiceReport {
    protected double lineTotal(Item i) { return PricingEngine.currentRate() * i.qty(); }
    // callers now call this.lineTotal(i), not PricingEngine.currentRate() directly
}
class TestingInvoiceReport extends InvoiceReport {
    protected double lineTotal(Item i) { return 1.0 * i.qty(); }   // fixed rate under test
}
```

## Pitfalls
- Fixes exactly one call site per extraction — a dependency called from ten places needs ten overridable seams unless you consolidate first.
- The overriding subclass is test-only scaffolding; never let it ship as part of production wiring.

## Modern notes
- With a DI container (Spring, .NET DI, NestJS), inject the collaborator instead of extracting a call — this technique becomes unnecessary once the class takes it as a constructor argument.
- Python: monkeypatch the target function/attribute directly in the test rather than subclassing.
- Still useful for legacy Java/C#/C++ classes without DI wiring, or as a fast, low-risk first cut before a bigger refactor.

## Related
`references/techniques/extract-and-override-getter.md`, `references/techniques/extract-and-override-factory-method.md`, `references/techniques/replace-global-reference-with-getter.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract and Override Call")
