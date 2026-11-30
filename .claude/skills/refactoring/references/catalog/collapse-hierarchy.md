# Collapse Hierarchy

**Aliases:** none
**Inverse:** none
**Source:** chapter 12, no book image for this refactoring

## When
- While evolving a class hierarchy (pushing and pulling features around), a class and its parent (or child) end up not different enough to be worth keeping as separate classes.

## Mechanics
1. Choose which of the two classes to remove (pick whichever name best fits the class's future; if neither is clearly better, choose arbitrarily).
2. Use Pull Up Field, Push Down Field, Pull Up Method, and Push Down Method to move all elements into a single class.
3. Adjust any references to the class being removed so they point to the class that survives.
4. Remove the now-empty class.
5. Test.

## Sketch
_No sketch available for this refactoring — the source chapter's images directory does not contain a diagram for Collapse Hierarchy._

## Example
If, after a series of Pull Up / Push Down refactorings, a subclass no longer overrides or adds anything meaningful relative to its parent, merge the two: move any remaining subclass-only members up (or superclass-only members down) so everything lives in one class, repoint all `new Subclass(...)` and type references to the surviving class, delete the empty one, and run the tests.

## Pitfalls
- This is a cleanup step that typically *follows* other pull-up/push-down work — don't reach for it as a first move; let the hierarchy naturally flatten as duplication is removed, then collapse what's left.
