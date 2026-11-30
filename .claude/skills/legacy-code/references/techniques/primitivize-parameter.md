# Primitivize Parameter

**Purpose:** get a piece of logic under test when the class it belongs on is so entangled that instantiating it at all is prohibitively expensive right now
**Enables:** separation (for the extracted logic only — the host class stays untested)
**Safety:** safe in the narrow sense of "compiles and passes tests," but it's a deliberate design compromise, not a fix

## Use when
- The natural home for a calculation is a class that transitively drags in half the system (and maybe a persistence framework), and getting it instantiable would stall the actual feature you're delivering.
- You need to add one tested calculation now and can commit to folding it back into the real class later.

## Steps
1. Design a primitive/plain-data representation that carries just what the calculation needs (a list of ints, a plain struct — nothing from the entangled class).
2. Write and test a free function (or static method) against that primitive representation.
3. Add a thin method on the real class that builds the primitive representation from its internals and delegates to the free function.

## Example sketch
```cpp
// free function, fully testable against plain data
bool hasGapForDurations(vector<int> base, vector<int> pattern);

// thin delegating method on the entangled class
bool Track::hasGapFor(Track& other) const {
    return hasGapForDurations(getDurationsCopy(), other.getDurationsCopy());
}
```

## Pitfalls
- Exposes internal representation (`getDurationsCopy`) that has no test of its own.
- Duplicates data shape between the class and the free function.
- Leaves the real problem — the class's entanglement — untouched and easy to forget about.

## Modern notes
- Same trade-off applies in any language: a pure function over plain data/DTOs is trivially testable, but only postpones fixing the class's dependency graph.

## Related
`references/techniques/sprout-class.md`, `references/techniques/extract-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Primitivize Parameter")
