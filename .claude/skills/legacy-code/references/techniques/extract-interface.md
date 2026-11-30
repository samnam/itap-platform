# Extract Interface

**Purpose:** the general-purpose way to decouple a class from a dependency — create an interface with only the methods actually used, then pass a fake implementer under test
**Enables:** both — sensing or separation, depending on which side of the relationship you target
**Safety:** the safest dependency-breaking technique available — each step keeps the system compiling, so a wrong step is caught immediately; the one exception is non-virtual instance methods in languages like C++

## Use when
- you need to substitute a fake for a parameter type or a collaborator, and the class is one you can modify
- default choice before reaching for `references/techniques/adapt-parameter.md` or `references/techniques/extract-implementer.md`

Three ways to do it: automated tool extraction (best, if available), incremental manual extraction (steps below — safest by hand), or batch cut/paste of several method declarations at once (faster, less safe, only worth it when builds are painfully slow).

## Steps
1. Create a new, empty interface with the name you want.
2. Make the source class implement it — safe, since the interface has no methods yet; compile/test to confirm.
3. Change the type at the one call site you care about (a parameter type or a field/variable type) to the new interface.
4. Compile; for each resulting error, add the missing method declaration to the interface and an implementation to your fake. Repeat until clean.

You don't need to cover the class's entire public surface — only what the compiler forces you to add.

## Example sketch
```java
interface EmailSender { void send(String to, String body); }
class SmtpMailer implements EmailSender { public void send(String to, String body) { ... } }
class Notifier {
    Notifier(EmailSender sender) { this.sender = sender; }   // was SmtpMailer
}
// test: new Notifier(new FakeEmailSender())
```

## Pitfalls
- Naming: don't default to an `I`-prefix unless it's already the codebase's convention — it creates a permanent, pervasive lie if the class ever stops being an interface, or a mixed I/non-I codebase if adopted halfway.
- If the ideal name is already taken by the class itself, use `references/techniques/extract-implementer.md` instead of inventing an awkward name.
- C++-specific trap: pulling a *non-virtual* method's signature into an interface makes it virtual, which can change which override runs for subclasses that redeclare the same signature — this doesn't happen in Java (everything's virtual) or C# (interfaces don't affect existing non-virtual call resolution).

## Modern notes
- TS/Go: structural typing means the "interface" you need might already be implicitly satisfied — declare the narrow type and use it directly, no class changes required.
- Java/C#: IDEs automate this as a built-in "Extract Interface" refactor.
- Python/JS: prefer `Protocol`/duck typing plus dependency injection over formally extracting an interface class.

## Related
`references/techniques/extract-implementer.md`, `references/techniques/adapt-parameter.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Extract Interface")
