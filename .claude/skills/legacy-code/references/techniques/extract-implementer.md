# Extract Implementer

**Purpose:** extract an interface when you want the *original class name* for the new interface (no automated rename+extract available) by turning the class itself into a pure interface and pushing all concrete code down into a new subclass
**Enables:** separation
**Safety:** compiler-checked step by step, but bigger blast radius than Extract Interface — you move the *entire* concrete surface, not just what one caller needs, and hierarchies with existing super/subclasses complicate it further

## Use when
- the ideal interface name is already the class's name, and you have no tool to rename references while extracting
- you're willing to accept a larger, more invasive change than Extract Interface in exchange for a cleaner final name
- if the class sits in a hierarchy with existing super/subclasses, consider whether `references/techniques/extract-interface.md` with a different name is simply less risky

## Steps
1. Copy the class's full declaration into a new class with a different name (a `Production` prefix is a common convention).
2. Strip the original class down to only its public method signatures, made abstract; in C++ add a pure virtual destructor.
3. Make the new concrete class implement/inherit the now-interface.
4. Clean up now-unnecessary imports/includes on the interface file — lean on the compiler by removing each and recompiling.
5. Compile the new concrete class to confirm every interface method is implemented.
6. Compile the rest of the system; replace every direct construction of the old class with construction of the new production class.
7. Recompile and test.

For classes with existing super/subclasses, work bottom-up through the hierarchy one level at a time — extract-implementer the base class first, reparent, then repeat one level up.

## Example sketch
```java
// Logger is the ideal interface name, already taken by the concrete class.
interface Logger { void log(String msg); }       // was: class Logger { ... }
class ProductionLogger implements Logger {         // all concrete code pushed down here
    public void log(String msg) { ... }
}
// every `new Logger(...)` becomes `new ProductionLogger(...)`
```

## Pitfalls
- Unlike Extract Interface, this pushes down the *whole* public surface at once — more surface area for something to go wrong.
- Awkward when the source class already has parents or children in an inheritance hierarchy; expect to extract-implementer at each level.

## Modern notes
- Modern IDEs (IntelliJ, Rider, most TS tooling) do rename + extract-interface as a single atomic, tool-verified refactor — this technique exists specifically for when that tooling isn't available.
- Mostly relevant to older Java/C++ codebases without refactoring-capable IDEs; rarely needed in a modern TS/Python stack.

## Related
`references/techniques/extract-interface.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract Implementer")
