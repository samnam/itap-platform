# Laravel Boost

Source: [laravel.com/docs/master/boost](https://laravel.com/docs/master/boost), [raw boost.md](https://raw.githubusercontent.com/laravel/docs/master/boost.md). Context7: `/websites/laravel_master`. Package: `laravel/boost` (dev). Agent Skills format: [agentskills.io](https://agentskills.io/home).

## When to use

Use Boost when coding agents (Cursor, Claude Code, Codex, Gemini CLI, GitHub Copilot, Junie) should follow Laravel ecosystem practices in *this* app: generated guidelines, on-demand skills, and an MCP server that inspects the project and searches hosted Laravel docs. Do not use this page to call OpenAI/Anthropic from app code ([ai-sdk.md](ai-sdk.md)) or to publish your own domain MCP API ([mcp.md](mcp.md)).

## Core API

| Piece | API |
| --- | --- |
| Install | `composer require laravel/boost --dev` then `php artisan boost:install` |
| Update | `php artisan boost:update` (guidelines + skills for current package versions) |
| Composer hook | `"post-update-cmd": ["@php artisan boost:update --ansi"]` |
| MCP process | `php artisan boost:mcp` — `command` `php`, `args` `["artisan", "boost:mcp"]` |
| Generated | `.mcp.json`, `boost.json`, `CLAUDE.md`, `AGENTS.md`, `junie/`, plus other agent files chosen at install |
| Custom guidelines | `.ai/guidelines/*` (`.blade.php` or `.md`); override by matching Boost’s path |
| Package guidelines | `resources/boost/guidelines/core.blade.php` |
| Custom skills | `.ai/skills/{skill-name}/SKILL.md`; override by matching skill name |
| Package skills | `resources/boost/skills/{skill-name}/SKILL.md` (`name` + `description` frontmatter) |
| Extra agent | extend `Laravel\Boost\Install\Agents\Agent`; contracts `SupportsGuidelines`, `SupportsMcp`, `SupportsSkills`; `Boost::registerAgent('customagent', CustomAgent::class)` |

**Boost MCP tools**

| Tool | Notes |
| --- | --- |
| Application Info | PHP & Laravel versions, database engine, ecosystem packages, Eloquent models |
| Browser Logs | Browser logs and errors |
| Database Connections | Available connections, including default |
| Database Query | Execute a query |
| Database Schema | Read schema |
| Get Absolute URL | Relative URI → absolute |
| Get Config | Config value by dot notation |
| Last Error | Last application log error |
| List Artisan Commands | Available Artisan commands |
| List Available Config Keys | Config keys |
| List Available Env Vars | Env var *keys* |
| List Routes | Application routes |
| Read Log Entries | Last N log entries |
| Search Docs | Hosted Laravel docs API, scoped to installed packages |
| Tinker | Arbitrary code in the application |

**Guidelines vs skills:** guidelines load up front (broad conventions); skills load on demand (Livewire, Pest, Inertia, …) to cut context bloat.

**Guideline packages:** Core & Boost (core); Laravel Framework (core, 10.x–12.x); Livewire (core, 2.x–4.x); Flux UI (core, free, pro); Folio; Herd; Inertia Laravel/React/Vue/Svelte (core, 1.x–2.x); MCP; Pennant; Pest (core, 3.x–4.x); PHPUnit; Pint; Sail; Tailwind CSS (core, 3.x–4.x); Livewire Volt; Wayfinder; Enforce Tests (conditional). `core` is version-agnostic advice.

**Skills (when you select skills at install, from `composer.json`):** `fluxui-development`, `folio-routing`, `inertia-react-development`, `inertia-svelte-development`, `inertia-vue-development`, `livewire-development`, `mcp-development`, `pennant-development`, `pest-testing`, `tailwindcss-development`, `volt-development`, `wayfinder-development`.

**Search Docs corpus (~17k items, embeddings):** Laravel Framework 10.x–12.x; Filament 2.x–5.x; Flux UI 2 Free/Pro; Inertia 1.x–2.x; Livewire 1.x–4.x; Nova 4.x–5.x; Pest 3.x–4.x; Tailwind CSS 3.x–4.x.

## Usage

1. Require `--dev`. Run `boost:install` (interactive: detect IDE/agents, write MCP config, guidelines, skills). Then enable the `laravel-boost` server in the agent.
2. **Cursor:** Command Palette → `/open MCP Settings` → toggle `laravel-boost`. **Copilot (VS Code):** MCP: List Servers → `laravel-boost` → Start server. **Junie:** MCP Settings → check `laravel-boost` → Apply. **Claude Code / Codex / Gemini CLI** usually auto-enable; otherwise: `claude mcp add -s local -t stdio laravel-boost php artisan boost:mcp`; `codex mcp add laravel-boost -- php "artisan" "boost:mcp"`; `gemini mcp add -s project -t stdio laravel-boost php artisan boost:mcp`.
3. After Composer upgrades, `php artisan boost:update` (or the `post-update-cmd` hook).
4. **Guidelines** always load. Add `.ai/guidelines/*.md` or `.blade.php`. To replace Boost’s Inertia React v2 form guidance: `.ai/guidelines/inertia-react/2/forms.blade.php`. Package authors: `resources/boost/guidelines/core.blade.php` — short overview, file layout, commands, `@verbatim` `<code-snippet name="…" lang="php">` examples. Loaded when users run `boost:install`.
5. **Skills** load when relevant. Selecting skills at install installs those matching `composer.json` (`livewire/livewire` → `livewire-development`). App domain: `.ai/skills/creating-invoices/SKILL.md`. Override `livewire-development` with `.ai/skills/livewire-development/SKILL.md` (applied on `boost:update`). Package skills: `resources/boost/skills/{name}/SKILL.md`; optional scripts/templates/references beside `SKILL.md`.
6. Unsupported IDE: subclass `Agent`, implement the contracts you need (see Boost’s `ClaudeCode.php`), `Boost::registerAgent` in `AppServiceProvider::boot`. The name appears in `boost:install`.

## Tips and tricks

- Keep deep Livewire/Pest/Inertia patterns in skills, not guidelines, so every prompt is not paying that token cost.
- Guidelines and skills tell the agent to call **Search Docs** instead of guessing APIs.
- `core` guidelines apply across versions; versioned files (e.g. Livewire 3.x) apply when that package version is installed.
- Third-party guideline Blade should stay short, actionable, and example-heavy. Skills need YAML `name` and `description`.

## Pitfalls

- Boost is a **dev** dependency. Composer alone does not write agent files — run `boost:install`.
- `.mcp.json`, `CLAUDE.md`, `AGENTS.md`, `junie/`, and `boost.json` are **regenerated** by `boost:install` and `boost:update`. Docs allow gitignoring them; do not hand-edit expecting persistence.
- Custom **guidelines** are included on `boost:install`. Custom **skills** are installed on `boost:update`. Package skills install on `boost:install` based on user preference.
- Tinker runs arbitrary application code. Database Query runs SQL. List Available Env Vars exposes keys, not values, but still treat Boost MCP as production-adjacent on shared apps.
- Search Docs only covers the hosted package/version table and *installed* packages.
- Manual MCP JSON must run `php artisan boost:mcp` from the project root so this app boots.
- `registerAgent` only adds an installer option; the editor still has to start `laravel-boost`.

## Short examples

```shell
composer require laravel/boost --dev
php artisan boost:install
php artisan boost:update
```

```json
{
  "mcpServers": {
    "laravel-boost": {
      "command": "php",
      "args": ["artisan", "boost:mcp"]
    }
  }
}
```

```php
use Laravel\Boost\Boost;
use Laravel\Boost\Contracts\SupportsGuidelines;
use Laravel\Boost\Contracts\SupportsMcp;
use Laravel\Boost\Contracts\SupportsSkills;
use Laravel\Boost\Install\Agents\Agent;

class CustomAgent extends Agent implements SupportsGuidelines, SupportsMcp, SupportsSkills {}

public function boot(): void
{
    Boost::registerAgent('customagent', CustomAgent::class);
}
```

```markdown
---
name: package-name-development
description: Build and work with PackageName features, including components and workflows.
---
# Package Name Development
## When to use this skill
Use this skill when working with PackageName features...
```
