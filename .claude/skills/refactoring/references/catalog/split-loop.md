# Split Loop

**Aliases:** none
**Inverse:** none (merging the loops back together is a manual optimization step, not a named refactoring)
**Source:** chapter 8, book images: picture_007

## When
- A loop is doing two or more different things in a single pass just because it can. Whenever you need to modify one of those things, you end up having to understand all of them — split the loop so each one stands alone.
- A loop that computes a single value can just return it directly once split; a loop doing several things needs structures or accumulator variables instead. Split Loop is commonly followed by `Extract Function` on each resulting loop.
- Don't let "executing the loop twice" stop you — that's an optimization concern, not a refactoring concern (see Refactoring and Performance). Iterating even a large list is rarely the real bottleneck, and having clean, split loops often *enables* better optimizations later. If profiling proves it matters, merging the loops back together is easy.

## Mechanics
1. Copy the loop.
2. Identify and eliminate the duplicated side effects between the two copies, so each loop only does one of the original jobs.
3. Test.
4. Consider `Extract Function` on each of the resulting loops.

## Sketch
![Sketch](../images/split-loop-sketch.png)

**Image read notes:** Top group: three stacked black bars (a loop doing two things) with a triangle marker on one bar and an upward arrow, feeding into a pink curved arrow that loops down to a second, near-identical stack of teal bars below (with a pentagon marker) — one loop is duplicated into two, each keeping only one of the original two behaviors.

## Example
A single loop calculating both total salary and youngest age:

```javascript
// before
let youngest = people[0] ? people[0].age : Infinity;
let totalSalary = 0;
for (const p of people) {
  if (p.age < youngest) youngest = p.age;
  totalSalary += p.salary;
}
return `youngestAge: ${youngest}, totalSalary: ${totalSalary}`;
```

After copying the loop and removing the now-duplicated side effect from each copy, then sliding declarations and extracting a function per loop:

```javascript
return `youngestAge: ${youngestAge()}, totalSalary: ${totalSalary()}`;
function totalSalary() {
  let totalSalary = 0;
  for (const p of people) totalSalary += p.salary;
  return totalSalary;
}
function youngestAge() {
  let youngest = people[0] ? people[0].age : Infinity;
  for (const p of people) if (p.age < youngest) youngest = p.age;
  return youngest;
}
```

From there, `totalSalary` is a natural candidate for `Replace Loop with Pipeline`, and `youngestAge` for a `Substitute Algorithm` using `Math.min`.

## Pitfalls
- Resist the urge to "optimize" by keeping the combined loop — the readability win from separating concerns almost always outweighs a second pass over the collection.
- Copying the loop first (rather than trying to split logic in place) keeps each intermediate step small and testable.
- If the loop body has subtle shared state (e.g. an index used by both calculations), make sure each copy ends up self-contained before calling the split done.
