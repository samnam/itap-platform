# Replace Command with Function

**Aliases:** none
**Inverse:** Replace Function with Command
**Source:** chapter 11, book images: picture_010

## When
- A command object exists but is no longer complex enough to justify the ceremony (staged construction, undo, subclass hooks) — most of the time you just want to invoke it and get a result.
- If the wrapped computation is simple enough, the command is more trouble than it's worth; turn it back into a plain function.

## Mechanics
1. Apply Extract Function around the command's creation and its execution-method call — this produces the new function that will eventually replace the command entirely.
2. For each method the command's execution method calls, apply Inline Function. (If a supporting function returns a value, first Extract Variable on the call site, then Inline Function.)
3. Use Change Function Declaration to move all the constructor's parameters onto the execution method instead.
4. For each field, change references inside the execution method to use the corresponding parameter instead. Test after each change.
5. Inline the constructor call and the execution-method call together into the caller (the replacement function created in step 1).
6. Test.
7. Apply Remove Dead Code to the now-unused command class.

## Sketch
![Sketch](../images/replace-command-with-function-sketch.png)

**Image read notes:** A box labeled `F` containing `new(■)` and `exec()`, with a pink arrow pointing out to `f(■)` — the reverse of Replace Function with Command's sketch, depicting the command class collapsing back down into a single plain function call.

## Example
Before:

```javascript
class ChargeCalculator {
  constructor(customer, usage, provider) {
    this._customer = customer; this._usage = usage; this._provider = provider;
  }
  get baseCharge() { return this._customer.baseRate * this._usage; }
  get charge() { return this.baseCharge + this._provider.connectionCharge; }
}
monthCharge = new ChargeCalculator(customer, usage, provider).charge;
```

After:

```javascript
function charge(customer, usage, provider) {
  const baseCharge = customer.baseRate * usage;
  return baseCharge + provider.connectionCharge;
}
monthCharge = charge(customer, usage, provider);
```

## Pitfalls
- You don't strictly need to remove the (now-unused) field assignments in the constructor before deleting it, but doing so anyway is a useful safety net — if you miss converting a usage from field to parameter, a test will fail instead of silently passing.
- Inlining the constructor call together with the execute call is a special, combined form of Inline Function — expect to do both in the same step, not separately.
