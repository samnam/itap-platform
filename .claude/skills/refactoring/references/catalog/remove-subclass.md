# Remove Subclass

**Aliases:** formerly Replace Subclass with Fields
**Inverse:** Replace Type Code with Subclasses
**Source:** chapter 12, book images: picture_007

## When
- A subclass has shrunk to the point where it does too little (e.g., overrides one trivial getter) to be worth the understanding cost of a separate class in the hierarchy.
- Commonly happens after features anticipated for that subclass never got built, or got built elsewhere without needing it.

## Mechanics
1. Apply Replace Constructor with Factory Function on the subclass constructor(s).
2. If clients decide which subclass to build based on a data field, move that decision logic into a superclass-level factory method.
3. If any code tests against the subclass's type (e.g. `instanceof`), Extract Function the type test and Move Function it onto the superclass. Test after each change.
4. Create a field on the superclass to represent the distinction the subclass used to encode.
5. Change methods that referred to the subclass to use the new field instead.
6. Delete the subclass.
7. Test.

Often applied to a whole group of subclasses at once: encapsulate all of them first (factory + moved type tests), then fold each one into the superclass individually.

## Sketch
![Sketch](../images/remove-subclass-sketch.png)

**Image read notes:** A black (solid) superclass box on top with a faded gray subclass box below it, joined by an inheritance triangle; a pink arrow leads away from the subclass to an X mark — depicting the subclass being encapsulated and then deleted once its distinguishing behavior has moved into a field on the superclass.

## Example
Before:

```javascript
class Male extends Person { get genderCode() { return "M"; } }
class Female extends Person { get genderCode() { return "F"; } }
const numberOfMales = people.filter(p => p instanceof Male).length;
```

After encapsulating creation and type tests, then folding into a field:

```javascript
class Person {
  constructor(name, genderCode) { this._name = name; this._genderCode = genderCode || "X"; }
  get genderCode() { return this._genderCode; }
  get isMale() { return "M" === this._genderCode; }
}
function createPerson(aRecord) {
  switch (aRecord.gender) {
    case 'M': return new Person(aRecord.name, "M");
    case 'F': return new Person(aRecord.name, "F");
    default:  return new Person(aRecord.name, "X");
  }
}
const numberOfMales = people.filter(p => p.isMale).length;
```

## Pitfalls
- Before deleting a subclass, check whether any subclass-specific behavior in *client* code should actually be moved into the class first, rather than just discarded.
- If the resulting field values are asymmetric (e.g., only some genders get an explicit code, others fall through a default), consider making the encoding symmetric — it reads oddly otherwise and invites confusion later.
