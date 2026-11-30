# Parameterize Method

**Purpose:** replace an object a method creates internally with one passed in, mirroring Parameterize Constructor for ordinary methods
**Enables:** both
**Safety:** safe — compiler-checked; risk is confusion from overloaded names, not correctness

## Use when
- A method does `Thing t = new Thing(...)` partway through, and you need a fake `Thing` for that one call, without changing the constructor.

## Steps
1. Copy the method.
2. In the copy, add a parameter for the created object; delete the creation expression and use the parameter instead.
3. Gut the original method's body and replace it with a call to the new parameterized version, passing the original creation expression as the argument.

## Example sketch
```java
// before
void run() { result = new TestResult(); execute(result); }
// after
void run() { run(new TestResult()); }
void run(TestResult result) { this.result = result; execute(result); }
```

## Pitfalls
- Reusing the same method name for both versions (legal when signatures differ) saves a rename but can read as ambiguous at call sites — consider suffixing the new one with the parameter's type instead (`runWithTestResult`).
- Like Parameterize Constructor, this can let production callers start depending on a type that used to be fully internal. If that's a real concern, prefer `references/techniques/extract-and-override-factory-method.md` instead.

## Modern notes
- Equivalent to adding an optional parameter with a factory-called default in TS/Python/C# — same overload-confusion trade-off applies.

## Related
`references/techniques/parameterize-constructor.md`, `references/techniques/extract-and-override-factory-method.md`, `references/techniques/primitivize-parameter.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Parameterize Method")
