# Parameterize Constructor

**Purpose:** replace an object a constructor builds internally with one the caller passes in, without forcing every call site to change
**Enables:** both
**Safety:** safe — compiler-checked at every step; the only real cost is design, not correctness

## Use when
- A constructor does `this.thing = new Thing(...)` and you need to substitute a fake `Thing` for a test.
- You want to avoid touching existing callers — keep the old constructor signature working via delegation.

## Steps
1. Copy the constructor.
2. In the copy, add a parameter for the dependency; delete the `new` expression and assign the parameter to the instance variable instead.
3. If your language allows one constructor to call another, gut the original constructor's body and replace it with a call to the new constructor, passing a fresh `new Thing(...)` as the argument. If constructor chaining isn't available, extract the shared setup into a private init method both constructors call.

## Example sketch
```java
// before
class OrderProcessor {
    OrderProcessor(int timeoutMs) { this.gateway = new PaymentGateway(); this.timeoutMs = timeoutMs; }
}
// after
class OrderProcessor {
    OrderProcessor(int timeoutMs) { this(new PaymentGateway(), timeoutMs); }
    OrderProcessor(PaymentGateway gateway, int timeoutMs) { this.gateway = gateway; this.timeoutMs = timeoutMs; }
}
```

## Pitfalls
- Adding the new constructor opens a door for production callers to reach in and pass whatever `PaymentGateway` they like, growing dependencies you didn't intend.
- In C++, a default-argument version (`AssemblyPoint(Dispatcher* d = new Dispatcher)`) forces the header to include the dependency's header, losing a forward-declaration you may have had.

## Modern notes
- This is plain constructor injection — the default pattern in Spring, NestJS, Angular, and most DI containers.
- In Python/TS, a default parameter value (`gateway=None` then `gateway or PaymentGateway()`) achieves the same effect; avoid a literal mutable default object.

## Related
`references/techniques/parameterize-method.md`, `references/techniques/supersede-instance-variable.md`, `references/techniques/extract-and-override-factory-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Parameterize Constructor")
