# Replace Inline Code with Function Call

**Aliases:** none
**Inverse:** none (Inline Function is the general inverse of extracting/calling a function, not a dedicated inverse of this move)
**Source:** chapter 8, no book image for this refactoring

## When
- Inline code is doing exactly what an existing function already does — call the function instead, so a future change to the function's implementation doesn't require hunting down every similar-looking copy.
- Especially satisfying for calls to library functions, since you don't even have to write (or maintain) the function body yourself.
- Skip it if the similarity is coincidental — if you wouldn't expect this inline code to change when the function's body changes, don't call it. Use the function's name as a guide: if it doesn't read naturally in place of the inline code, either the name is wrong (`Rename Function`) or the function's purpose genuinely differs from what you need here.

## Mechanics
1. Replace the inline code with a call to the existing function.
2. Test.

## Sketch
**Image read notes:** no sketch image.

## Example
Existing library/utility function:

```javascript
function isNewEngland(aCustomer) {
  return ["MA", "CT", "ME", "VT", "NH", "RI"].includes(aCustomer.address.state);
}
```

Inline code doing the same check, found elsewhere in the codebase:

```javascript
// before
if (["MA", "CT", "ME", "VT", "NH", "RI"].includes(aCustomer.address.state)) {
  // ...
}

// after
if (isNewEngland(aCustomer)) {
  // ...
}
```

## Pitfalls
- Don't force the call if the function's name doesn't actually describe what the inline code is doing — that's a sign the match is coincidental, not a naming problem worth fixing on the spot.
- If the function later changes behavior in a way this call site shouldn't follow, that's a sign this call site needed its own logic all along — don't have shared it in the first place.
