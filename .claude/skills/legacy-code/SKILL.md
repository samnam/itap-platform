---
name: legacy-code
description: Methodology for safely changing legacy code — untested, old, tangled, or refactoring-hostile codebases. Use when working in code without tests, adding features to legacy systems, breaking dependencies to make code testable, dealing with monster methods or god classes, writing characterization tests, or when the user says "legacy", "no tests", "can't test this", "afraid to change", "spaghetti code", or "needs refactoring".
disable-model-invocation: true
---

# Working with Legacy Code

Legacy code is code without tests. Without tests you cannot know quickly and
verifiably whether a change preserved behavior — so the first job is almost
never the change itself; it is getting a safety net around the change point.

## Core doctrine

- Preserving existing behavior is the dominant concern of almost every change.
  Most of the code's behavior must stay identical; you touch a sliver.
- Two ways to work: **edit and pray** or **cover and modify**. Always prefer
  cover and modify; fall back to disciplined sprouting/wrapping only under
  real time pressure (see `references/playbooks/urgent-change-no-tests.md`).
- **Unit tests are fast and localized.** A test that touches the database,
  network, filesystem, or needs special environment setup is not a unit test —
  it can exist, but it will not give you the per-change feedback you need.
- To get tests in place you usually must break dependencies, and you must do
  that with the safest, most mechanical edits available — leaning on the
  compiler/typechecker, automated refactorings, and signature-preserving moves,
  because at this stage you have no tests to catch you.
- Better design (real DI, clean interfaces) is the *outcome* of this process,
  not a prerequisite. Accept temporarily uglier code (exposed seams, protected
  members, test-only constructors) as the price of getting covered.

## The Legacy Code Change Algorithm

Follow this order for any change in untested code:

1. **Identify change points** — where the code must change.
2. **Find test points** — where effects of the change can be observed
   (`references/playbooks/which-methods-to-test.md`; for many changes in one
   area find a pinch point: `references/playbooks/many-changes-in-one-area.md`).
3. **Break dependencies** — the minimal, safest edits that let you get the
   code into a test harness (pick from the technique catalog below).
4. **Write tests** — usually characterization tests that pin down current
   behavior (`references/playbooks/dont-know-what-tests-to-write.md`).
5. **Make the change and refactor** — now with feedback; prefer TDD for the
   new behavior (`references/playbooks/adding-a-feature.md`).

Read `references/core-concepts.md` for the underlying model: sensing vs
separation, fake/mock objects, and the seam model (object, preprocessing,
link seams).

## Symptom router

Match the situation, read only that playbook, and from it only the technique
files it points to. Do not bulk-load references.

| Situation | Playbook |
|---|---|
| Urgent change, no time to add tests | `references/playbooks/urgent-change-no-tests.md` |
| Every change takes forever (build/understanding lag) | `references/playbooks/changes-take-forever.md` |
| Adding a new feature to legacy code | `references/playbooks/adding-a-feature.md` |
| Can't construct the class in a test | `references/playbooks/cant-instantiate-in-test-harness.md` |
| Class constructs, but the method won't run in a test | `references/playbooks/cant-run-method-in-test-harness.md` |
| Where should tests go for this change? | `references/playbooks/which-methods-to-test.md` |
| Many changes in one area — test them all? | `references/playbooks/many-changes-in-one-area.md` |
| No spec — what should tests assert? | `references/playbooks/dont-know-what-tests-to-write.md` |
| Third-party library calls everywhere | `references/playbooks/library-dependencies.md` |
| The app is a thin shell over API/SDK calls | `references/playbooks/app-is-all-api-calls.md` |
| Can't understand the code enough to touch it | `references/playbooks/dont-understand-the-code.md` |
| No discernible architecture | `references/playbooks/no-structure.md` |
| Test scaffolding polluting production code | `references/playbooks/test-code-in-the-way.md` |
| Procedural / non-OO codebase (C, scripts, plain functions) | `references/playbooks/not-object-oriented.md` |
| God class — huge, keeps growing | `references/playbooks/class-too-big.md` |
| Same edit repeated in many places (duplication) | `references/playbooks/same-code-everywhere.md` |
| Monster method — hundreds of lines, can't test it | `references/playbooks/monster-method.md` |
| Fear of breaking things while editing | `references/playbooks/am-i-breaking-anything.md` |
| Team demoralized by the codebase | `references/playbooks/overwhelmed.md` |

## Dependency-breaking technique catalog

All in `references/techniques/`. Grouped by the problem they solve:

**Getting an instance created (separation):**
`parameterize-constructor.md`, `extract-interface.md`, `extract-implementer.md`,
`subclass-and-override-method.md`, `supersede-instance-variable.md`,
`adapt-parameter.md`, `primitivize-parameter.md`

**Neutralizing globals & singletons:**
`introduce-static-setter.md`, `encapsulate-global-references.md`,
`replace-global-reference-with-getter.md`

**Isolating a call inside a method (sensing):**
`extract-and-override-call.md`, `extract-and-override-getter.md`,
`extract-and-override-factory-method.md`, `parameterize-method.md`,
`expose-static-method.md`, `introduce-instance-delegator.md`

**Carving up big code:**
`extract-method.md`, `break-out-method-object.md`, `pull-up-feature.md`,
`push-down-dependency.md`

**Adding code without touching old code (time pressure):**
`sprout-method.md`, `sprout-class.md`, `wrap-method.md`, `wrap-class.md`

**Non-OO / compile-time / load-time seams (C, C++, dynamic languages):**
`link-substitution.md`, `replace-function-with-function-pointer.md`,
`definition-completion.md`, `template-redefinition.md`, `text-redefinition.md`

## Working rules for the agent

- Never refactor untested code beyond the mechanical minimum needed to get it
  under test. Sequence: cover first, then improve.
- Prefer compiler-checked/automated edits while uncovered; preserve signatures;
  make one intentional change at a time
  (`references/playbooks/am-i-breaking-anything.md`).
- When characterization reveals a bug, do not silently "fix" it — current
  behavior may be depended on. Surface it to the user and decide together.
- Respect the project's existing test framework and conventions; do not
  introduce new tooling to satisfy this skill.
- Modern stacks (DI containers, jest/vitest module mocks, pytest monkeypatch)
  often provide a seam without code surgery — check each technique file's
  "Modern notes" before doing manual surgery.
