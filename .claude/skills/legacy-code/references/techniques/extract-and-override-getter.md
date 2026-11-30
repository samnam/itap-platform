# Extract and Override Getter

**Purpose:** substitute a fake for an object built in a constructor, in languages (chiefly C++) where Extract and Override Factory Method can't work because base-constructor virtual calls don't resolve to overrides
**Enables:** separation
**Safety:** mostly compiler-checked (reference replacement); object lifetime across production vs. fake instance is faith-based in non-GC languages

## Use when
- many methods on the class use the same problematic object (if it's only one or two call sites, `references/techniques/extract-and-override-call.md` is simpler)
- you're in C++ (or another language without virtual dispatch from base constructors) and Extract and Override Factory Method isn't viable
- the object is only ever created, not further manipulated, inside the constructor

## Steps
1. Identify the object you need to substitute.
2. Extract the object's creation logic into a lazy getter; initialize the backing field to null/none in every constructor instead of constructing inline.
3. Replace every direct use of the field with a call to the getter.
4. Add first-access logic to the getter: construct and assign only if the field is still null.
5. Subclass the class and override the getter to return a fake instead.

## Example sketch
```cpp
class ReportEngine {
protected:
    virtual DataSource* getSource() {
        if (!source) source = new SqlDataSource(connectionString());
        return source;
    }
private:
    DataSource* source = nullptr; // never touch directly; go through getSource()
};
class TestReportEngine : public ReportEngine {
protected:
    DataSource* getSource() override { return &fakeSource; }
    FakeDataSource fakeSource;
};
```

## Pitfalls
- Any code path that touches the field directly instead of through the getter bypasses the seam — audit every access site, not just the obvious ones.
- In non-GC languages you now own two lifetimes (production object, fake object); mismatched cleanup between them leaks or double-frees.

## Modern notes
- Garbage-collected languages remove the lifetime concern entirely — but still prefer constructor/property injection over a lazy-getter seam when the language allows it.
- Keep this technique specifically for legacy C++ where base-constructor virtual dispatch blocks the factory-method approach.

## Related
`references/techniques/extract-and-override-factory-method.md`, `references/techniques/extract-and-override-call.md`, `references/techniques/supersede-instance-variable.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract and Override Getter")
