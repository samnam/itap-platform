# Push Down Method

**Aliases:** none
**Inverse:** Pull Up Method
**Source:** chapter 12, book images: picture_004

## When
- A method on the superclass is only relevant to one subclass (or a small subset of subclasses) — moving it down to just those subclasses makes that scoping explicit.
- Only safe when the caller already knows it's working with the specific subclass. If callers can't know that, use Replace Conditional with Polymorphism instead, with placebo/default behavior kept on the superclass.

## Mechanics
1. Copy the method into every subclass that needs it.
2. Remove the method from the superclass.
3. Test.
4. Remove the method from any subclass that doesn't actually need it.
5. Test.

## Sketch
![Sketch](../images/push-down-method-sketch.png)

**Image read notes:** Same superclass/subclass boxes as Pull Up Method, but the pink arrow now points downward, carrying a cyan oval (method) from the superclass down into the subclass — the inverse direction of Pull Up Method's sketch.

## Example
A method like `assignCar()` or a specialty calculation that only `Manager` (not other `Employee` subclasses) needs: copy it onto `Manager`, delete it from `Employee`, test, then confirm no other subclass still needs a copy.

## Pitfalls
- Don't push down a method that some caller invokes polymorphically without knowing the concrete subclass — that caller would break. Use Replace Conditional with Polymorphism with a superclass default instead in that case.
