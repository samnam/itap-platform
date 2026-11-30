# Move Statements to Callers

**Aliases:** none
**Inverse:** [Move Statements into Function](move-statements-into-function.md)
**Source:** chapter 8, book images: picture_004

## When
- Behavior that used to be common to all callers now needs to vary for some of them — move the varying part out to the callers so each can change it independently. First use `Slide Statements` to push the varying behavior to the start or end of the function, then move it out.
- For small changes with one or two callers this is a quick cut-and-paste; for bigger boundary reworks, prefer `Inline Function` followed by re-sliding and re-extracting new functions instead.

## Mechanics
1. Simple case (one or two callers, simple call sites): cut the first (or last) line out of the called function and paste it into each caller, fitting it as needed. Test. Done.
2. Otherwise: apply `Extract Function` to all the statements you want to *keep* in the function (i.e., everything except what's moving out). Give it a temporary, easily searchable name.
   - If the function is a method overridden by subclasses, do this extraction identically on every override first, so the remaining method body is the same everywhere, then delete the subclass overrides.
3. Apply `Inline Function` on the original (now-thin) function, one caller at a time, testing after each.
4. Apply `Change Function Declaration` (Rename Function) on the extracted function to give it back the original name (or a better one).

## Sketch
![Sketch](../images/move-statements-to-callers-sketch.png)

**Image read notes:** A black bar and a highlighted (cyan) bar sit side by side above a rounded "pill" shape; a pink arrow points upward from inside the pill toward the cyan bar — a statement that used to live inside the function's body is pulled back up and out to sit alongside the callers.

## Example
`emitPhotoData`'s last line (location) needs to render differently for `listRecentPhotos` while staying the same for `renderPerson`:

```javascript
// before
function renderPerson(outStream, person) {
  outStream.write(`<p>${person.name}</p>\n`);
  renderPhoto(outStream, person.photo);
  emitPhotoData(outStream, person.photo);
}
function listRecentPhotos(outStream, photos) {
  photos.filter(p => p.date > recentDateCutoff()).forEach(p => {
    outStream.write("<div>\n");
    emitPhotoData(outStream, p);
    outStream.write("</div>\n");
  });
}
function emitPhotoData(outStream, photo) {
  outStream.write(`<p>title: ${photo.title}</p>\n`);
  outStream.write(`<p>date: ${photo.date.toDateString()}</p>\n`);
  outStream.write(`<p>location: ${photo.location}</p>\n`);
}
```

After extracting the part that stays (`zztmp`), inlining the old `emitPhotoData` into both callers, and letting each caller now hold its own location line:

```javascript
function renderPerson(outStream, person) {
  outStream.write(`<p>${person.name}</p>\n`);
  renderPhoto(outStream, person.photo);
  emitPhotoData(outStream, person.photo);
  outStream.write(`<p>location: ${person.photo.location}</p>\n`);
}
function listRecentPhotos(outStream, photos) {
  photos.filter(p => p.date > recentDateCutoff()).forEach(p => {
    outStream.write("<div>\n");
    emitPhotoData(outStream, p);
    outStream.write(`<p>location: ${p.location}</p>\n`);
    outStream.write("</div>\n");
  });
}
function emitPhotoData(outStream, photo) {
  outStream.write(`<p>title: ${photo.title}</p>\n`);
  outStream.write(`<p>date: ${photo.date.toDateString()}</p>\n`);
}
```

Now `listRecentPhotos` is free to change its location rendering without touching `renderPerson`.

## Pitfalls
- Skipping the safer extract-then-inline procedure and doing a raw cut-and-paste is fine for trivial cases, but risky once there are several callers or an override hierarchy involved.
- For overridden methods, extract identically on every subclass *before* deleting the overrides — otherwise the remaining behavior may diverge silently.
- Inline and test one caller at a time so a failure points at exactly one call site.
