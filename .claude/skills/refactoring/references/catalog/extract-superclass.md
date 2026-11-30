# Extract Superclass

**Aliases:** none
**Inverse:** none (alternative: Extract Class, followed later by Replace Superclass with Delegate if needed)
**Source:** chapter 12, book images: picture_008

## When
- Two classes are doing similar things and you want to make the commonality explicit by pulling shared data and behavior into a new shared superclass.
- Choice point: Extract Superclass (inheritance) vs. Extract Class (delegation) unify duplicate behavior differently. Extract Superclass is often the simpler first move — you can always follow up later with Replace Superclass with Delegate if inheritance turns out to be the wrong fit.

## Mechanics
1. Create an empty superclass; make the original classes extend it (adjust constructors with Change Function Declaration if needed).
2. Test.
3. One by one, use Pull Up Constructor Body, Pull Up Method, and Pull Up Field to move common elements into the superclass.
4. Examine what's left on each subclass for further common parts; if found, Extract Function then Pull Up Method.
5. Check clients of the original classes; consider adjusting them to use the new superclass interface where appropriate.

## Sketch
![Sketch](../images/extract-superclass-sketch.png)

**Image read notes:** A new cyan superclass box on top with a shared diamond marker; two black subclass boxes below it (one with a square marker, one with a triangle marker) each send a pink arrow up into that shared diamond — depicting each subclass's distinct-but-related feature converging into one common element newly homed on the superclass.

## Example
Before:

```javascript
class Employee {
  constructor(name, id, monthlyCost) { this._id = id; this._name = name; this._monthlyCost = monthlyCost; }
  get annualCost() { return this.monthlyCost * 12; }
}
class Department {
  constructor(name, staff) { this._name = name; this._staff = staff; }
  get totalAnnualCost() { return this.totalMonthlyCost * 12; }
}
```

After creating `Party` and pulling up name, then unifying and pulling up the annual-cost calculation:

```javascript
class Party {
  constructor(name) { this._name = name; }
  get name() { return this._name; }
  get annualCost() { return this.monthlyCost * 12; }
}
class Employee extends Party { /* monthlyCost getter stays here */ }
class Department extends Party { /* monthlyCost getter (renamed from totalMonthlyCost) stays here */ }
```

## Pitfalls
- Before pulling up two similarly-named methods, verify their underlying dependencies (e.g. `monthlyCost` vs `totalMonthlyCost`) represent the *same intent* — rename to match only if so, via Change Function Declaration, before attempting Pull Up Method.
- Start with data (constructor/fields), not behavior — pulling up fields first via the constructor tends to make the subsequent method pull-ups straightforward.
