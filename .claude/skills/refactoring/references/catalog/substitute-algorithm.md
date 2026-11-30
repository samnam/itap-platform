# Substitute Algorithm

**Aliases:** none
**Inverse:** none
**Source:** chapter 7, book images: picture_010

## When
- You've found a clearer way to do something and want to replace a complicated algorithm wholesale rather than refactor it piecemeal.
- This happens as you learn more about the problem and realize there's an easier way, or once a library becomes available that already does what your hand-rolled code does.
- You want to change how an algorithm behaves, and it's easier to first swap in a different starting implementation than to bend the existing one into the new shape.

## Mechanics
1. Arrange the code to be replaced so it fills a complete function on its own.
2. Prepare tests targeting just that function, to capture its current behavior.
3. Prepare the alternative algorithm.
4. Run static checks.
5. Run the tests, comparing the old algorithm's output to the new one's. If they match, you're done — otherwise, keep the old algorithm around as a reference for comparison while debugging the new one.

## Sketch
![Sketch](../images/substitute-algorithm-sketch.png)

**Image read notes:** A stack of cyan lines (the current implementation) is connected by a pink arrow to a labeled function body `f() { }` full of gray lines with a bracket and an outgoing arrow — depicting an existing chunk of logic being swapped wholesale for a replacement implementation behind the same function signature.

## Example
Before, a linear search picks a country from a list:

```javascript
function foundPerson(people) {
  for (let i = 0; i < people.length; i++) {
    if (people[i] === "Don") return "Don";
    if (people[i] === "John") return "John";
    if (people[i] === "Kent") return "Kent";
  }
  return "";
}
```

After substituting a clearer, built-in-powered algorithm behind the same signature:

```javascript
function foundPerson(people) {
  const candidates = ["Don", "John", "Kent"];
  return people.find(p => candidates.includes(p)) || '';
}
```

## Pitfalls
- Decompose the surrounding method as much as possible first — swapping out a large, tangled algorithm in one shot is much harder than swapping out a small, isolated one.
- Keep the old algorithm around (commented out, or in version control) until the new one is proven, so you have a reference to diff against while debugging mismatches.
- A wholesale swap is an all-or-nothing test of understanding — if the new algorithm's outputs don't match on some inputs, that's a sign your grasp of the original's edge cases (or the new one's) is incomplete, not just a bug to patch over.
