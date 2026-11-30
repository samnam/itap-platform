# Expose Static Method

**Purpose:** get a method under test when its enclosing class is hard to instantiate, by turning a method that touches no instance state into a static one
**Enables:** separation — you can call the logic without ever constructing the class
**Safety:** compiler-checked — if the method secretly needs instance data, making it static simply fails to compile

## Use when
- the method doesn't reference any instance variables or instance methods
- the enclosing class is expensive or currently impossible to instantiate in a harness
- moving the method to a more natural home (e.g. onto the type it operates on) is the right long-term move but too risky before tests exist

## Steps
1. Write a test that calls the method as a public static method of the class.
2. Extract the method's body into a new static method, preserving its signature (parameter names are a good source for the new method's name).
3. Compile.
4. If errors point at instance members, either promote those to static too, or conclude the method isn't actually static-eligible and reconsider (`references/techniques/break-out-method-object.md`).

## Example sketch
```java
class OrderValidator {
    public void validate(Order o) { validateOrder(o); }          // instance wrapper stays
    public static void validateOrder(Order o) {                    // now testable without an instance
        if (o.total() < 0) throw new InvalidOrderException();
    }
}
```

## Pitfalls
- A public static invites callers to depend on it in ways the original author never intended — restrict visibility (package/internal/protected + a testing subclass) if that's a real risk.
- Some languages warn when calling a static through an instance reference; keep the codebase warning-free by calling it through the class name once exposed.

## Modern notes
- JS/TS: export the extracted logic as a standalone pure function from the module instead of a class static.
- Python: `@staticmethod` or a plain module-level function — either works, prefer whichever matches surrounding style.
- Java/C#: pair a reduced-visibility static with `InternalsVisibleTo`/package-private access plus a same-package test, rather than making it fully public.

## Related
`references/techniques/break-out-method-object.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Expose Static Method")
