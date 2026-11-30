# Hide Delegate

**Aliases:** none
**Inverse:** Remove Middle Man
**Source:** chapter 7, book images: picture_007, picture_008

## When
- Client code calls a method on an object that it reached through a field on some other ("server") object — `aPerson.department.manager` — so the client now has to know about the delegate (`department`) as well as the server (`person`).
- If the delegate's interface changes, every client that reaches through the server to the delegate has to change too. Hiding the delegate behind a simple forwarding method on the server means only the server needs to change.
- Encapsulation isn't just about hiding fields — hiding *connections between objects* is just as valuable, and is easy to overlook once you're used to thinking of encapsulation as "just" data hiding.

## Mechanics
1. For each method on the delegate that clients use, create a simple delegating method on the server.
2. Adjust clients to call the server's new delegating method instead of reaching through to the delegate directly. Test after each change.
3. If no client needs direct access to the delegate anymore, remove the server's accessor for it.
4. Test.

## Sketch
![Sketch](../images/hide-delegate-sketch.png)
![Sketch](../images/hide-delegate-sketch-02.png)

**Image read notes:** The first sketch shows client lines reaching with a gray arrow past a server (oval-plus-box shape) all the way to a hexagon (the delegate) — while a pink arrow shows the alternative, shorter path where the client stops at the server's own oval, which reaches the hexagon on the client's behalf. The second sketch is the book's own UML: `Client` calls `Server.aMethod`, and a dashed note shows that method's body is just `delegate.aMethod()` — the server as a thin forwarding wrapper in front of `Delegate`.

## Example
Before, the client digs through `Person` to reach `Department`:

```javascript
class Person {
  get department() { return this._department; }
}
class Department {
  get manager() { return this._manager; }
}
// client:
manager = aPerson.department.manager;
```

After adding a delegating method on `Person` and moving every client onto it:

```javascript
class Person {
  get manager() { return this._department.manager; }
}
// client:
manager = aPerson.manager;
```

Once every client uses `aPerson.manager`, the `department` accessor on `Person` can be removed if nothing else needs it.

## Pitfalls
- Every new feature you want from the delegate means adding one more forwarding method to the server — if this happens a lot, the server becomes a Middle Man and it may be time to apply Remove Middle Man instead.
- There's no universally "right" amount of hiding — it will shift as the system evolves. Don't treat the decision as permanent; revisit it with Remove Middle Man when the balance tips.
- Hiding a delegate that only one client ever uses once is often not worth the extra indirection — apply this where the *interface-change* risk (multiple clients coupled to the delegate) is real.
