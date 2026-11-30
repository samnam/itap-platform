# Push Down Dependency

**Purpose:** the mirror image of Pull Up Feature — make the current class abstract and push its problematic, pervasive dependencies down into a new concrete subclass, so the base class (and a testing subclass of it) is free of them
**Enables:** separation
**Safety:** mechanical once you've found every offending member, but making the whole class abstract touches its entire interface, not just one method

## Use when
- Dependencies are spread across many methods, not isolated in one or two — so `references/techniques/subclass-and-override-method.md` alone won't reach them all.
- Repeating `references/techniques/extract-interface.md` for every dependent type feels like more churn than one abstraction split.

## Steps
1. Try building the class in your test harness; note what fails.
2. Identify exactly which instance variables/methods carry the bad dependencies.
3. Create a new subclass named for the specific environment those dependencies belong to (e.g. `WindowsX`, `ProdX`).
4. Move the offending members into that subclass, preserving signatures exactly; make the corresponding members `protected abstract` in the original class, and make the original class abstract.
5. Create a testing subclass that overrides those abstract members with no-ops or fakes.
6. Build and run tests confirming the testing subclass instantiates and behaves.

## Example sketch
```cpp
class PaymentAuthorizer {                 // now abstract
protected: virtual void showPrompt() = 0;
public:    bool authorize(Payment& p) { /* pure logic */ showPrompt(); return ok; }
};
class UiPaymentAuthorizer : public PaymentAuthorizer {  // production
protected: void showPrompt() override { /* real dialog */ }
};
class TestingPaymentAuthorizer : public PaymentAuthorizer {  // test
protected: void showPrompt() override {}
};
```

## Pitfalls
- This is a transitional design, not a destination — once tests exist, work toward extracting the pushed-down dependency into a delegate class instead of leaving it as a subclass forever.

## Modern notes
- Same idea as an abstract base + environment-specific subclasses in any OO language; in DI-first codebases, prefer injecting the environment-specific collaborator over subclassing from the start.

## Related
`references/techniques/pull-up-feature.md`, `references/techniques/subclass-and-override-method.md`, `references/techniques/extract-interface.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Push Down Dependency")
