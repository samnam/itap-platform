# Push Down Field

**Aliases:** none
**Inverse:** Pull Up Field
**Source:** chapter 12, book images: picture_005

## When
- A field on the superclass is only actually used by one subclass (or a small subset) — move it down to just those subclasses to make that clear.

## Mechanics
1. Declare the field in every subclass that needs it.
2. Remove the field from the superclass.
3. Test.
4. Remove the field from any subclass that doesn't actually need it.
5. Test.

## Sketch
![Sketch](../images/push-down-field-sketch.png)

**Image read notes:** Same superclass/subclass layout as Push Down Method, but the element moving downward via the pink arrow is a small cyan square (a field icon) rather than an oval — depicting a superclass field being relocated down into the specific subclass(es) that actually use it.

## Example
A field like a sales quota that's only meaningful for a `Salesman` subclass, currently declared on the shared `Employee` superclass: declare it on `Salesman`, remove it from `Employee`, test, and remove it from any other subclass that doesn't need it.

## Pitfalls
- Push down a field only after confirming (not assuming) that no other subclass touches it — check all usages first.
