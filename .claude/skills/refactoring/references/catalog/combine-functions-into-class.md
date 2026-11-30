# Combine Functions into Class

**Aliases:** none
**Inverse:** none (alternative approach: [Combine Functions into Transform](combine-functions-into-transform.md))
**Source:** chapter 6, book images: picture_009

## When
- Several functions operate closely on the same common data, usually passed around between them as shared arguments — group them, and the data, into a class.
- Prefer this over Combine Functions into Transform when the source data can be mutated by clients and derived values need to stay consistent with it (a class recomputes on demand; a transform bakes derived values into a snapshot).
- Prefer a class over a nested function grouping when you need to test the grouped functions independently, or need to expose more than one of them to collaborators.

## Mechanics
1. Apply Encapsulate Record to the common data record the functions share. (If that data isn't already grouped into a record, apply Introduce Parameter Object first to create one.)
2. Take each function that uses the common record and apply Move Function to move it into the new class — arguments that are now members can be dropped from its parameter list.
3. Extract any remaining logic that manipulates the data with Extract Function, then move it into the class too.

## Sketch
![Sketch](../images/combine-functions-into-class-sketch.png)

**Image read notes:** Two standalone calls, `f(■)` and `g(■)`, each arrow into a single box that now contains both `f()` and `g()` (cyan) alongside a small black square representing the shared data field — the loose functions and the data they operated on are consolidated inside one class.

## Example
Before — scattered calculations repeated across call sites, with one already extracted to a top-level function:

```javascript
const aReading = acquireReading();
const basicChargeAmount = calculateBaseCharge(aReading);
function calculateBaseCharge(aReading) {
  return baseRate(aReading.month, aReading.year) * aReading.quantity;
}
```

After — encapsulate the record into a class, then move the derivations onto it as methods:

```javascript
class Reading {
  constructor(data) {
    this._customer = data.customer;
    this._quantity = data.quantity;
    this._month = data.month;
    this._year = data.year;
  }
  get customer() { return this._customer; }
  get quantity() { return this._quantity; }
  get month()    { return this._month; }
  get year()     { return this._year; }
  get baseCharge()    { return baseRate(this.month, this.year) * this.quantity; }
  get taxableCharge()  { return Math.max(0, this.baseCharge - taxThreshold(this.year)); }
}

const aReading = new Reading(acquireReading());
const basicChargeAmount = aReading.baseCharge;
```

## Pitfalls
- Top-level helper functions like `calculateBaseCharge` are easy for readers to miss; moving them onto the class they operate on makes them discoverable through the object itself.
- Naming a derived getter the same way you'd name a stored field (no `calculate`/`get` prefix) hides whether it's computed or stored — that's intentional (the Uniform Access Principle), not an oversight.
- If the underlying data is read-only in practice, Combine Functions into Transform is usually the simpler alternative — reach for a class specifically because mutation is expected.
