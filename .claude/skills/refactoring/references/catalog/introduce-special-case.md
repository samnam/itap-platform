# Introduce Special Case

**Aliases:** formerly Introduce Null Object (Null Object is a special case of Special Case)
**Inverse:** none
**Source:** chapter 10, book images: picture_005

## When
- Many places in the codebase check a data structure for a specific sentinel value (often `null`, or a string like `"unknown"`) and then, in most cases, do the same thing in response.
- Bringing that common reaction into one place removes widespread duplicate special-case handling.
- Special case can be a literal object (read-only data), a full class (needs behavior, or the value is mutable/updatable elsewhere), or introduced via a transform step over a plain record.

## Mechanics
Start with a container that has a property under test against a special-case value.
1. Add a special-case check property (e.g., `isUnknown`) to the real subject, returning `false`.
2. Create a special-case object with only that check property, returning `true`.
3. Apply Extract Function to the special-case comparison code; make all clients use the new function instead of comparing directly.
4. Introduce the new special-case object into the code — return it from a function, or apply a transform.
5. Change the comparison function's body to use the special-case check property.
6. Test.
7. Use Combine Functions into Class (or Combine Functions into Transform) to move all the common special-case behavior onto the new element — often as a literal record, since it usually returns fixed values.
8. Use Inline Function on the comparison function wherever it's still needed (i.e., where some client still needs to branch specially).

## Sketch
![Sketch](../images/introduce-special-case-sketch.png)

**Image read notes:** A decision diamond `p?` with an N branch going to a plain function `f()` returning a normal value, and a Y (pink) branch instead routing through the special case's own `f()` that directly yields a fixed marker value — depicting client code that used to branch on the sentinel now uniformly calling the same method regardless of which object it holds.

## Example
Before, four call sites each check for the sentinel string `"unknown"`:

```javascript
if (aCustomer === "unknown") customerName = "occupant"; else customerName = aCustomer.name;
const plan = (aCustomer === "unknown") ? registry.billingPlans.basic : aCustomer.billingPlan;
```

After introducing `UnknownCustomer`:

```javascript
class Customer { get isUnknown() { return false; } }
class UnknownCustomer {
  get isUnknown() { return true; }
  get name() { return "occupant"; }
  get billingPlan() { return registry.billingPlans.basic; }
  set billingPlan(arg) { /* ignore */ }
  get paymentHistory() { return new NullPaymentHistory(); }
}
class NullPaymentHistory { get weeksDelinquentInLastYear() { return 0; } }

// client
const customerName = aCustomer.name;
const plan = aCustomer.billingPlan;
```

## Pitfalls
- Don't try to flip the source of the special-case object and every caller in one shot — Extract Function the comparison first so all callers route through one seam you can migrate safely.
- Special-case objects are value objects and should be immutable, even when the "real" object they stand in for is mutable.
- Expect exceptions: a caller that wants genuinely different behavior for the special case should keep an explicit check (e.g. via the `isUnknown` property) rather than being forced onto the shared default.
