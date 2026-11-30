# Replace Global Reference with Getter

**Purpose:** wrap an inline reference to a global or static-singleton accessor behind a protected getter, so a test subclass can override the getter to return a fake
**Enables:** both
**Safety:** safe — mechanical, compiler-checked rename-and-redirect

## Use when
- A class calls something like `Inventory.getInstance().lookup(x)` directly wherever it needs it, and you want a fake `Inventory` under test without redesigning the global away yet.

## Steps
1. Identify the global reference to replace.
2. Write a getter that returns it; make its visibility loose enough to override (`protected` in Java/C#).
3. Replace every inline reference to the global with a call to the getter.
4. Create a testing subclass that overrides the getter to return a fake. If the global's own class needs varying, loosen its constructor (e.g. `private` to `protected`) so it can be subclassed too, or apply `references/techniques/extract-interface.md` to it.

## Example sketch
```java
class ShoppingCart {
    void addItem(String sku) { items.add(getCatalog().lookup(sku)); }
    protected Catalog getCatalog() { return Catalog.getInstance(); }
}
class TestingShoppingCart extends ShoppingCart {
    Catalog fake = new FakeCatalog();
    protected Catalog getCatalog() { return fake; }
}
```

## Pitfalls
- This only removes the dependency from *this* class — the global itself still exists and still constrains every other caller.
- If the global's type also needs varying behavior, you'll likely need `references/techniques/extract-interface.md` on it in addition to this.

## Modern notes
- Equivalent to injecting the singleton via a constructor/property in DI-first code — once you've done this, consider replacing the singleton access pattern with real injection everywhere, not just in the getter.

## Related
`references/techniques/subclass-and-override-method.md`, `references/techniques/extract-interface.md`, `references/techniques/encapsulate-global-references.md`, `references/techniques/introduce-static-setter.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Replace Global Reference with Getter")
