# My Application Has No Structure

**You're here because:** nobody on the team, maybe including you, can describe the architecture in less than a wall of caveats, and new code lands wherever the last hack landed rather than where a design would put it.

## Strategy
Architecture erodes when it stops living in more than a few people's heads — a system too big to picture, a team stuck firefighting, or an architect too disconnected from the day-to-day code to notice drift. There's no one-shot fix; the remedy is a set of cheap, repeatable team habits that keep everyone's mental model honest and roughly in sync, so structure decays slower than it otherwise would and drift gets caught while it's still small.

## Decision path
1. If the team can't agree on what the architecture even is → run "telling the story of the system": one person explains it to another in a handful of sentences, as if the listener knows nothing. Force yourself to compress — the parts you're tempted to skip or caveat are usually the parts that don't fit a clean story, which is exactly the signal worth discussing.
2. If a design conversation is getting lost in abstraction → switch to Naked CRC: use blank cards (or sticky notes, or nothing but hand gestures) as stand-ins for live instances, not classes, and move them around while you narrate. Write nothing on them — the value is in the motion and relative position, not a diagram artifact.
3. If you're about to bolt a new feature onto an existing class because "the data's already there" → say out loud what you're about to do, then check it against the team's current story of the system. If the story now needs a new caveat to stay true, that's a signal the feature wants a different home, possibly a new abstraction.
4. If you keep hearing a concept in conversation that has no matching class or method → that's a missing abstraction; see `references/playbooks/class-too-big.md` and `references/playbooks/same-code-everywhere.md` for how to carve it out once you've named it.

## Key techniques
- Telling the story of the system — a forcing function: explain the architecture in a few sentences, notice what you had to omit to keep it short, and treat each omission as either an acceptable simplification or a design smell.
- Naked CRC — cards as instances (not classes), moved and overlapped by hand to narrate collaboration; nothing gets written down, so nothing outlives the conversation.
- Conversation scrutiny — listen for domain terms the team uses fluently that have no corresponding name in the code; that gap is usually a real, missing class waiting to be extracted.

## Pitfalls
- Treating the simplified "story" as a spec to enforce literally — it's a compass, not a contract; some caveats are legitimate expediencies.
- Doing this once and calling the architecture "documented" — the habit only works if it's repeated often enough to catch new drift.
- Assigning architecture to a single owner who isn't touching code day-to-day; the story diverges from reality the moment that person stops reading commits.

## Modern notes
- Architecture Decision Records (ADRs) capture the "story" durably between live retellings — useful as a record, but they don't replace the verbal exercise, which is what surfaces drift in the first place.
- C4-model diagrams or a living `docs/architecture.md` reviewed each quarter can substitute for a physical CRC session, provided someone still narrates it out loud rather than letting it go stale as a wiki page.
- Async teams can run "telling the story" as a recorded short video or a written 5-sentence summary in a PR description; the compression exercise matters more than doing it live.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\17_chapter_17_my_application_has_no_structure\chapter.md
