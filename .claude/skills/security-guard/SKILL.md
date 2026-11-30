---
name: security-guard
description: "Check code at a trust boundary before it ships: name what crosses in and what is at stake, walk the rules that apply, and report each hole with how it would be used and the fix. Not a full security audit or a penetration test."
disable-model-invocation: true
---

# security-guard

Code that reads input the app did not make is where a stranger gets in. This guard runs on such code after it is written or changed. It finds holes; it does not make the product's choices.

Adapted from the `security-and-hardening` skill of addyosmani/agent-skills (MIT), with rules for phone apps and web views added.

## When it applies

A changed file is at a trust boundary when it does any of these: signs a user in or keeps a session; handles money, credits or a plan; shows HTML or runs script it did not write (a web view, a card template, a preview); reads a file or archive a user picked or an import fetched; opens from a link or a notification; serves a backend route; calls a model with text a user or a document supplied; stores or sends personal data; grants access (an app permission, an entitlement, a token or key scope, a database or cloud role, an allowed origin).

## The pass

1. **Name the boundary, in three lines** before reading for holes: what crosses in (and who controls it), what is worth stealing or breaking behind it (accounts, other users' data, money or credits, the device's files), and the one thing an attacker would try first.
2. **Walk the rules below** that fit the boundary. Skip the others.
3. **Report each hole** with its place (`file:line`), how it would be used (who sends what, and what they get), the fix, and what the fix changes for an honest user.

A fix goes in right away only when it changes nothing for any honest input: a secret moved out of the code, a value encoded on output, a query given its parameters. Everything else is a question for the user: what is accepted, who may do what, what is stored, limits, new sign-in steps. When unsure, ask.

## Rules

**Input**
- Check input where it enters, against an allowed shape: type, length, range, the values an enum allows. Code after the check uses only the checked value.
- A check in the app is a convenience. The server checks again, as if the app did not exist.

**Queries and commands**
- Never build SQL, a shell command or a file path by joining strings with input. Use the query builder's parameters.

**HTML, script and web views**
- HTML or script the app did not write is hostile: a card template, an imported deck, a pasted note. Show it where it can't reach the app: no bridge call that does something for the user without a check on what was asked, no access to local files or other pages' storage, no navigation outside an allowed list, links opened in the system browser.
- Each message from the page to the app is input: check its shape, and never let it name a file, a query or a function to run.
- Text put into a page is encoded for the place it lands in (HTML, an attribute, script, a URL).

**Files and archives**
- A file's name and extension prove nothing. Cap the size before reading, and check the content when it matters.
- An archive entry's path is input: reject one that leaves the target folder (`../`, an absolute path), and cap the number and total size of entries.
- Before a delete, move or overwrite, the path must lie inside the folder the app owns, however it was built.

**Sign-in, sessions and secrets**
- The server checks on every request that this user may touch this exact thing, not only that someone is signed in.
- Tokens live in the platform's secure storage (Keychain, Keystore), never in plain preferences, logs or crash reports.
- An app's bundle keeps no secret: a key shipped in the app is public. Secrets stay on the server and come from the environment, never from the repository.
- Passwords are hashed with a slow hash (argon2, scrypt, bcrypt). Sign-in and reset routes are rate limited.
- An access check that can't finish denies: an error, a timeout, a missing value or a role it does not know means no, never yes. Access is allowed by a rule that names it, not by the absence of a rule against it.

**Grants**
- Each grant is the narrowest that does the job: an app permission or entitlement, a token or API key scope, a database or cloud role, an allowed origin. No wildcard, no admin role for a read, no permission asked before the feature that needs it runs.
- A new or widened grant is always a question for the user, with what it lets a stolen token or a hostile page do. A grant nothing uses any more is removed.

**Network and server**
- HTTPS only; a certificate error is never ignored.
- A URL the user influences (an import address, a webhook, a link preview) can point at the server's own network: allow the scheme and host, refuse private addresses, follow no redirects.
- Errors sent to a client say nothing about the inside. CORS names its origins. Limits exist on what one account or address can ask for.

**Money and credits**
- The server decides what was paid for and what it costs; the app only asks. A price, a credit count or a plan sent by the app is input.
- An action that spends is safe to receive twice.

**Personal data**
- Collect only what a stated purpose needs. Keep it out of logs and analytics. A user's data can be found and erased, backups and copies included.

**AI features**
- A model's output is input: never into a query, a shell, a file path or a page without the checks above.
- Text given to a model (a user's file, a web page) can carry instructions. What the model may do is enforced in code, not in the prompt; no secret and no other user's data goes into the context.
- Each account has a limit on what a model call can cost.

**Dependencies**
- A new package is read before it is added: who owns it, how old it is, what it runs at install. The lock file is committed, and a version bump is a change someone else wrote: read its notes.

## Never

- A secret, a key or a real user's data in the repository, a test or a screenshot.
- `eval`, or script built from input.
- A check turned off "for now": a certificate check, a signature check, an allowed-origin list.
- A security fix that is only a comment saying to be careful.

## Report

```
### Security pass
Boundary: <what crosses in, what is at stake, the first thing to try>
- Hole: <what> — file:line — used by: <who sends what, and what they get> — fix: <...> — changes for users: <nothing | ...>
- Checked and fine: <what you looked at and why it holds>
- Not checked: <what this pass could not see, such as the server's settings>
```

A pass with no holes says what it checked. It never says the code is secure.
