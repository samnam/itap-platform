# Extract Class

**Aliases:** none
**Inverse:** Inline Class
**Source:** chapter 7, book images: picture_005

## When
- A class has grown too many methods and too much data to understand easily — it accreted responsibilities one small addition at a time until it stopped being a crisp abstraction.
- A subset of the data and a subset of the methods clearly go together, or a subset of fields tends to change together / depend heavily on each other.
- Test: imagine removing one field or method — if a specific cluster of other fields/methods would become nonsense without it, that cluster is a candidate to split off.
- Subtyping is a related signal: if only some features of a class need to vary by subtype while others don't, that's often a sign the varying part belongs in its own extracted class.

## Mechanics
1. Decide how to split the class's responsibilities.
2. Create a new (child) class to hold the split-off responsibility. Rename the original (parent) class if its remaining responsibilities no longer match its old name.
3. Create an instance of the child class in the parent's constructor, and add a link from parent to child.
4. Apply Move Field for each field to relocate. Test after each move.
5. Apply Move Function to relocate methods to the child, starting with lower-level methods (callees before callers). Test after each move.
6. Review both classes' interfaces: drop methods that are no longer needed, rename to fit the new split.
7. Decide whether to expose the child class to outside callers; if so, consider Change Reference to Value on it.

## Sketch
![Sketch](../images/extract-class-sketch.png)

**Image read notes:** A box holding a square and a triangle marker sends pink arrows across to a second box that already holds a diamond and a hexagon marker — depicting a subset of an object's members (square, triangle) being pulled out and relocated into a new, separate class alongside data that belongs together.

## Example
Before, `Person` mixes identity data with telephone-number formatting logic:

```javascript
class Person {
  get name()    { return this._name; }
  set name(arg) { this._name = arg; }
  get telephoneNumber() { return `(${this.officeAreaCode}) ${this.officeNumber}`; }
  get officeAreaCode()    { return this._officeAreaCode; }
  set officeAreaCode(arg) { this._officeAreaCode = arg; }
  get officeNumber() { return this._officeNumber; }
  set officeNumber(arg) { this._officeNumber = arg; }
}
```

After extracting a `TelephoneNumber` class, moving fields/methods over, and renaming to drop the now-redundant "office" prefix:

```javascript
class TelephoneNumber {
  get areaCode()    { return this._areaCode; }
  set areaCode(arg) { this._areaCode = arg; }
  get number()    { return this._number; }
  set number(arg) { this._number = arg; }
  toString() { return `(${this.areaCode}) ${this.number}`; }
}

class Person {
  constructor() { this._telephoneNumber = new TelephoneNumber(); }
  get officeAreaCode()    { return this._telephoneNumber.areaCode; }
  set officeAreaCode(arg) { this._telephoneNumber.areaCode = arg; }
  get officeNumber()    { return this._telephoneNumber.number; }
  set officeNumber(arg) { this._telephoneNumber.number = arg; }
  get telephoneNumber() { return this._telephoneNumber.toString(); }
}
```

## Pitfalls
- Move fields before methods, and move lower-level (callee) methods before the higher-level ones that call them — moving in the wrong order creates awkward temporary cross-references and makes each step harder to test in isolation.
- Don't rush to expose the new class's constructor to outside callers before considering whether it should be a Value Object — apply Change Reference to Value first if instances will be compared/shared, as in the telephone-number example.
- If a field/method genuinely doesn't belong with either cluster, that's a sign the split boundary was drawn wrong — reconsider the grouping rather than forcing it into one side.
