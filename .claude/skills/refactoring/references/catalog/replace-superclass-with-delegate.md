# Replace Superclass with Delegate

**Aliases:** formerly Replace Inheritance with Delegation
**Inverse:** none
**Source:** chapter 12, book images: picture_011

## When
- Not every method of the superclass makes sense on the subclass (classic mis-inheritance example: a stack subclassing a list gets all of the list's operations, most of which don't belong on a stack's interface).
- The **type–instance homonym** trap: something that looks like reuse actually models two different concepts (e.g., a "car model" class reused as a "physical car" by bolting on VIN/manufacturing-date fields) — same fix applies.
- Even when the subclass *is* a reasonable model, the sub/superclass relationship is tightly coupled — the subclass can break from superclass changes it doesn't control. Replacing with delegation makes the boundary explicit and only exposes the methods that genuinely apply.
- Fowler's guidance: default to inheritance first (it's simple and works most of the time); reach for this refactoring once it starts "rubbing badly" — don't preemptively avoid inheritance everywhere.

## Mechanics
1. Create a field in the subclass referring to a superclass-typed object; initialize it to a new instance.
2. For each element of the superclass that's used, create a forwarding function in the subclass that forwards to the delegate reference. Test after forwarding each consistent group (e.g., get/set pairs can only be tested together, once both exist).
3. Once every superclass element used by the subclass has a forwarder, remove the inheritance link.

## Sketch
![Sketch](../images/replace-superclass-with-delegate-sketch.png)

**Image read notes:** A grey superclass box (with an oval marker) sits above a black subclass box (also with an oval), joined by an inheritance triangle; a pink arrow leads from the subclass's oval to a new cyan delegate box on the right, which is linked back to the superclass shape via a dashed cyan arrow — depicting the subclass switching from inheriting the superclass to holding and forwarding to an instance of it.

## Example
Before:

```javascript
class Scroll extends CatalogItem {
  constructor(id, title, tags, dateLastCleaned) {
    super(id, title, tags);
    this._lastCleaned = dateLastCleaned;
  }
}
```

After introducing the delegate, forwarding, and dropping the inheritance link:

```javascript
class Scroll {
  constructor(id, title, tags, dateLastCleaned) {
    this._catalogItem = new CatalogItem(id, title, tags);
    this._lastCleaned = dateLastCleaned;
  }
  get id()    { return this._catalogItem.id; }
  get title() { return this._catalogItem.title; }
  hasTag(aString) { return this._catalogItem.hasTag(aString); }
}
```

If the delegate should actually be *shared* across multiple hosts (e.g., several physical scrolls referring to one catalog entry), follow up with Change Value to Reference — this typically also requires splitting apart any ID field that was ambiguously shared between the host and the delegate before it's safe to treat the delegate as a shared reference.

## Pitfalls
- Writing a forwarding function for every superclass member you actually use is tedious but "too simple to get wrong" — don't skip testing get/set pairs together where they're coupled.
- Watch for fields that were implicitly shared between the (former) super- and subclass, like an ID — untangling which object should now own that field (split vs. move) is a separate step that must happen before further changes like Change Value to Reference.
