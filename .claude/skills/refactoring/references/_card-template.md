# Catalog card template (for distillers)

Write one file per refactoring at:
`C:\Users\alies\.cursor\skills\refactoring\references\catalog\<kebab-name>.md`

```markdown
# <Refactoring Name>

**Aliases:** … (or "none")
**Inverse:** link to inverse card if any
**Source:** chapter N, book images: …

## When
- Bullets for when to use / when not

## Mechanics
1. Step (small)
2. …
3. Test.

## Sketch
![Sketch](../images/<kebab-name>-sketch.png)

<!-- If multiple sketches, sketch-01, sketch-02, … -->
**Image read notes:** 1–3 sentences describing what the diagram shows (before→after structure). Required even when the PNG is present — agents may fail to load images.

## Example
Minimal before/after in the book's language (usually JS). Trim ebook noise.

## Pitfalls
- …
```

Rules:
- Distill; do not dump the whole chapter prose.
- Preserve official Fowler names.
- Mechanics must be a checklist an agent can follow.
- Always Read every `images/picture_*.png` referenced near that refactoring before writing the card; then copy the sketch PNG(s) into `references/images/`.
