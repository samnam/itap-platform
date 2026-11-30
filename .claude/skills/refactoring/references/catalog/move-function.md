# Move Function

**Aliases:** formerly Move Method
**Inverse:** none (apply Move Function again, in reverse, to undo)
**Source:** chapter 8, book images: picture_001

## When
- A function references elements (data or other functions) in another context more than in its own — moving it there together with those elements usually improves encapsulation.
- The function's callers live mostly in another context, or an upcoming enhancement needs to call it from there.
- A helper nested inside another function turns out to have value on its own and deserves to be more accessible.
- Deciding where a function best belongs is rarely easy — the harder the call, the less it usually matters; try it in one context and move it again later if it doesn't fit.

## Mechanics
1. Examine every program element used by the function in its current context. For any called function that should move too, move it first — start a cluster move with the function that has the least dependency on the rest of the group.
2. If a high-level function is the only caller of some subfunctions, you can instead `Inline Function` those subfunctions into it, move the combined result, and re-extract at the destination.
3. Check whether the function is a polymorphic method — in an OO language, account for super/subclass declarations before moving.
4. Copy the function into the target context and adjust it to fit (rename if the new context calls for a better name). If the body still uses elements from the source context, pass those either as parameters or as a reference to the source context.
5. Perform static analysis on the target — resolve any undefined symbols the copy introduced.
6. Figure out how to reference the target function from the source context, then turn the source function into a delegating function that calls it.
7. Test.
8. Decide whether to keep the source function as a permanent delegator or apply `Inline Function` on it so callers reach the target directly.

## Sketch
![Sketch](../images/move-function-sketch.png)

**Image read notes:** Two side-by-side class boxes at top, with a pink arrow from a method in the left box curving to an oval (the moving function) positioned at the right box. Below, two code blocks show `class Account { get overdraftCharge() {...} }` transforming into `class AccountType { get overdraftCharge() {...} }` — the method body relocates from one class to the other.

## Example
Moving a method between classes (`overdraftCharge` depends on account-type data, not account-instance data):

```javascript
// before
class Account {
  get bankCharge() {
    let result = 4.5;
    if (this._daysOverdrawn > 0) result += this.overdraftCharge;
    return result;
  }
  get overdraftCharge() {
    if (this.type.isPremium) {
      const baseCharge = 10;
      if (this.daysOverdrawn <= 7) return baseCharge;
      else return baseCharge + (this.daysOverdrawn - 7) * 0.85;
    } else return this.daysOverdrawn * 1.75;
  }
}
```

After copying the body to `AccountType`, fitting `isPremium`/`daysOverdrawn` to the new scope, replacing the original with a delegating call, and inlining that delegator:

```javascript
class Account {
  get bankCharge() {
    let result = 4.5;
    if (this._daysOverdrawn > 0) result += this.type.overdraftCharge(this.daysOverdrawn);
    return result;
  }
}
class AccountType {
  overdraftCharge(daysOverdrawn) {
    if (this.isPremium) {
      const baseCharge = 10;
      if (daysOverdrawn <= 7) return baseCharge;
      else return baseCharge + (daysOverdrawn - 7) * 0.85;
    } else return daysOverdrawn * 1.75;
  }
}
```

If more account data is needed later, pass the whole account instead of just `daysOverdrawn`: `overdraftCharge(account) { ... account.daysOverdrawn ... }`.

## Pitfalls
- Don't move a function together with everything it touches without checking each element individually — some may be better left behind (passed as a parameter) rather than moved.
- Watch for polymorphism: moving one override without its siblings breaks the hierarchy.
- Copy first, delegate second, inline last — collapsing these steps makes it harder to isolate a failing test to a single cause.
