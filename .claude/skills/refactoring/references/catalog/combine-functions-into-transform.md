# Combine Functions into Transform

**Aliases:** none
**Inverse:** none (alternative approach: [Combine Functions into Class](combine-functions-into-class.md))
**Source:** chapter 6, book images: picture_010

## When
- The same derived values get recalculated in several places from one source record — bring every derivation together into a single transform function so there's one place to find and update them.
- Best suited to read-only/immutable source data, or data only ever used in a read-only context (e.g. rendering a page) — a transform bakes derived fields into its output record, so it goes stale if the source is mutated afterward.
- Prefer Combine Functions into Class instead if the source data does get updated in place elsewhere in the code.

## Mechanics
1. Create a transformation function that takes the record and returns a (deep) copy of it, unchanged so far. Consider a test asserting the original record is left untouched.
2. Pick one derivation, move its logic into the transform to set a new field on the result, and update the client code to read that field instead. Use Extract Function first if the logic is complex.
3. Test.
4. Repeat for each remaining derivation.

## Sketch
![Sketch](../images/combine-functions-into-transform-sketch.png)

**Image read notes:** Two separate derivations, `f(■)→▲` and `g(■)→◆`, both feed into one cyan transform function `e() { }`, which emits a single box holding the original square alongside both derived shapes — one enrichment step now produces every derived value together.

## Example
Before — the same derivation duplicated (or scattered as a stray top-level function) across call sites:

```javascript
const aReading = acquireReading();
const baseCharge = baseRate(aReading.month, aReading.year) * aReading.quantity;
const taxableCharge = Math.max(0, baseCharge - taxThreshold(aReading.year));
```

After — one transform produces every derived field, and a test guards against mutating the input:

```javascript
function enrichReading(original) {
  const result = _.cloneDeep(original);
  result.baseCharge = baseRate(result.month, result.year) * result.quantity;
  result.taxableCharge = Math.max(0, result.baseCharge - taxThreshold(result.year));
  return result;
}

it('check reading unchanged', function() {
  const baseReading = {customer: "ivan", quantity: 15, month: 5, year: 2017};
  const oracle = _.cloneDeep(baseReading);
  enrichReading(baseReading);
  assert.deepEqual(baseReading, oracle);
});

const aReading = enrichReading(acquireReading());
const baseCharge = aReading.baseCharge;
const taxableCharge = aReading.taxableCharge;
```

## Pitfalls
- Mutating the accumulating `result` object inside the transform is fine (and expected) even if you otherwise favor immutability — just never mutate the original input.
- If a client changes a raw field (e.g. `quantity`) on the enriched record after the fact, the derived fields silently go stale — that inconsistency risk is the signal to switch to Combine Functions into Class instead.
- Name the function `enrich...` when it returns "the same thing plus more fields"; reserve `transform...` for when the output is conceptually a different thing.
