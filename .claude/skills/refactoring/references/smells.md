# Code Smells Catalog (Chapter 3)

Source: Fowler & Beck, *Refactoring* (2nd ed.), Chapter 3. Smells are **diagnostic triggers**, not precise metrics — use human judgment about degree. Each entry: symptoms → suggested refactorings (names only; full mechanics live in `catalog/`).

The chapter's one real diagram (a lightbulb "tip" icon marking the comments callout) has no diagram content worth copying; its message is captured under **Comments** below.

## Mysterious Name

**Symptoms:** a function, variable, class, or module name doesn't make its purpose obvious; you have to read the body to know what it does. Naming is one of the two genuinely hard problems in programming — expect to revisit names often.

**Suggested refactorings:** Change Function Declaration, Rename Variable, Rename Field.

*Note:* struggling to find a good name is itself a signal of a deeper design problem, not just a labeling problem.

## Duplicated Code

**Symptoms:** the same code structure appears in more than one place — same-class methods, sibling subclasses, or unrelated modules.

**Suggested refactorings:** Extract Function (same class); Slide Statements (to line up near-duplicates before extracting); Pull Up Method (duplicate logic in sibling subclasses).

## Long Function

**Symptoms:** a function that takes real effort to read top-to-bottom; typically accumulated many responsibilities. Short, well-named functions age better than long ones.

**Suggested refactorings:** Extract Function (the default move — nearly always applicable); Replace Temp with Query, Introduce Parameter Object, Preserve Whole Object (when too many locals/params block extraction); Replace Function with Command (when extraction is still unwieldy after the above); Decompose Conditional (complex conditionals); Extract Function on each branch of a large `switch`; Replace Conditional with Polymorphism (same switch repeated elsewhere); Split Loop (a loop doing two jobs, hard to name).

*Heuristic:* if you feel the urge to write a comment explaining a chunk, extract that chunk into a function named after the comment instead.

## Long Parameter List

**Symptoms:** a function signature with many parameters, hard to call correctly, hard to remember the order/meaning of.

**Suggested refactorings:** Replace Parameter with Query (derive one param from another already-passed param); Preserve Whole Object (pass the source object instead of several of its fields); Introduce Parameter Object (group parameters that travel together); Remove Flag Argument (split a boolean-dispatch parameter into separate functions); Combine Functions into Class (when several functions share the same parameter set — turn shared params into fields).

## Global Data

**Symptoms:** data reachable and mutable from anywhere (globals, class variables, singletons) — bugs appear as "spooky action at a distance" with no traceable mutation site.

**Suggested refactorings:** Encapsulate Variable (always the first move — wrap access so mutation sites become discoverable), then narrow its scope as much as possible.

*Note:* immutable global data is comparatively safe; the danger is proportional to *mutable* exposure and its "dose" (how much of it, how widely shared).

## Mutable Data

**Symptoms:** updates to shared data cause distant, hard-to-reproduce failures because some other part of the system expected the old value.

