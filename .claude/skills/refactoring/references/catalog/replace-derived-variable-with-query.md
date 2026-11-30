# Replace Derived Variable with Query

**Aliases:** none
**Inverse:** none (related: Split Variable is often a prerequisite)
**Source:** chapter 9, book images: picture_003

## When
- A mutable variable's value could just as easily be calculated on demand from other data.
- Removing it shrinks the scope of mutable data and removes a place where the variable and its source can get out of sync.
- Exception: if the source data is immutable (or the derived structure is transient), keeping a precomputed/transformed value is fine — no need to force everything to be a live calculation.

## Mechanics
1. Identify all update points for the variable. If necessary, use Split Variable first so each update point has a single responsibility.
2. Create a function that calculates the variable's value.
3. Use Introduce Assertion to assert the variable equals the calculated value everywhere the variable is read. (Use Encapsulate Variable first if there's no natural home for the assertion.)
4. Test.
5. Replace each reader of the variable with a call to the new function.
6. Test.
7. Apply Remove Dead Code to the variable's declaration and its update statements.

## Sketch
![Sketch](../images/replace-derived-variable-with-query-sketch.png)

**Image read notes:** A black box (the stored/cached field) is connected by a dashed gray arrow to a gray box (the update logic), which reads from a stack of source data lines; a pink arrow and a cyan oval-to-line connection show a calculated query reading the same source lines directly — depicting the field being superseded by a live calculation over the same source.

## Example
Before:

```javascript
get production() { return this._production; }
applyAdjustment(anAdjustment) {
  this._adjustments.push(anAdjustment);
  this._production += anAdjustment.amount;
}
```

Add the assertion-guarded query, then swap and inline:

```javascript
get production() {
  return this._adjustments.reduce((sum, a) => sum + a.amount, 0);
}
applyAdjustment(anAdjustment) {
  this._adjustments.push(anAdjustment);
}
```

If there's more than one source contributing to the accumulator (e.g., an initial value plus adjustments), Split Variable first into `_initialProduction` and `_productionAccumulator` so the assertion has a fair comparison before collapsing to a query.

## Pitfalls
- Don't skip the assertion step — it's how you test the hypothesis that the calculation truly matches the stored value before committing to the change.
- If there's more than one contributing source, the naive assertion will fail; split the variable first to isolate each source's contribution.
