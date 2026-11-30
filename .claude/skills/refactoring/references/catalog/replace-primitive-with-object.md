# Replace Primitive with Object

**Aliases:** formerly Replace Data Value with Object; formerly Replace Type Code with Class
**Inverse:** none
**Source:** chapter 7, book images: picture_003

## When
- A simple value (string, number) that started out "simple" now needs behavior beyond printing it — formatting, validation, comparison, extracting a piece of it, etc.
- Logic for that value is starting to get duplicated across the codebase wherever the primitive is used.
- Many experienced developers rate this as one of the highest-leverage refactorings in the catalog, even though wrapping "just one value" in a class can feel like overkill to a newcomer — the payoff compounds as the class picks up more behavior over time.

## Mechanics
1. Apply Encapsulate Variable if the field isn't already encapsulated.
2. Create a simple value class for the data value: constructor takes the existing value, plus a getter for it.
3. Run static checks.
4. Change the setter to wrap the incoming value in a new instance of the value class (update the field's type if declared).
5. Change the getter to return the result of calling the new class's own getter.
6. Test.
7. Consider Rename Function on the original accessors so their names reflect what they actually return now (e.g. a string representation, not "the priority" itself).
8. Consider clarifying whether the new class is a value object or reference object, via Change Reference to Value or Change Value to Reference.

## Sketch
![Sketch](../images/replace-primitive-with-object-sketch.png)

**Image read notes:** A black box containing a bare value `3` is connected by a pink arrow to a cyan box containing the same value `3` plus two empty oval slots below it — depicting the raw primitive being lifted into a small wrapper class that has room to grow additional behavior.

## Example
Before, priority is a plain string:

```javascript
class Order {
  constructor(data) { this.priority = data.priority; }
}
// client:
highPriorityCount = orders.filter(o => "high" === o.priority || "rush" === o.priority).length;
```

After encapsulating, wrapping in a `Priority` class, and renaming the now-misleading getter:

```javascript
class Priority {
  constructor(value) {
    if (value instanceof Priority) return value;
    if (Priority.legalValues().includes(value)) this._value = value;
    else throw new Error(`<${value}> is invalid for Priority`);
  }
  toString() { return this._value; }
  get _index() { return Priority.legalValues().findIndex(s => s === this._value); }
  static legalValues() { return ['low', 'normal', 'high', 'rush']; }
  equals(other) { return this._index === other._index; }
  higherThan(other) { return this._index > other._index; }
}

class Order {
  get priority()        { return this._priority; }
  get priorityString()  { return this._priority.toString(); }
  set priority(arg)     { this._priority = new Priority(arg); }
}
// client, now expressing intent instead of comparing raw strings:
highPriorityCount = orders.filter(o => o.priority.higherThan(new Priority("normal"))).length;
```

## Pitfalls
- Prefer a conversion method (`toString()`) over a plain getter when the class's job is to *describe* the value rather than expose an internal property — it signals "converting to a representation" instead of "reading a field."
- Once the new class is more than a thin wrapper, decide deliberately whether it's a value object (immutable, `equals` by content) or a reference object — don't leave it ambiguous.
- Making the constructor pass through an already-wrapped instance (`if (value instanceof Priority) return value;`) lets callers pass either a raw value or an existing instance without special-casing — do this once client code starts constructing the wrapper directly.
