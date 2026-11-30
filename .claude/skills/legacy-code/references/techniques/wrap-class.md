# Wrap Class

**Purpose:** Add behavior around an existing class's method(s) via a wrapper class, when the new behavior doesn't belong inside the class itself.
**Enables:** neither sensing nor separation of the wrapped class directly — but often requires `references/techniques/extract-interface.md` or `references/techniques/extract-implementer.md` as a prerequisite, which do enable separation.
**Safety:** Safe: the wrapped class is untouched; the wrapper is new code developed test-first.

## Use when
- The new behavior is independent of the class's existing responsibility and shouldn't pollute it.
- The class is already overgrown and you refuse to make it worse — wrapping stakes a boundary for later extraction instead.
- Decide the wrapper's shape by call-site count: a decorator implementing the same interface if every caller needs the new behavior; a plain one-off wrapper if only a call site or two does.

## Steps
1. Identify the method(s) needing the new behavior.
2. If the wrapped class can't be constructed in a harness, apply `references/techniques/extract-interface.md` or `references/techniques/extract-implementer.md` to it first.
3. Write a wrapper class that takes the wrapped instance (or its interface) as a constructor argument.
4. Develop the wrapper's new-behavior method test-first; add another method that runs the new behavior plus the delegating call.
5. Swap in the wrapper wherever the new behavior is needed.

## Example sketch
```
interface PaymentGateway { void charge(Order o); }

class AuditingPaymentGateway implements PaymentGateway { // decorator
    PaymentGateway inner;
    void charge(Order o) { logAttempt(o); inner.charge(o); }
}
```

## Pitfalls
- Decorator chains (wrapper wrapping a wrapper) read like an onion — necessary sometimes, but navigate sparingly.
- A one-off wrapper used at many call sites means updating every one of them to construct it — plan for that migration cost.
- Doesn't improve the wrapped class; it only avoids making it worse.

## Modern notes
- DI containers (Spring, .NET, NestJS) can often swap a decorator in via configuration instead of touching call sites by hand.
- In JS/TS, a higher-order function or `Proxy` can express the decorator idea without a full class hierarchy.
- Python: composition plus `functools.wraps`-style wrapping gives the same effect without heavyweight inheritance.

## Related
`references/techniques/wrap-method.md`, `references/techniques/extract-interface.md`, `references/techniques/extract-implementer.md`, `references/playbooks/urgent-change-no-tests.md`, `references/playbooks/class-too-big.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\06_chapter_6_i_don_t_have_much_time_and_i_have_to_change_it\chapter.md (section "Wrap Class")
