# I Need to Change a Monster Method and I Can't Write Tests for It

**You're here because:** the method is hundreds of lines, deeply nested or wall-to-wall sequential, and you don't trust yourself to touch it.

## Strategy
First check whether your IDE or refactoring tool can extract methods with verified safety — if it can, you don't need tests to trust the extraction, and you can drive a long series of tool-only extractions before writing a single test. Extract coarse, named chunks first; don't worry if the names are awkward or a piece feels like it belongs on another class — that gets fixed once you have seams to test through. Expect the first pass to look worse than the original in some ways: a handful of oddly named private methods hanging off a class they don't quite belong to. That's fine — it's a waypoint, not the destination.

Without a reliable automated extraction, you have to earn every extraction with tests, so favor extractions that are small and have almost no data flowing across the boundary; the more values cross in and out, the more ways to get a type, an order, or a missing capture wrong.

## Decision path
1. If your editor offers a checked "extract method" refactoring → use the tool exclusively for the whole session, resist also reordering statements or renaming by hand, and drive the method down to a skeleton of named calls before bringing in tests, see `references/techniques/extract-method.md`.
2. If the method reads as a flat sequence of loosely related chunks (a "bulleted" method) → look for a natural sequence of operations and extract a condition together with its body into one method, so the overarching sequence becomes visible.
3. If the method is dominated by one deeply nested block (a "snarled" method) → extract the condition and its body into two separate methods instead (skeletonize), so you can rearrange the control structure later without re-reading the nesting each time.
4. If you have no automated tool and no tests yet → extract the smallest fragment you're confident about first, 2-3 lines, with few or zero values crossing the new boundary; a 0-argument, 0-return "do something to my own state" extraction is the safest kind there is.
5. If a piece of logic only affects state you can't observe from outside → add a temporary field purely to sense that the branch ran, write a test against the field, extract, then delete the field once real tests replace it.
6. If part of the method is secondary (formatting, logging, display) and a mistake there would be obvious, while another part is critical and a mistake there would hide for weeks → write tests only for the critical part, then extract the secondary part unprotected; don't spread equal rigor over unequal risk.
7. If the sensing variables you'd need are really local temporaries that would have to become fields, leaking state across unrelated calls → stop patching the class in place and break the whole method into its own class instead, so those temporaries become that class's instance variables, see `references/techniques/break-out-method-object.md`.
8. Once a few extractions are in place → don't be afraid to undo one or two and re-extract differently; the first pass exists to teach you the method's shape, not to be final.
9. If an extracted chunk keeps wanting to use the name of one of its parameters as part of its own name → that's a hint the chunk belongs on that parameter's class, not this one; note it, but finish extracting to the current class first and move it later.

## Key techniques
- `references/techniques/extract-method.md` — the core move for every strategy here; always prefer the tool-verified version when available.
- `references/techniques/break-out-method-object.md` — turn an entire monster method into its own class when its temporaries need to become sensing points.
- `references/playbooks/dont-know-what-tests-to-write.md` — how much coverage a given extraction actually needs before you trust it.
- `references/playbooks/am-i-breaking-anything.md` — signature-preserving discipline for the extractions you do by hand.

## Pitfalls
- Reordering statements "just to group them for extraction" isn't something any tool verifies — treat it as a behavior change and only do it once tests exist.
- A missed capture, a name that shadows a base-class method, or a silently wrong return type are the most common extraction bugs; small coupling counts protect you from them, not carefulness alone.
- Extracting straight to "the class this data really belongs to" before the boundary is proven is a common overreach — use an admittedly awkward name on the current class first, move it once the design settles.
- Bulleted methods look like they'll split into clean independent chunks; often a temp variable declared in one visual section is used by the next, so whitespace gaps aren't real extraction boundaries.
- Don't chase a single "right" decomposition on the first pass — skeletonizing (splitting condition from body) and finding sequences (keeping condition with body) are both valid, and it's normal to switch between them per section, or redo a section once the shape of the method becomes clearer.

If Sprout Method or Sprout Class would let you avoid touching the monster method at all for this particular change, prefer that first — see `references/playbooks/adding-a-feature.md`.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\22_chapter_22_i_need_to_change_a_monster_method_and_i_can_t_wri\chapter.md
