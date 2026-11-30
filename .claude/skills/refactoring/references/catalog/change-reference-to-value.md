# Change Reference to Value

**Aliases:** none
**Inverse:** Change Value to Reference
**Source:** chapter 9, book images: picture_004

## When
- A nested/inner object is treated as a reference (updated in place) but would be simpler reasoned about as an immutable Value Object.
- Value objects are easier to reason about, safe to pass around and replicate, and especially useful in distributed/concurrent systems.
- Do **not** do this if several objects must share the inner object such that a change to one must be visible to all collaborators — that requires a true shared reference.

## Mechanics
1. Check that the candidate class is immutable, or can be made immutable.
2. For each setter, apply Remove Setting Method.
3. Provide a value-based equality method using the fields of the value object (and, in most languages, a matching hashcode override).

## Sketch
![Sketch](../images/change-reference-to-value-sketch.png)

**Image read notes:** Two black squares (host objects) each point via gray arrows into a shared small icon box (the inner object), with pink curved arrows looping back from that shared box to each square — depicting multiple owners mutating one shared reference object, the situation this refactoring moves away from.

## Example
Before, `TelephoneNumber` is mutated through the parent's setters:

```javascript
class Person {
  constructor() { this._telephoneNumber = new TelephoneNumber(); }
  get officeAreaCode() { return this._telephoneNumber.areaCode; }
  set officeAreaCode(arg) { this._telephoneNumber.areaCode = arg; }
}
```

Make `TelephoneNumber` immutable (Remove Setting Method turns each setter into a reassignment via the constructor), then add value equality:

```javascript
class Person {
  set officeAreaCode(arg) {
    this._telephoneNumber = new TelephoneNumber(arg, this.officeNumber);
  }
}

class TelephoneNumber {
  constructor(areaCode, number) { this._areaCode = areaCode; this._number = number; }
  equals(other) {
    if (!(other instanceof TelephoneNumber)) return false;
    return this.areaCode === other.areaCode && this.number === other.number;
  }
}
```

## Pitfalls
- JavaScript has no built-in value equality — you must hand-write `equals` (and, in languages with hashing collections, a matching hashcode override).
- Test equality with two independently constructed instances, not the same instance compared to itself.
