# Pull Up Method

**Aliases:** none
**Inverse:** Push Down Method
**Source:** chapter 12, book images: picture_001

## When
- Two (or more) subclasses have methods that do the same thing — classic copy-paste duplication risk, where a fix to one copy might not reach the other.
- Often arrives after Parameterize Function has been applied separately to each subclass method, making them end up essentially identical.
- If method bodies refer to features that exist on the subclass but not the superclass, first Pull Up Field (and Pull Up Method for any helper methods) so the referenced elements are available from the superclass.
- If the methods have similar overall flow but differ in details, consider Form Template Method instead of a straight pull-up.

## Mechanics
1. Inspect the candidate methods to ensure they are identical (if they do the same thing but aren't identical, refactor until their bodies match).
2. Check that every method/field reference inside the body refers to something reachable from the superclass.
3. If the methods have different signatures, use Change Function Declaration to unify them to the signature you want on the superclass.
4. Create a new method on the superclass; copy one method's body into it.
5. Run static checks.
6. Delete one subclass method.
7. Test.
8. Keep deleting subclass methods, one at a time, until all copies are gone.

## Sketch
![Sketch](../images/pull-up-method-sketch.png)

**Image read notes:** A superclass box on top and a subclass box below it, joined by an inheritance triangle; a pink arrow carries a cyan oval (representing a method) upward from the subclass into the superclass — depicting duplicated subclass behavior being consolidated into one superclass method.

## Example
Before:

```javascript
// class Employee extends Party
get annualCost() { return this.monthlyCost * 12; }
// class Department extends Party
get totalAnnualCost() { return this.monthlyCost * 12; }
```

After unifying the name and pulling up:

```javascript
// class Party
get annualCost() { return this.monthlyCost * 12; }
```

If `monthlyCost` isn't defined on the superclass (dynamic language relies on subclasses providing it), add a trap method to signal the expectation:

```javascript
// class Party
get monthlyCost() { throw new SubclassResponsibilityError(); }
```

## Pitfalls
- In a static language, a compile step catches missing-reference mistakes; in a dynamic language it won't, so remove and test each subclass copy individually rather than deleting both at once.
- Even when it "just works" dynamically, add a subclass-responsibility trap method if the superclass method depends on something only subclasses currently supply — it documents the contract for future subclasses.