**Suggested refactorings:** Encapsulate Variable (funnel updates through narrow functions); Split Variable (a variable reused for two different purposes); Slide Statements + Extract Function (separate side-effect-free code from the mutation); Separate Query from Modifier (APIs: don't force callers into side effects they didn't ask for); Remove Setting Method (shrink a variable's mutability surface as soon as possible); Replace Derived Variable with Query (data that's actually computable shouldn't be stored/mutated at all); Combine Functions into Class / Combine Functions into Transform (limit how much code can touch a variable as its scope grows); Change Reference to Value (replace-the-whole-structure instead of mutating it in place).

## Divergent Change

**Symptoms:** one module gets modified for *multiple, unrelated reasons* — "I touch these 3 functions for a new database, these 4 for a new financial instrument." Signals mixed contexts that should live in separate modules.

**Suggested refactorings:** Split Phase (when the two contexts form a natural sequence, e.g., fetch-then-process); Move Function into freshly created modules (when there's back-and-forth between the contexts); Extract Function first (if a single function itself mixes both concerns) then move; Extract Class (when the modules in question are classes).

## Shotgun Surgery

**Symptoms:** the mirror image of Divergent Change — a *single* conceptual change requires touching *many* different modules/classes, each with a small edit. Easy to miss one.

**Suggested refactorings:** Move Function, Move Field (pull the scattered pieces into one module); Combine Functions into Class (functions sharing data); Combine Functions into Transform (functions enriching the same data structure); Split Phase (combine outputs for one consuming phase). Tactic: when logic is poorly separated, Inline Function/Inline Class first to consolidate into one (temporarily large) place, then re-extract sensibly.

## Feature Envy

**Symptoms:** a function in module A spends more time calling getters/using data on module B than working with its own module's data.

**Suggested refactorings:** Move Function (move the whole envious function to where the data lives); Extract Function + Move Function (when only *part* of a function is envious). Heuristic when several modules are involved: move to whichever module holds most of the data used.

*Exception:* Strategy, Visitor, and Self Delegation patterns deliberately place behavior away from its data to combat Divergent Change — recognize these as intentional design, not smell.

## Data Clumps

**Symptoms:** the same group of 3-4 data items keeps showing up together — as fields in multiple classes, or as parameters across many signatures. Test: delete one of the items — if the others stop making sense alone, it's a clump.

**Suggested refactorings:** Extract Class (turn field clumps into an object — prefer a real class over a plain record, since it becomes a home for related behavior found via later Feature Envy fixes); Introduce Parameter Object / Preserve Whole Object (slim down parameter lists once the class exists).

## Primitive Obsession

**Symptoms:** using raw ints/floats/strings for domain concepts that deserve their own type (money, coordinates, ranges, phone numbers = "stringly typed" data); range checks like `a < upper && a > lower` scattered everywhere instead of a `Range` type.

**Suggested refactorings:** Replace Primitive with Object; Replace Type Code with Subclasses + Replace Conditional with Polymorphism (when the primitive is a type code driving conditionals); Extract Class + Introduce Parameter Object (when primitives cluster as Data Clumps).

## Repeated Switches

**Symptoms:** the *same* conditional switching logic (a `switch`/`case`, or an `if/else` cascade) reappears in multiple places. Adding a new case means finding and updating every occurrence.

**Suggested refactorings:** Replace Conditional with Polymorphism.

*Nuance:* a single, one-off conditional is not automatically a smell — first-edition "switch statements" smell was renamed/narrowed because polymorphism is now well understood; the problem is specifically *repetition* of the same switch, not conditionals in general.

## Loops

**Symptoms:** explicit `for`/`while` loops where a first-class collection pipeline (filter/map/reduce) would show the transformation more directly.

**Suggested refactorings:** Replace Loop with Pipeline.

## Lazy Element

**Symptoms:** a program element (function, class) that doesn't earn its structural overhead — a function whose name says no more than its one-line body, a class that boils down to a single method. Often left over after refactoring shrank its responsibilities, or a growth that never happened.

**Suggested refactorings:** Inline Function; Inline Class; Collapse Hierarchy (for an inheritance level that's no longer pulling weight).

## Speculative Generality

**Symptoms:** hooks, parameters, abstract classes, or delegation added for an imagined future need that never arrived ("we might need this someday"); adds comprehension cost with no current payoff. Tell-tale sign: the only caller of a function/class is a test.

**Suggested refactorings:** Collapse Hierarchy (unused abstract classes); Inline Function / Inline Class (unnecessary delegation); Change Function Declaration (strip unused parameters); if only tests use it, delete the test and apply Remove Dead Code.

## Temporary Field

**Symptoms:** an object field that's only populated/valid under certain circumstances; reading the code to figure out *why* the field sometimes has no meaning is confusing.

**Suggested refactorings:** Extract Class (give the temporary-field group its own home); Move Function (move the logic that concerns those fields into the new class); Introduce Special Case (replace "is this field valid?" conditionals with a dedicated null/special-case class).

## Message Chains

**Symptoms:** `a.getB().getC().getD()...` — the caller is tightly coupled to the navigation path; any change to an intermediate relationship breaks it.

**Suggested refactorings:** Hide Delegate (at one or more points in the chain); prefer Extract Function + Move Function to relocate the *use* of the final object closer to where the chain starts, rather than hiding every link (which just creates Middle Man everywhere).

## Middle Man

**Symptoms:** the flip side of over-applied encapsulation — a class where most methods just delegate to another object, adding no value of its own.

**Suggested refactorings:** Remove Middle Man (talk to the real object directly); Inline Function (a few non-pulling-weight delegating methods); Replace Superclass with Delegate / Replace Subclass with Delegate (when the middle man carries some real behavior worth preserving while removing the inheritance/delegation overhead).

## Insider Trading

**Symptoms:** modules trade data/knowledge with each other more than their boundary should allow — excess coupling "by the coffee machine." Inheritance is a common source: subclasses know more about parents than parents would like.

**Suggested refactorings:** Move Function, Move Field (reduce the need to chat); Hide Delegate (interpose a regulated intermediary) or extract a third module for shared concerns; Replace Subclass with Delegate / Replace Superclass with Delegate (when inheritance itself is the collusion mechanism).

## Large Class

**Symptoms:** a class trying to do too much — shows up as too many fields and/or too much code, which breeds internal duplication.

**Suggested refactorings:** Extract Class (group related variables — common prefixes/suffixes hint at natural groupings); Extract Superclass or Replace Type Code with Subclasses (when the grouping fits an inheritance shape); for code-heavy classes, look at what subsets of features different **clients** actually use — each subset is a candidate for its own Extract Class / Extract Superclass / Replace Type Code with Subclasses.

## Alternative Classes with Different Interfaces

**Symptoms:** classes that could substitute for one another (same conceptual role) but expose different method names/signatures, blocking polymorphic substitution.

**Suggested refactorings:** Change Function Declaration (align method signatures); Move Function (relocate behavior until protocols actually match); Extract Superclass (if aligning still leaves duplication).

## Data Class

**Symptoms:** a class that's only fields + getters/setters, no real behavior — a dumb data holder, often manipulated in excess detail by its clients. Public fields are the most acute form.

**Suggested refactorings:** Encapsulate Record (immediately, if fields are public); Remove Setting Method (any field that shouldn't change after construction); Move Function (pull client behavior that "belongs" with this data into the class); Extract Function first if only part of a client function can be moved.

*Exception:* an **immutable result record** (e.g., the intermediate structure from a Split Phase) is a legitimate, healthy Data Class — no need to encapsulate fields that never change, and derived info can be plain fields rather than computed getters.

## Refused Bequest

**Symptoms:** a subclass uses only a small part of what it inherits from its parent.

**Suggested refactorings:** Push Down Method + Push Down Field (move the unused-by-this-subclass members to a new sibling class so the parent holds only what's truly common) — **but only when the smell is actually strong**; this is usually faint and fine to leave (reuse-via-inheritance is a legitimate reason to subclass). It's a stronger smell when the subclass also rejects the parent's *interface* (not just its implementation) — in that case, don't fiddle with the hierarchy; instead apply Replace Subclass with Delegate or Replace Superclass with Delegate.

## Comments

**Symptoms:** heavy commenting used as a "deodorant" over code that's hard to understand on its own — the presence of a thick comment is itself a smell that something underneath needs refactoring.

**Suggested refactorings:** Extract Function (a comment explaining a block → name the block instead); Change Function Declaration (a comment on an already-extracted function → the function just needs a better name); Introduce Assertion (a comment stating a required system state → make the assumption executable).

*Legitimate use of comments:* explaining *why* you did something, flagging uncertainty/TODOs for future readers — comments are a sweet smell when used for genuine intent/warnings, not as a substitute for clear code.
