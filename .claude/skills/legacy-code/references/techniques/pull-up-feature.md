# Pull Up Feature

**Purpose:** get a self-contained cluster of methods under test by moving it, and only it, into a new abstract superclass — leaving the bad dependencies behind in the original class
**Enables:** separation
**Safety:** compiler-checked (the build tells you exactly what's missing); the real cost is a design split, not a correctness risk

## Use when
- The methods you need to test don't reference the problematic dependencies at all, directly or transitively.
- `references/techniques/expose-static-method.md` doesn't fit because the cluster uses non-static instance state.
- `references/techniques/break-out-method-object.md` would be more machinery than the method warrants.

## Steps
1. Identify the methods to pull up.
2. Create an abstract superclass for the class that holds them.
3. Copy the methods into the superclass and compile.
4. For each missing-reference error, copy that member up too, preserving its exact signature.
5. Once both classes compile, create a concrete testing subclass of the abstract superclass with whatever setup methods your tests need.

## Example sketch
```java
abstract class ReportingBase {
    protected List<Entry> entries;
    protected int idleTime() { /* uses only entries */ }
}
class ReportGenerator extends ReportingBase {
    void publish() { /* touches the database — stays here */ }
}
class TestingReportingBase extends ReportingBase {
    void addEntry(Entry e) { entries.add(e); }
}
```

## Pitfalls
- Splits what reads as one cohesive class across two types — confusing if the two feature sets aren't actually unrelated.
- Keep the superclass abstract; a concrete class no code ever instantiates looks like dead code to the next reader.
- This is a stepping stone: plan to move the risky dependency behind a delegate object later, now that tests exist to protect the move.

## Modern notes
- Same shape in any class-based language; in composition-first codebases, consider whether extracting a delegate object directly (skipping the inheritance step) is cheaper up front.

## Related
`references/techniques/break-out-method-object.md`, `references/techniques/expose-static-method.md`, `references/techniques/push-down-dependency.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Pull Up Feature")
