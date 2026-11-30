# Encapsulate Variable

**Aliases:** formerly Self-Encapsulate Field, formerly Encapsulate Field
**Inverse:** none
**Source:** chapter 6, book images: picture_006

## When
- Data has a scope wide enough that moving or reorganizing it directly would mean touching every reference at once (e.g. a global or a public field) — route all access through functions first, turning the hard problem of moving data into the easier problem of moving functions.
- You want a place to hook in validation or other logic whenever the data is read or updated.
- Any public field on an object — encapsulate it (often called Encapsulate Field) to reduce its visibility. Prefer this over self-encapsulating fields used only internally in a class; if a class is big enough to need that, it needs splitting instead.
- Skip (or care less) for immutable data — there's no update to guard, and you can safely copy the value instead of rerouting every reference to a moved one.

## Mechanics
1. Create encapsulating functions to read and update the variable.
2. Run static checks.
3. For each reference to the variable, replace it with a call to the appropriate encapsulating function. Test after each replacement.
4. Restrict the variable's visibility (e.g. move the variable and its accessors into their own module, exporting only the accessors).
5. Test.
6. If the variable's value is a record, consider Encapsulate Record next.

If visibility genuinely can't be restricted, renaming the variable to something deliberately awkward and retesting can flush out any references you missed — it won't stop future direct access, but it exposes current stragglers.

## Sketch
![Sketch](../images/encapsulate-variable-sketch.png)

**Image read notes:** Client code (a stack of horizontal lines) originally reaches the variable's box directly via a grey arrow; a pink arrow reroutes that path down through an oval — the new accessor function — before a cyan arrow completes the connection into the box. Direct access to the data is redirected through a function instead.

## Example
```javascript
// before
let defaultOwner = {firstName: "Martin", lastName: "Fowler"};
spaceship.owner = defaultOwner;
defaultOwner = {firstName: "Rebecca", lastName: "Parsons"};

// after encapsulating and restricting visibility (defaultOwner.js)
let defaultOwnerData = {firstName: "Martin", lastName: "Fowler"};
export function defaultOwner()       { return defaultOwnerData; }
export function setDefaultOwner(arg) { defaultOwnerData = arg; }

// callers
spaceship.owner = defaultOwner();
setDefaultOwner({firstName: "Rebecca", lastName: "Parsons"});
```

## Pitfalls
- Basic encapsulation only guards *reassignment* of the reference, not mutation of the structure it points to. If callers can still reach in and mutate shared internals, have the getter return a copy, or wrap the value in a class (see Encapsulate Record) to block direct field writes.
- Copying/wrapping on read (or write) only protects one level deep in the record structure — nested objects still need their own encapsulation.
- Avoid the "overloaded getter/setter" convention (same name, differentiated by whether an argument is passed) — keep a distinct `get`/`set` pair, or drop only the `get` prefix if that fits your style.
