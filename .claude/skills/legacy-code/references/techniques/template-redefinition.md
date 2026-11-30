# Template Redefinition

**Purpose:** in C++ (or other languages with generics plus type-aliasing), turn a class into a template parameterized by its dependency's type, alias the original name to the production instantiation, and instantiate the template on a fake type in tests
**Enables:** both
**Safety:** mostly mechanical — lean on the compiler to catch missed references after aliasing — but it carries a real structural cost, not just a risk

## Use when
- The dependency is baked into a concrete type with no clean `references/techniques/extract-interface.md` point — e.g. it's already inside another template's parameter.
- Inheritance-based techniques don't reach the dependency at all.
- You can accept the recompilation cost described below.

## Steps
1. Identify the type(s) you need to replace for testing.
2. Turn the class into a template parameterized on those types; move method bodies into the header (required by the language).
3. Rename the template (commonly by suffixing `Impl`).
4. Add a type alias binding the original class name to the template instantiated on the real production type.
5. In test code, instantiate the template directly on a fake type.

## Example sketch
```cpp
template<typename Client>
class UploaderImpl {
    Client client;
public:
    void run() { client.send(buffer, size); }
};
using Uploader = UploaderImpl<HttpClient>;   // production alias

// test file
class FakeClient { public: void send(char*, int) { /* record */ } };
UploaderImpl<FakeClient> uploader;
```

## Pitfalls
- Implementation code moves from `.cpp` to the header — every caller now recompiles whenever the template body changes.
- Introducing a template parameter you don't naturally need (just to get a seam) is a last resort; check inheritance-based options first.

## Modern notes
- TypeScript generics plus type aliases give the same substitution without the recompilation penalty.
- In Java/C#, prefer generics combined with DI over this pattern — the language doesn't force the header-inlining cost C++ does.

## Related
`references/techniques/extract-interface.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Template Redefinition")
