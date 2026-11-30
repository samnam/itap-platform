# About test-guard

Background a guard pass does not need. Kept out of SKILL.md so a guard pass reads only the rules.

## What this skill does not do

- Review production code for its own sake — that is clean-code-guard's jurisdiction. This
  skill only touches production code where its design blocks a good test.
- Get untested, tangled legacy code into a test harness — that is the legacy-code skill.
  Use it first, then come back here to make the resulting tests worth keeping.
- Choose or configure a test runner, CI pipeline, or coverage tool.
- Test-strategy sign-off for safety-critical or regulated systems.

---

Distilled from *Unit Testing: Principles, Practices, and Patterns* by Vladimir Khorikov
(Manning, 2020), generalized beyond its C#/xUnit examples.
