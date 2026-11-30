# Pull Up Field

**Aliases:** none
**Inverse:** Push Down Field
**Source:** chapter 12, book images: picture_002

## When
- Subclasses (developed independently, or merged via refactoring) duplicate a field that's used the same way in each — even if the names currently differ.
- Pulling it up removes the duplicate declaration and unlocks moving field-using behavior up to the superclass too.
- In dynamic languages without declared fields, pulling up a field is really just a side effect of doing Pull Up Constructor Body.

## Mechanics
1. Inspect all users of the candidate field to confirm it's used the same way in each subclass.
2. If the fields have different names, apply Rename Field to give them a common name.
3. Create the new field on the superclass (accessible to subclasses — e.g., `protected` in languages that support it).
4. Delete the field from each subclass.
5. Test.

## Sketch
![Sketch](../images/pull-up-field-sketch.png)

**Image read notes:** Same superclass/subclass/inheritance-triangle layout as Pull Up Method, but the moved element is a small cyan square (a data field icon) rather than an oval — depicting a duplicated field being consolidated up into the superclass instead of a method.

## Example
Two subclasses each independently declare, say, `this._monthlyCost = ...` for the same conceptual purpose. After Rename Field (if needed) to align names, declare it once on the shared superclass and remove it from each subclass — subsequent behavior that reads the field (e.g., `annualCost`) can then also move up via Pull Up Method.

## Pitfalls
- Verify actual *usage*, not just naming, before pulling up — two fields with the same name but different semantics shouldn't be merged.
- In languages with no explicit field declarations, this refactoring is usually done together with (or as a consequence of) Pull Up Constructor Body rather than as a standalone step.
