# Remove Setting Method

**Aliases:** none
**Inverse:** none
**Source:** chapter 11, book images: picture_007

## When
- A field should never change once the object is constructed, but a setter still exists for it — often because the only real caller of the setter is the constructor itself, or because objects are built via a creation script (constructor followed by a sequence of setter calls) that should be considered finished once done.
- Removing the setter documents the immutability intent and closes off the possibility of later mutation.

## Mechanics
1. If the value isn't already supplied to the constructor, use Change Function Declaration to add it there, and call the setter from inside the constructor. (To remove several setters at once, add all their values to the constructor together first — simplifies the later steps.)
2. Remove each call to the setter outside the constructor, replacing object creation with the new constructor form instead. Test after each. (If a caller can't be converted to constructing a new object — e.g., it's mutating a shared reference — abandon the refactoring for that field.)
3. Apply Inline Function to the setting method; make the field immutable if the language supports it.
4. Test.

## Sketch
![Sketch](../images/remove-setting-method-sketch.png)

**Image read notes:** A box (the object) with two small oval markers (its setters) feeding arrows into the box; one oval has a pink arrow leading away to an X mark — depicting one setter being cut off/removed while the object's data still gets set another way (via the constructor).

## Example
Before:

```javascript
const martin = new Person();
martin.name = "martin";
martin.id = "1234";
```

After removing the `id` setter (name may still legitimately change later, so it keeps its setter):

```javascript
class Person {
  constructor(id) { this._id = id; }
  get name()    { return this._name; }
  set name(arg) { this._name = arg; }
  get id()      { return this._id; }
}
const martin = new Person("1234");
martin.name = "martin";
```

## Pitfalls
- If you can't replace a setter call by constructing a fresh object (because the caller genuinely needs to mutate a shared reference in place), stop — this refactoring isn't applicable there.
- Removing several setters at once is easier if you add all their constructor parameters in one step rather than one at a time.
