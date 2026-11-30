# Move Field

**Aliases:** none
**Inverse:** none (apply Move Field again, in reverse, to undo)
**Source:** chapter 8, book images: picture_002

## When
- You always need to pass a field from record A alongside record B whenever you call a function — that pairing signals the field belongs on B.
- A change to one record forces a field on another record to change too, or you find yourself updating the same field in multiple structures — move it to the one place that needs updating.
- Easiest with classes/objects, since accessors already encapsulate the field — clients of the accessors keep working while the storage moves underneath them. With bare records, do `Encapsulate Record` first, or expect a trickier change.

## Mechanics
1. Ensure the source field is encapsulated (accessed only through accessor methods, not directly). Use `Encapsulate Variable` first if not.
2. Test.
3. Create a field (and accessors) for it in the target object.
4. Run static checks.
5. Ensure there's a reference from the source object to the target object — reuse an existing field/method, add a cheap accessor for it, or (temporarily, if needed) add a new field to the source to hold the target.
6. Adjust the source's accessors to read/write the target field instead of the source field. If the target is shared across several source objects, first make the setter update both fields, add `Introduce Assertion` to catch inconsistent updates, confirm all is well, then finish switching the accessors over.
7. Test.
8. Remove the now-unused source field.
9. Test.

## Sketch
![Sketch](../images/move-field-sketch.png)

**Image read notes:** Two side-by-side record/class boxes, each split into a header row and a body. A pink arrow curves from a field slot in the left box's body to a small highlighted (cyan) rectangle in the right box's body — a field is relocated from one record to another.

## Example
Moving `discountRate` from `Customer` to `CustomerContract`:

```javascript
// before
class Customer {
  constructor(name, discountRate) {
    this._name = name;
    this._discountRate = discountRate;
    this._contract = new CustomerContract(dateToday());
  }
  get discountRate() { return this._discountRate; }
  becomePreferred() { this._discountRate += 0.03; }
  applyDiscount(amount) { return amount.subtract(amount.multiply(this._discountRate)); }
}
class CustomerContract {
  constructor(startDate) { this._startDate = startDate; }
}
```

After encapsulating access, adding the field/accessors on the contract, sliding the setter call after contract creation (needed here because the contract must exist before it can be assigned to), and redirecting the accessors:

```javascript
class Customer {
  constructor(name, discountRate) {
    this._name = name;
    this._setDiscountRate(discountRate);
    this._contract = new CustomerContract(dateToday());
  }
  get discountRate() { return this._contract.discountRate; }
  _setDiscountRate(aNumber) { this._contract.discountRate = aNumber; }
  becomePreferred() { this._setDiscountRate(this.discountRate + 0.03); }
  applyDiscount(amount) { return amount.subtract(amount.multiply(this.discountRate)); }
}
class CustomerContract {
  constructor(startDate, discountRate) {
    this._startDate = startDate;
    this._discountRate = discountRate;
  }
  get discountRate() { return this._discountRate; }
  set discountRate(arg) { this._discountRate = arg; }
}
```

## Pitfalls
- Moving a field to a shared object (e.g. from `Account` to `AccountType`) can change behavior if not all source objects currently agree on the value — verify (or assert, or log) that they match before finishing the move.
- On bare records without accessors, every read/write site needs manual updating; consider `Encapsulate Record` before attempting the move.
- Constructor-ordering bugs are common: if the target object doesn't exist yet when the source tries to delegate to it, use `Slide Statements` to fix the ordering rather than reverting the whole move.
