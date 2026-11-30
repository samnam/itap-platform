# Supersede Instance Variable

**Purpose:** replace an object a constructor created, in languages (C++) that forbid virtual dispatch from resolving to subclass overrides during construction — so overriding the creation call doesn't work
**Enables:** separation
**Safety:** mechanical to add; the faith-based part is confirming no other internal reference to the superseded object survives the swap

## Use when
- C++, and the object is created and *used* inside the constructor itself, so `references/techniques/extract-and-override-getter.md` (for objects not touched until later) doesn't apply.
- `references/techniques/parameterize-constructor.md` is too awkward because the constructor's logic around the creation is tangled.
- You've confirmed the language won't let you override the factory call directly — in C++, a virtual call made during construction always resolves to the base class's own implementation, never a derived override, because the derived part of the object doesn't exist yet.

## Steps
1. Identify the instance variable to supersede.
2. Add a method `supersedeXXX(newValue)` that releases/destroys the current value and assigns the new one.
3. Check the class for any other internal reference to the old object (aliases, callbacks holding a pointer to it); if any exist, extend the method to keep them consistent.
4. In the test, construct the real object, then immediately call `supersedeXXX` before invoking the method under test.

## Example sketch
```cpp
class AudioMixer {
    Filter* activeFilter;
public:
    AudioMixer() { activeFilter = FilterFactory::createDefault(); }
    void supersedeFilter(Filter* f) { delete activeFilter; activeFilter = f; }
};
// test: AudioMixer m; m.supersedeFilter(new FakeFilter());
```

## Pitfalls
- A public "replace my internals" method is a bad idea in production code — it lets any caller mutate behavior mid-lifetime. Keep the naming distinctive (`supersede...`) so a grep confirms it's test-only.
- Only useful before the method under test runs; it doesn't help if the constructor itself is what you need to test.
- In languages that do permit virtual calls in constructors (Java), don't rely on it in production code either — prefer `references/techniques/extract-and-override-factory-method.md` there.

## Modern notes
- Equivalent problem doesn't arise in languages/DI containers that inject the collaborator before construction runs; this technique is specific to base-class-first construction order in C++-style languages.

## Related
`references/techniques/parameterize-constructor.md`, `references/techniques/extract-and-override-factory-method.md`, `references/techniques/extract-and-override-getter.md`, `references/techniques/introduce-static-setter.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Supersede Instance Variable")
