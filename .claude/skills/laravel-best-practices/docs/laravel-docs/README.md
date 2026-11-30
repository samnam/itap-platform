# Laravel master docs — compressed skill references

Source: [Laravel documentation (master)](https://laravel.com/framework/docs/master). Master is the upcoming-release branch; APIs can still change.

Each folder is one topic (one generator). Each `.md` file is one official page: usage, APIs, tips, pitfalls — not a full copy of the docs.

When building the Laravel skill, link these from `SKILL.md` one level deep. Read only the file for the surface you are changing.

| Folder | Official TOC section | Pages |
| --- | --- | --- |
| [prologue](prologue/) | Prologue | Release notes, upgrade, contributions |
| [getting-started](getting-started/) | Getting Started | Install, config, AI, structure, frontend, starter kits, deploy |
| [architecture](architecture/) | Architecture Concepts | Lifecycle, container, providers, facades |
| [http](http/) | The Basics (HTTP) | Routing, middleware, CSRF, controllers, requests, responses, URLs, session |
| [views](views/) | The Basics (views) | Views, Blade, Vite |
| [validation-errors](validation-errors/) | The Basics (validation) | Validation, errors, logging |
| [digging-deeper-runtime](digging-deeper-runtime/) | Digging Deeper | Artisan, broadcasting, cache, concurrency, context, contracts, events, queues, rate limiting, scheduling |
| [digging-deeper-utilities](digging-deeper-utilities/) | Digging Deeper | Collections, files, helpers, HTTP client, localization, mail, notifications, packages, processes, search, strings |
| [security](security/) | Security | Auth, authorization, verification, encryption, hashing, passwords |
| [database](database/) | Database | DB, query builder, pagination, migrations, seeding, Redis, MongoDB |
| [eloquent](eloquent/) | Eloquent ORM | Models, relations, collections, casts, resources, serialization, factories |
| [ai](ai/) | AI | AI SDK, MCP, Boost |
| [testing](testing/) | Testing | Tests, HTTP, console, Dusk, database, mocking |
| [packages-app](packages-app/) | Packages (app) | Cashier, Fortify, Folio, Passport, Pennant, Precognition, Prompts, Sanctum, Scout, Socialite, Reverb |
| [packages-ops](packages-ops/) | Packages (ops/DX) | Envoy, Homestead, Horizon, Mix, Octane, Pint, Pulse, Sail, Telescope, Valet |

Also see [laravel-architecture.md](../laravel-architecture.md) and [laravel-best-practices.md](../laravel-best-practices.md) in the parent folder.
