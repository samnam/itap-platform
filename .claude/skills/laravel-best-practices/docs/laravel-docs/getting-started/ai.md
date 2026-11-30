# AI Assisted Development

Source: https://laravel.com/docs/master/ai

## When to use

Give Cursor, Claude Code, Copilot, or similar agents Laravel-specific context. Install Boost so agents can inspect the app, search versioned docs, and follow framework conventions.

## Core API / commands / config

| Command / file | Purpose |
| --- | --- |
| `composer require laravel/boost --dev` | Install Boost (Laravel 10, 11, 12; PHP 8.1+) |
| `php artisan boost:install` | Detect IDE/agents; write MCP + guideline files |
| `.mcp.json` | MCP server config (safe to gitignore) |
| `CLAUDE.md` | Generated agent guidelines (safe to gitignore) |
| `boost.json` | Boost project config (safe to gitignore) |
| `.ai/guidelines/*` | Your extra `.blade.php` or `.md` guidelines |

Boost is an MCP server with 15+ tools, composable version-aware guidelines, and a docs API (17,000+ Laravel ecosystem snippets, filtered to installed package versions).

**MCP tools (as documented on this page)**

| Tool group | What agents can do |
| --- | --- |
| Application introspection | PHP/Laravel versions, packages, config, env keys |
| Database | Schema inspect, read-only queries |
| Routes | List routes, middleware, controllers, params |
| Artisan | Discover commands and arguments |
| Logs | App logs and browser console logs |
| Tinker | Run PHP in the app context |
| Documentation search | Version-specific Laravel ecosystem docs |

**Guidelines (auto-selected from installed packages):** Laravel core; Livewire 2.x / 3.x / 4.x; Inertia (React, Svelte, Vue); Tailwind 3.x / 4.x; Filament 3.x / 4.x; PHPUnit; Pest; Pint; and more.

**Agent skills:** on-demand modules (Livewire, Inertia, Tailwind, Pest, …). Loaded only when relevant. Installed when you opt into skills during `boost:install`, based on `composer.json`.

Agent setup for Cursor, Claude Code, Codex, Gemini CLI, GitHub Copilot, and Junie: Boost docs, [Set Up Your Agents](https://laravel.com/docs/master/boost#set-up-your-agents).

## Usage (compressed)

Laravel’s fixed folders and naming (controllers, migrations, form requests, middleware, Eloquent) make agents less likely to invent generic PHP. Boost turns a general agent into an app-aware Laravel helper.

1. `composer require laravel/boost --dev`
2. `php artisan boost:install` — pick IDE/agents. Boost writes `.mcp.json` and guideline files. It follows existing project conventions; it does not force style rules by default.
3. Optional: add `.ai/guidelines/*.md` or `*.blade.php`. They are merged in on install.
4. Generated `.mcp.json`, `CLAUDE.md`, and `boost.json` may be gitignored if each developer runs install locally.

Guidelines load up front (broad conventions). Skills load on demand (deep patterns for one stack). Docs search is not a generic web search; it is indexed to your package versions so agents are less likely to suggest dead APIs.

## Tips and tricks

- Install Boost on every Laravel 10–12 app you will edit with an agent.
- Keep custom rules in `.ai/guidelines/*` so `boost:install` always includes them.
- Gitignore generated MCP/guideline files if machines differ; commit them if the team shares one agent setup.
- Prefer Boost docs search over generic “Laravel how-to” prompts so answers match your versions.
- Opt into skills when the project uses Livewire, Inertia, Tailwind, or Pest, to keep default context smaller.

## Pitfalls

- Boost is a **dev** dependency. Do not require it in production.
- PHP must be 8.1+; apps older than Laravel 10 are not supported.
- Without Boost, agents often emit generic PHP that ignores Laravel file layout and naming.
- Guidelines are version-aware only after install detects packages. Re-run `boost:install` after adding Livewire, Inertia, Filament, etc.
- Ignoring generated files without running install on a new clone leaves agents without MCP and guidelines.

## Short examples

```shell
composer require laravel/boost --dev
php artisan boost:install
```

```text
.ai/guidelines/team-conventions.md
```

```markdown
# Team conventions
- Put HTTP types under app/Http.
- Use Form Requests for validation.
- Prefer Pest for new tests.
```
