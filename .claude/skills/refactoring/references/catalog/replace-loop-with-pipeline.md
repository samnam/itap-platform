# Replace Loop with Pipeline

**Aliases:** none
**Inverse:** none
**Source:** chapter 8, book images: picture_008

## When
- A loop's logic can be expressed as a series of collection operations (map, filter, and similar) instead of manual iteration. A pipeline reads top-to-bottom as a description of how objects flow and transform, which is usually easier to follow than an imperative loop body.
- Best suited to loops whose steps are naturally sequential transformations/selections of a collection; loops with complex early exits, multiple accumulators, or heavy cross-iteration state are poorer fits.

## Mechanics
1. Create a new variable for the loop's collection (may start as a simple copy of the existing collection variable).
2. Starting at the top of the loop body, take each bit of behavior and replace it with an equivalent pipeline operation (`map`, `filter`, `slice`, etc.) in the derivation of that new collection variable. Test after each change.
   - If the loop assigns to an accumulator, once fully converted, assign the pipeline's result straight to the accumulator.
3. Once all behavior has been moved out of the loop, remove the (now-empty) loop.

## Sketch
![Sketch](../images/replace-loop-with-pipeline-sketch.png)

**Image read notes:** A black bar (the loop) points via a teal arrow to an oval, then another teal arrow to a second oval — depicting a chain of pipeline stages. Below, two gray bars each send a pink arrow up into the ovals — showing that behavior extracted from inside the loop body becomes individual pipeline operations feeding that chain.

## Example
A loop parsing CSV rows and filtering for Indian offices:

```javascript
// before
function acquireData(input) {
  const lines = input.split("\n");
  let firstLine = true;
  const result = [];
  for (const line of lines) {
    if (firstLine) { firstLine = false; continue; }
    if (line.trim() === "") continue;
    const record = line.split(",");
    if (record[1].trim() === "India") {
      result.push({ city: record[0].trim(), phone: record[2].trim() });
    }
  }
  return result;
}
```

Converted one operation at a time (skip header → `slice`, skip blanks → `filter`, split → `map`, keep India → `filter`, reshape → `map`), then the loop is removed and the pipeline assigned directly:

```javascript
function acquireData(input) {
  const lines = input.split("\n");
  return lines
    .slice(1)
    .filter(line   => line.trim() !== "")
    .map(line      => line.split(","))
    .filter(fields => fields[1].trim() === "India")
    .map(fields    => ({ city: fields[0].trim(), phone: fields[2].trim() }));
}
```

## Pitfalls
- Convert and test one pipeline stage at a time — don't try to rewrite the whole loop into a pipeline in a single leap.
- Watch variable names carried over from the loop (e.g. a misleadingly-named `record`) — it's fine to keep them temporarily and rename afterward once the shape is settled.
- Put the pipeline's terminal semicolon on its own line for readability when the chain is long.
- Not every loop is a good fit — if the pipeline reads worse than the loop it replaced, that's a sign to stop rather than force it.
