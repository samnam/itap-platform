# Replace Query with Parameter

**Aliases:** none
**Inverse:** Replace Parameter with Query
**Source:** chapter 11, book images: picture_006

## When
- A function's body references something in its enclosing scope you're unhappy with — a global variable, or an element in the same module you want to move away from.
- Moving that reference to a parameter shifts the responsibility of resolving it to the caller, and can purify the function (referential transparency: same parameters always yield the same result), which is valuable for testing and reasoning.
- Trade-off: this complicates callers, who now must figure out how to supply the value — weigh that against the benefit of decoupling and purity. Don't over-apply; too many parameters creates long, repetitive parameter lists.

## Mechanics
1. Use Extract Variable on the query expression, to separate it from the rest of the function body.
2. Apply Extract Function to the remaining body (everything except the call to the query), using an easily searchable temporary name.
3. Use Inline Variable to get rid of the variable just extracted.
4. Apply Inline Function to the original function.
5. Rename the new function back to the original's name.

## Sketch
![Sketch](../images/replace-query-with-parameter-sketch.png)

**Image read notes:** `f(▲) { }` on top with a pink arrow curving down into a box where a gray oval resolves internally (via a dashed line) into the triangle value — depicting an internally-resolved value (e.g. a global lookup) being lifted up to become the function's external parameter instead.

## Example
Before, `targetTemperature` depends on a global `thermostat`:

```javascript
get targetTemperature() {
  if (thermostat.selectedTemperature > this._max) return this._max;
  else if (thermostat.selectedTemperature < this._min) return this._min;
  else return thermostat.selectedTemperature;
}
```

After (Extract Variable, Extract Function, Inline Variable, Inline Function, rename):

```javascript
targetTemperature(selectedTemperature) {
  if (selectedTemperature > this._max) return this._max;
  else if (selectedTemperature < this._min) return this._min;
  else return selectedTemperature;
}
// caller
if (thePlan.targetTemperature(thermostat.selectedTemperature) > thermostat.currentTemperature) setToHeat();
```

## Pitfalls
- Calling code often looks more unwieldy afterward — that's the expected trade-off of moving a dependency out of the module and onto the caller.
- This is the direct inverse of Replace Parameter with Query; know both and pick based on where the responsibility should live, since it's rarely a permanent decision either way.
