# Move Statements into Function

**Aliases:** none
**Inverse:** [Move Statements to Callers](move-statements-to-callers.md)
**Source:** chapter 8, book images: picture_003

## When
- The same statements appear right before every call to some function — fold them into the function itself so future changes only need to happen in one place. If the code varies again later, `Move Statements to Callers` pulls it back out.
- Use only when the statements make sense as part of the called function's job. If they don't belong conceptually but still need to travel with the call, use `Extract Function` on the statements-plus-call instead (same mechanics minus the final inline/rename).

## Mechanics
1. If the repeated code isn't adjacent to the call, use `Slide Statements` to get it next to the call first.
2. If the target function has only one caller, just cut the code, paste it into the function, test, and skip the rest of these steps.
3. With more callers: apply `Extract Function` at one call site, extracting both the call to the target function and the statements to move into it. Give the new function a transient but easy-to-grep name.
4. Convert every other call site to use the new function instead, testing after each conversion.
5. Once all original calls use the new function, apply `Inline Function` to inline the original target function completely into the new one, removing the original.
6. Apply `Rename Function` (Change Function Declaration) to rename the new function back to the original's name (or a better one).

## Sketch
![Sketch](../images/move-statements-into-function-sketch.png)

**Image read notes:** A black bar (statements at a call site) sits above an oval (the function call), with a pink arrow pointing down into a rounded "pill" shape whose top rows are highlighted (cyan) — the statements are pulled inside the function body, joining its existing (black) statements.

## Example
Two callers both print a title line right before calling `emitPhotoData`:

```javascript
// before
function renderPerson(outStream, person) {
  const result = [];
  result.push(`<p>${person.name}</p>`);
  result.push(renderPhoto(person.photo));
  result.push(`<p>title: ${person.photo.title}</p>`);
  result.push(emitPhotoData(person.photo));
  return result.join("\n");
}
function photoDiv(p) {
  return ["<div>", `<p>title: ${p.title}</p>`, emitPhotoData(p), "</div>"].join("\n");
}
function emitPhotoData(aPhoto) {
  const result = [];
  result.push(`<p>location: ${aPhoto.location}</p>`);
  result.push(`<p>date: ${aPhoto.date.toDateString()}</p>`);
  return result.join("\n");
}
```

After extracting the title line + call at one site, converting the other caller, inlining the old `emitPhotoData`, and renaming back:

```javascript
function renderPerson(outStream, person) {
  const result = [];
  result.push(`<p>${person.name}</p>`);
  result.push(renderPhoto(person.photo));
  result.push(emitPhotoData(person.photo));
  return result.join("\n");
}
function photoDiv(aPhoto) {
  return ["<div>", emitPhotoData(aPhoto), "</div>"].join("\n");
}
function emitPhotoData(aPhoto) {
  return [
    `<p>title: ${aPhoto.title}</p>`,
    `<p>location: ${aPhoto.location}</p>`,
    `<p>date: ${aPhoto.date.toDateString()}</p>`,
  ].join("\n");
}
```

## Pitfalls
- With a single caller, the safer multi-step procedure is overkill — just cut, paste, and test.
- Give the intermediate extracted function a name that's easy to grep (e.g. `zznew`) since it only lives briefly before the final rename.
- Convert and test one caller at a time — don't switch all callers over in one untested batch.
