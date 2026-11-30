# Remove Middle Man

**Aliases:** none
**Inverse:** Hide Delegate
**Source:** chapter 7, book images: picture_009

## When
- A server class has accumulated so many simple delegating methods (from earlier Hide Delegate work) that it's become mostly a Middle Man — every new delegate feature requires yet another forwarding method, and that's gotten irritating.
- It's time for clients to call the delegate directly instead of bouncing through the server's forwarding methods.
- This smell often shows up from over-applying the Law of Demeter ("only talk to your immediate friends") past the point where it's actually buying you anything.

## Mechanics
1. Create a getter for the delegate on the server (if one doesn't already exist).
2. For each client call to a delegating method, replace it with a call that chains through the new accessor instead. Test after each replacement.
3. Once every call to a delegating method has been replaced, delete that delegating method.
4. (With automated refactoring tools available, there's a shortcut: apply Encapsulate Variable to the delegate field, which routes the delegating method through the new public accessor; then apply Inline Function on the delegating method to replace all its callers at once.)

## Sketch
![Sketch](../images/remove-middle-man-sketch.png)

**Image read notes:** The mirror of Hide Delegate's first sketch — a cyan arrow now goes directly from client lines all the way to the hexagon (the delegate), bypassing the server's oval-plus-box shape entirely, while a fainter pink arrow still shows the old indirect path through the server — depicting clients being switched to call the delegate straight, no longer through the server's forwarding method.

## Example
Before, `Person` forwards to `Department` via a delegating method:

```javascript
class Person {
  get manager() { return this._department.manager; }
}
// client:
manager = aPerson.manager;
```

After adding a `department` accessor and moving every client onto it directly, the delegating method can be deleted:

```javascript
class Person {
  get department() { return this._department; }
}
// client:
manager = aPerson.department.manager;
```

## Pitfalls
- There's no absolute rule for how much to hide vs. expose — reasonable developers differ, and it's fine to keep a mix: some delegations stay hidden because clients use them constantly, others get exposed because they've become mere clutter.
- Don't delete the delegating method until *every* caller has migrated to the direct chained call — check for stragglers first.
- If you rely on the Encapsulate Variable + Inline Function shortcut, double check the automated inline actually reached every call site — large codebases can have call sites the tool misses (e.g. via reflection or dynamic dispatch).
