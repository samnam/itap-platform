# Introduce Parameter Object

**Aliases:** none
**Inverse:** none
**Source:** chapter 6, book images: picture_008

## When
- A group of data items (a "data clump") regularly travels together across several function signatures.
- You want to shrink parameter lists, make the relationship between those items explicit, and get consistent naming for their elements everywhere they're used.
- You expect to want more than that: grouping the data creates a natural home to later move shared behavior onto (as a class or value object) — often the real payoff of this refactoring.

## Mechanics
1. If there isn't already a suitable structure, create one — prefer a class (it gives you somewhere to add behavior later) and usually make it a value object. Test.
2. Use Change Function Declaration to add a parameter for the new structure. Test.
3. Adjust each caller to pass in the correct instance of the new structure. Test after each one.
4. For each element of the new structure: replace uses of the corresponding original parameter with the structure's element, then remove that parameter. Test.

## Sketch
![Sketch](../images/introduce-parameter-object-sketch.png)

**Image read notes:** `f(` takes three separate loose parameters (square, triangle, diamond) bracketed together; pink arrows show them being gathered into a single boxed structure on the right — one arrow places a value into a labeled slot, the other into the object's body. The individual arguments become fields of one passed-in object.

## Example
Before — a min/max pair passed as two separate, differently-named arguments:

```javascript
function readingsOutsideRange(station, min, max) {
  return station.readings.filter(r => r.temp < min || r.temp > max);
}
// caller
alerts = readingsOutsideRange(station, operatingPlan.temperatureFloor, operatingPlan.temperatureCeiling);
```

After — introduce a `NumberRange` value object, migrate the parameter, then move behavior onto it:

```javascript
class NumberRange {
  constructor(min, max) { this._data = {min, max}; }
  get min() { return this._data.min; }
  get max() { return this._data.max; }
  contains(arg) { return arg >= this.min && arg <= this.max; }
}

function readingsOutsideRange(station, range) {
  return station.readings.filter(r => !range.contains(r.temp));
}
// caller
const range = new NumberRange(operatingPlan.temperatureFloor, operatingPlan.temperatureCeiling);
alerts = readingsOutsideRange(station, range);
```

## Pitfalls
- Don't stop at bundling the data — the bigger win is moving behavior (like `contains`) onto the new class once it exists, simplifying every caller that used to repeat that logic.
- In statically-typed languages you'll need a placeholder (e.g. `null`) for the new parameter during migration steps 2–3, before every caller supplies a real instance; JavaScript lets you skip that.
- Once you have one such object, keep an eye out for other same-shaped data clumps (e.g. another min/max pair) to fold into the same structure.
