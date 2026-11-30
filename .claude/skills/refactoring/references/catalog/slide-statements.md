# Slide Statements

**Aliases:** formerly Consolidate Duplicate Conditional Fragments (a special case)
**Inverse:** none (slide back the other way to undo)
**Source:** chapter 8, book images: picture_005, picture_006

## When
- Code is easier to read when things that relate to the same data or concept sit together, rather than being intermingled with unrelated code. A common case: declaring a variable right before its first use instead of bunching all declarations at the top.
- Almost always done as prep for another refactoring — usually `Extract Function` — since you can't extract a fragment unless it's contiguous first.

## Mechanics
1. Identify the target position for the fragment. Examine every statement between the source and target position for interference with the candidate fragment. Abandon the slide if there is any interference:
   - A fragment cannot slide backwards earlier than any element it references is declared.
   - A fragment cannot slide forwards beyond any element that references it.
   - A fragment cannot slide over any statement that modifies an element it references.
   - A fragment that modifies an element cannot slide over any other statement that references that element.
2. Cut the fragment from its source position and paste it at the target position.
3. Test.
   - If the test fails, break the slide into smaller steps — slide over less code, or reduce how much code is in the fragment being moved.

## Sketch
![Sketch](../images/slide-statements-sketch.png)

![Sketch 2](../images/slide-statements-sketch-02.png)

**Image read notes:** First sketch: an oval connects by a dashed teal line to a labeled set `{■▲◆}`, and by a solid pink arrow down to the same three shapes (■▲◆) as loose statements — showing scattered statements being gathered into one grouped set. Second sketch: a highlighted (cyan) bar and a pink curved arrow loop from below, back up and over two black bars, to land just after them — a statement slides forward past unrelated statements to sit next to the ones it relates to.

## Example
Declarations can usually slide freely if they and the code they cross have no side effects:

```javascript
const pricingPlan = retrievePricingPlan();
const order = retreiveOrder();
const baseCharge = pricingPlan.base;
let charge;
const chargePerUnit = pricingPlan.unit;
const units = order.units;
let discount;
charge = baseCharge + units * chargePerUnit;
let discountableUnits = Math.max(units - pricingPlan.discountThreshold, 0);
discount = discountableUnits * pricingPlan.discountFactor;
if (order.isRepeat) discount += 20;
charge = charge - discount;
chargeOrder(charge);
```

`let discount;` can slide down next to its first assignment, and `const order = ...` can slide down next to `units`, since neither has side effects and nothing they cross does either. But `if (order.isRepeat) discount += 20;` can't slide past `charge = charge - discount;` (it references the just-modified `discount`), and `chargeOrder(charge)` can't slide up past that same line either.

Sliding out of a conditional removes duplication when both branches share a tail statement:

```javascript
// before
let result;
if (availableResources.length === 0) {
  result = createResource();
  allocatedResources.push(result);
} else {
  result = availableResources.pop();
  allocatedResources.push(result);
}
return result;

// after
let result;
if (availableResources.length === 0) {
  result = createResource();
} else {
  result = availableResources.pop();
}
allocatedResources.push(result);
return result;
```

## Pitfalls
- Judging whether two side-effecting fragments interfere requires actually understanding what they do — `a = a + 10;` and `a = a + 5;` can freely swap, but that's not obvious from a generic "don't cross modified state" rule alone.
- Not knowing whether a called function (e.g. `retrieveOrder()`) has hidden side effects makes slides risky in unfamiliar code — lean on tests, and prefer Command-Query Separation in your own code so queries are safe to reorder.
- If you keep needing to slide code around a variable that's modified more than once, consider `Split Variable` on it first — fewer mutations means fewer sliding restrictions.
- Sliding a fragment *into* a conditional duplicates it across every branch — only do this deliberately, and expect to clean it up if the branches later diverge.
