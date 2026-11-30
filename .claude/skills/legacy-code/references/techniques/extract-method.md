# Extract Method

**Purpose:** the foundational refactoring underneath most dependency-breaking techniques — split part of a method out into its own named method. Every technique that needs "something to override" or "something to parameterize" depends on there being a method-sized seam to work with, and this is how you make one.
**Enables:** both, indirectly — it manufactures the seam other techniques exploit
**Safety:** safe with characterization tests already in place; without tests, every step below is faith-based and must be done in the smallest, most mechanical increments possible

## Use when
- A method mixes multiple responsibilities or levels of abstraction and you need to isolate one piece.
- You need an override point for `references/techniques/subclass-and-override-method.md`, or an extraction point for `references/techniques/parameterize-method.md`.
- The same logic is duplicated elsewhere and needs a single reusable home.

## Steps
1. Identify the exact statements to extract. Comment them out rather than deleting them — it's your restore point if a later step breaks something.
2. Create the new method, empty, with a provisional name.
3. Add a call to the new method at the original call site.
4. Copy (not move) the commented-out code into the new method's body.
5. Lean on the compiler: every undeclared local it flags becomes a parameter; every value computed here and used afterward becomes a return value.
6. Adjust the new method's signature for those parameters and the return type.
7. Run your tests (or, with none yet, manually exercise the path and diff behavior before/after).
8. Delete the commented-out original code once you've verified nothing changed.

## Example sketch
```java
// before
int shippingCost(int weight) {
    if (weight < 10) return baseRate(weight);
    return (weight * PREMIUM_RATE) + SURCHARGE;
}
// after
int shippingCost(int weight) {
    if (weight < 10) return baseRate(weight);
    return premiumRate(weight);
}
int premiumRate(int weight) { return (weight * PREMIUM_RATE) + SURCHARGE; }
```

## Pitfalls
- Without tests, steps 5-7 are the dangerous ones: a snippet with a side effect on a variable you didn't return will silently change behavior, and nothing will tell you.
- A refactoring-tool-assisted extraction is safer than doing this by hand — the tool runs the free-variable analysis for you instead of you eyeballing compiler errors.
- Keep each extraction to one snippet at a time; don't combine it with any other change in the same step.

## Modern notes
- Nearly every modern IDE (IntelliJ, VS Code, Rider) offers "Extract Method" as a checked refactor — prefer it over doing this by hand whenever it's available.

## Related
`references/techniques/parameterize-method.md`, `references/techniques/subclass-and-override-method.md`, `references/techniques/sprout-method.md`, `references/techniques/break-out-method-object.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract Method")
