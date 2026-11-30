# I Don't Understand the Code Well Enough to Change It

**You're here because:** you've been reading the code for a while, you're not converging on a mental model, and the fear of an unseen consequence is starting to block you from starting at all.

## Strategy
Stop treating understanding as something that only happens inside your head. Externalize it: draw what you're seeing, mark up a printed listing, or just start moving code around with no intention of keeping the result. All three trade a little throwaway effort for a much faster path to a working model than re-reading the same method a sixth time. None of these artifacts are deliverables — sketches get torn up, marked-up listings get recycled, scratch refactors get discarded without a commit.

## Decision path
1. If you're losing track of how pieces relate while reading with a teammate → sketch it on paper as you talk: boxes for the things you're discussing, lines for relationships you notice. No notation rules, no UML — the sketch only has to survive the conversation.
2. If you're stuck inside one long, deeply nested method → print or copy it out and mark it up by hand: bracket matching block boundaries working inside-out (first closing brace you hit going down, then find its opener), circle chunks that look extractable, and tag lines with a shared symbol when you suspect they serve one responsibility. See `references/playbooks/monster-method.md` once you've identified the blocks worth extracting.
3. If reading isn't converging at all and you have 20-30 spare minutes → do a scratch refactor: check the file out, rename, extract, and rearrange freely with no tests and no plan to keep the result, purely to see what the code actually does. Discard the working copy afterward instead of committing it — do not let yourself get attached to how it turned out, because a deliberate refactor later may find a better shape once you have tests.
4. If you need to know how far a specific change will ripple → mark the lines you intend to touch, then mark every variable and call that reads or writes what you just marked, then repeat outward from those. This gives you the test surface, not just a feeling of understanding — feed it into `references/playbooks/which-methods-to-test.md`.
5. If, while doing any of the above, you find code nothing calls → confirm with your language's find-references tooling, then delete it. It isn't pulling its weight while you try to understand the rest.

## Key techniques
- Notes/sketching — informal, disposable diagrams drawn live with a partner; the value is in the shared conversation, not the artifact.
- Listing markup — pen-and-paper (or editor-annotation) markup of a single method: group by responsibility, line up block boundaries, circle extraction candidates.
- Scratch refactoring — refactor without tests or a keep-it plan, purely to learn; throw the result away, never commit it.
- Delete unused code — confirmed-dead code is noise, not a future asset; version control already remembers it.

## Pitfalls
- Committing a scratch refactor because "it turned out well" defeats the point — you skipped the tests that would make it safe.
- Getting anchored to the shape a scratch refactor produced, then forcing the real refactor toward it even after you learn something that contradicts it.
- Keeping dead code "just in case" — that's what version-control history is for; it adds reading cost with zero payoff.

## Modern notes
- Whiteboard/tablet tools (Excalidraw, FigJam, a phone photo of a napkin) fill the same role as paper sketching — the point is speed and disposability, not the medium.
- IDE "find usages" / "find references" makes dead-code confirmation far more reliable than the source era's manual grep — still double-check reflection-based or dynamically-dispatched call sites, which static analysis can miss.
- Scratch refactoring pairs well with a throwaway git branch or worktree: rearrange freely, then delete the branch instead of merging it.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\16_chapter_16_i_don_t_understand_the_code_well_enough_to_change\chapter.md
