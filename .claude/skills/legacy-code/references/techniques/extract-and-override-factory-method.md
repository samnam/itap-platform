# Extract and Override Factory Method

**Purpose:** break a constructor's hard-coded object creation by moving the creation logic into an overridable factory method, then overriding it in a test subclass
**Enables:** separation
**Safety:** compiler-checked, but language-limited — relies on virtual dispatch resolving to the subclass's override while the base constructor is still running

## Use when
- a constructor builds a collaborator you need to replace with a fake or a no-op under test
- the language allows virtual calls from a base constructor to resolve to a derived override (Java, C#, most others) — **not C++**, where base-constructor virtual calls always bind to the base's own version

## Steps
1. Identify the object creation happening inside the constructor.
2. Extract all of that creation work into a protected/overridable factory method, preserving the exact construction logic.
3. Call the factory method from the constructor instead of constructing inline.
4. Create a testing subclass that overrides the factory method to return a fake.

## Example sketch
```java
class OrderProcessor {
    private final PaymentGateway gateway;
    public OrderProcessor() { this.gateway = makeGateway(); }
    protected PaymentGateway makeGateway() { return new StripeGateway(loadApiKey()); }
}
class TestOrderProcessor extends OrderProcessor {
    protected PaymentGateway makeGateway() { return new FakePaymentGateway(); }
}
```

## Pitfalls
- In C++ this silently does the wrong thing rather than failing to compile — the base class's factory method runs, not the override; use `references/techniques/supersede-instance-variable.md` or `references/techniques/extract-and-override-getter.md` there instead.
- Don't reach for this if the object's lifecycle is tightly coupled to base-constructor ordering (e.g. other ctor code depends on the real object existing).

## Modern notes
- With constructor injection (Java/Spring, C#/.NET, TS/NestJS or plain manual DI), pass the collaborator in rather than overriding how it's built — this technique is a workaround for classes you can't yet refactor to take a constructor parameter.
- Keep it for sealed/legacy classes or as quick pre-test scaffolding, not as a long-term design choice.

## Related
`references/techniques/extract-and-override-getter.md`, `references/techniques/supersede-instance-variable.md`, `references/techniques/parameterize-constructor.md`, `references/techniques/extract-and-override-call.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract and Override Factory Method")
