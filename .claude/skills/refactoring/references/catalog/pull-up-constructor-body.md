# Pull Up Constructor Body

**Aliases:** none
**Inverse:** none
**Source:** chapter 12, book images: picture_003

## When
- Subclass constructors share common initialization logic. Constructors aren't ordinary methods (special rules about order of operations, `super()` requirements), so the normal Extract Function + Pull Up Method combo needs a variant approach.
- If this starts getting messy (e.g., the common code can't cleanly move to the top of the constructor), reach for Replace Constructor with Factory Function instead.

## Mechanics
1. Define a superclass constructor if one doesn't exist yet; make sure subclass constructors call it via `super()`.
2. Use Slide Statements to move common statements so they sit immediately after the `super()` call.
3. Remove the common code from each subclass and place it in the superclass constructor, passing along any referenced constructor parameters through the `super()` call.
4. Test.
5. If some common code can't move to the very start of the constructor (e.g., it depends on subclass-only state set later), use Extract Function followed by Pull Up Method instead.

## Sketch
![Sketch](../images/pull-up-constructor-body-sketch.png)

**Image read notes:** A superclass "constructor" oval on top has a highlighted cyan bar (the common code); two subclass "constructor" ovals below it each show their own black bar (subclass-specific code); pink arrows show the common fragment moving up out of the subclasses into the shared superclass constructor.

## Example
Before:

```javascript
class Employee extends Party {
  constructor(name, id, monthlyCost) {
    super();
    this._id = id; this._name = name; this._monthlyCost = monthlyCost;
  }
}
class Department extends Party {
  constructor(name, staff) {
    super();
    this._name = name; this._staff = staff;
  }
}
```

After sliding the shared `name` assignment next to `super()` and pulling it up:

```javascript
class Party {
  constructor(name) { this._name = name; }
}
class Employee extends Party {
  constructor(name, id, monthlyCost) {
    super(name);
    this._id = id; this._monthlyCost = monthlyCost;
  }
}
```

When common behavior must run *after* subclass-specific fields are set (e.g., a check on a subclass field before an action), Extract Function the common tail into a method and Pull Up Method it:

```javascript
class Manager extends Employee {
  constructor(name, grade) {
    super(name);
    this._grade = grade;
    this.finishConstruction();
  }
}
// pulled up to Employee:
finishConstruction() { if (this.isPrivileged) this.assignCar(); }
```

## Pitfalls
- Constructors have special ordering constraints (`super()` first) — don't try to pull up code that must run before or interleaved with subclass-specific initialization without first isolating it via Extract Function.
- If the mechanics feel awkward or fragile, that's the signal to switch to Replace Constructor with Factory Function rather than forcing it.
