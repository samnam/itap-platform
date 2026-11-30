# Change Function Declaration

**Aliases:** aka Rename Function (when only the name changes), aka Change Signature; formerly Rename Method, Add Parameter, Remove Parameter
**Inverse:** none (self-paired)
**Source:** chapter 6, book images: picture_005

## When
- A function's name doesn't communicate what it does, or its parameters don't fit how it's actually used (e.g. it depends on a whole object when it only needs one field, coupling it to that object's interface).
- Choose **simple mechanics** when you can change the declaration and update all callers in one go (few callers, decent tooling, not a polymorphic method).
- Choose **migration mechanics** when callers are numerous or awkward to reach, the method is polymorphic, it's a published API, or the change is more involved (e.g. replacing a parameter with one of its properties).
- Do a rename and a parameter change as two separate steps rather than one, even when using simple mechanics.

## Mechanics
### Simple
1. If removing a parameter, confirm it isn't referenced in the function body.
2. Change the declaration to the desired form.
3. Find every reference to the old declaration and update each to match.
4. Test.

### Migration (gradual)
1. If needed, refactor the function body first to make the next step easy.
2. Apply Extract Function to the whole body, creating the new declaration. Give it a temporary, easily-searched name if it would otherwise collide with the old one.
3. If the new function needs extra parameters, add them now using the simple mechanics above.
4. Test.
5. Apply Inline Function to the old function, one caller at a time, testing after each.
6. If a temporary name was used, apply Change Function Declaration again to give it the final name.
7. Test.

For a polymorphic method, add a forwarding method at each binding (just the superclass if they share one). For a published API you can't fully control, pause after step 2, deprecate the old function, and wait for clients to migrate before deleting it.

## Sketch
![Sketch](../images/change-function-declaration-sketch.png)

**Image read notes:** Two labels reading `f(x, y, z)` — one a call site (top), one the function's own declaration with a body `{ }` (bottom) — linked by pink arrows curving between them, with a cyan `g` positioned beside both. It depicts the pair that has to move together: whenever the declaration changes, every call site needs to be reconnected to match it.

## Example
Simple rename:

```javascript
// before
function circum(radius) { return 2 * Math.PI * radius; }

// after — change declaration, then update every caller
function circumference(radius) { return 2 * Math.PI * radius; }
```

Migration mechanics, adding a parameter to a method with many callers:

```javascript
// class Book — before
addReservation(customer) { this._reservations.push(customer); }

// step: extract with temporary name
addReservation(customer) { this.zz_addReservation(customer); }
zz_addReservation(customer) { this._reservations.push(customer); }

// step: add the parameter to the new declaration and its one call site
addReservation(customer) { this.zz_addReservation(customer, false); }
zz_addReservation(customer, isPriority) { this._reservations.push(customer); }

// then: inline the old function into callers one at a time (adding the real
// argument at each), and finally rename zz_addReservation back to addReservation
```

## Pitfalls
- Static typing plus a good IDE makes simple mechanics safe even for many callers; without it, searches for the old name will have false positives — lean on migration mechanics instead.
- While migrating a new parameter in a dynamically-typed language, add an assertion in the new function body checking the parameter is actually supplied — it catches callers you forgot to update.
- If simple mechanics go wrong partway through, revert to the last known-good state and redo the change with migration mechanics rather than pushing forward.
