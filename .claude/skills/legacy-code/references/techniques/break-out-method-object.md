# Break Out Method Object

**Purpose:** get a long method that uses instance data/methods under test by moving it wholesale into its own class, turning its locals into instance variables
**Enables:** separation (the new class is far easier to instantiate and test than the original)
**Safety:** mostly compiler-checked — copying the method body and leaning on compile errors finds every hidden dependency; the final delegation and any interface extraction still need a manual read-through

## Use when
- the method is large and/or touches instance data/methods (if it's small and stateless, use `references/techniques/expose-static-method.md` instead)
- making the enclosing class instantiable in a harness would be a bigger job than the change you actually need
- you want local variables to become inspectable/settable instance state for testing

## Steps
1. Create a new class to house the method's code.
2. Give it a constructor whose arguments are an exact copy of the method's parameters (preserve signatures); if the method needs instance data/methods from the original class, add a reference to that original object as the first constructor argument.
3. Declare one instance variable per constructor argument, same type, and assign it in the constructor.
4. Add an empty execution method (commonly `run()`).
5. Copy the old method's body into the execution method and compile — let the compiler point out every remaining reference to the original class's members.
6. Fix each error: qualify through the stored reference, or make the needed member public/add a getter on the original class.
7. Change the original method to construct the new class and delegate to it.
8. If you still can't instantiate the original class in tests, extract an interface (`references/techniques/extract-interface.md`) covering just the members the new class needs from it.

## Example sketch
```python
# Before: PdfRenderer.render() is 200 lines, all instance state
class PdfRenderer:
    def render(self, pages, theme): ...  # long method

# After: locals become instance vars on a method object
class RenderJob:
    def __init__(self, renderer: "PdfRenderer", pages, theme):
        self.renderer, self.pages, self.theme = renderer, pages, theme
    def run(self): ...  # old body, now testable in isolation

class PdfRenderer:
    def render(self, pages, theme):
        RenderJob(self, pages, theme).run()
```

## Pitfalls
- You'll expose previously private members as public to satisfy the compiler — expect an uncomfortable intermediate state; that's normal, not the end state.
- The interim design (concrete class + interface only consumed by the method object it spawned) looks odd on purpose — revisit it once tests exist and behavior can move further.

## Modern notes
- Most IDEs offer an "Extract Class" or "introduce parameter object" refactor that automates steps 1-4.
- Functional codebases: extract into a standalone function taking a plain params object instead of a class — same benefit, no class ceremony.

## Related
`references/techniques/expose-static-method.md`, `references/techniques/extract-interface.md`, `references/techniques/extract-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Break Out Method Object")
