# Replace Type Code with Subclasses

**Aliases:** subsumes Replace Type Code with State/Strategy, subsumes Extract Subclass
**Inverse:** Remove Subclass
**Source:** chapter 12, book images: picture_006

## When
- A type-code field (enum/symbol/string/number) drives conditional logic across several functions — subclasses let you use Replace Conditional with Polymorphism to eliminate the duplicated switch logic.
- Or: some fields/methods are only valid for particular type-code values (e.g., a sales quota only for `"salesman"`). A subclass makes that relationship explicit, versus ad hoc validation.
- Decide **direct** vs **indirect** inheritance up front: direct subclassing (of the class itself) is simpler but unavailable if you need inheritance for something else on that class, or if the type is mutable. If so, use Replace Primitive with Object on the type code first to create a separate type class, then subclass that.

## Mechanics
1. Self-encapsulate the type code field (Encapsulate Variable).
2. Pick one type code value; create a subclass for it; override the type-code getter to return that literal value.
3. Create selector logic mapping the type-code parameter to the new subclass. With direct inheritance, put this in a factory function (Replace Constructor with Factory Function); with indirect inheritance, it may stay in the constructor.
4. Test.
5. Repeat creating a subclass and extending the selector logic for each remaining type-code value. Test after each.
6. Remove the type-code field.
7. Test.
8. Use Push Down Method and Replace Conditional with Polymorphism on any methods that still consult the type-code accessors; once none remain, remove the accessors too.

## Sketch
![Sketch](../images/replace-type-code-with-subclasses-sketch.png)

**Image read notes:** A superclass box with a highlighted `type` field and an overridable method (oval); pink arrows fan out from the type field into three distinct subclass boxes (each with its own oval), with a cyan upward arrow showing the inheritance link back to the superclass — depicting a single type-code field being replaced by a family of subclasses, each hard-coding one value.

## Example
Direct inheritance:

```javascript
class Engineer extends Employee { get type() { return "engineer"; } }
class Salesman extends Employee { get type() { return "salesman"; } }
class Manager  extends Employee { get type() { return "manager"; } }

function createEmployee(name, type) {
  switch (type) {
    case "engineer": return new Engineer(name, type);
    case "salesman": return new Salesman(name, type);
    case "manager":  return new Manager(name, type);
    default: throw new Error(`Employee cannot be of type ${type}`);
  }
}
```

Indirect inheritance (when direct subclassing of `Employee` isn't available, e.g. it already varies along another axis, or the type must stay mutable): first Replace Primitive with Object on the type code to get an `EmployeeType` class, then subclass *that*:

```javascript
class EmployeeType {}
class Engineer extends EmployeeType { toString() { return "engineer"; } }
class Manager  extends EmployeeType { toString() { return "manager"; } }
class Salesman extends EmployeeType { toString() { return "salesman"; } }
```

## Pitfalls
- Test the subclass is actually being used, not silently ignored: temporarily corrupt a subclass override's return value and confirm the test fails, then fix it, before moving to the next case.
- Removing the type-code accessor entirely usually takes longer than removing the field — expect a lingering period where Push Down Method / Replace Conditional with Polymorphism chip away at remaining consumers before Remove Dead Code finishes the job.
