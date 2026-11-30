# Release Notes

Source: https://laravel.com/docs/master/releases

Raw: https://raw.githubusercontent.com/laravel/docs/master/releases.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Pin `laravel/framework` and first-party packages.
- Check PHP and support windows before upgrading or staying on an old major.
- Decide whether a new major is a “code rewrite” or a maintenance bump.
- Pick a starter kit for a new app (Laravel 12+).

## Core API / commands

No Artisan commands on this page. Policy and Composer constraint:

| Item | Rule |
| --- | --- |
| Versioning | Semantic Versioning for Laravel and first-party packages |
| Major | About once a year, ~Q1; **may break** |
| Minor / patch | As often as weekly; **must not break** |
| App / package constraint | Always `^12.0` (caret), never a floating major |
| Named arguments | **Not** covered by Laravel BC; parameter names may change |
| Framework support | Bug fixes **18 months**, security **2 years** |
| Extra libraries | Only the **latest major** gets bug fixes |
| Databases | Also check versions supported in the database docs |

### Support table (from master)

| Version | PHP | Release | Bug fixes until | Security until |
| --- | --- | --- | --- | --- |
| 10 | 8.1–8.3 | 14 Feb 2023 | 6 Aug 2024 | 4 Feb 2025 |
| 11 | 8.2–8.4 | 12 Mar 2024 | 3 Sep 2025 | 12 Mar 2026 |
| 12 | 8.2–8.5 | 24 Feb 2025 | 13 Aug 2026 | 24 Feb 2027 |
| 13 | 8.3–8.5 | Q1 2026 | Q3 2027 | Q1 2028 |

Laravel 13 appears in the table only. The narrative on this page is still **Laravel 12**.

## Usage (compressed)

### Laravel 12 highlights

Laravel 12 continues 11.x: upstream dependency updates plus **new starter kits**. It is described as a **maintenance release** with **minimal breaking changes**. Most apps can move to 12 without application-code edits (still read [upgrade.md](upgrade.md)).

### New starter kits

| Kit | Stack |
| --- | --- |
| React / Svelte / Vue | Inertia 2, TypeScript, [shadcn/ui](https://ui.shadcn.com), Tailwind |
| Livewire | Flux UI (Tailwind) + Laravel Volt |
| All kits | Built-in auth: login, register, password reset, email verification |
| WorkOS AuthKit variant of each | Social login, passkeys, SSO; free up to 1 million MAU |

Docs: [starter kits](https://laravel.com/docs/master/starter-kits).

**Breeze and Jetstream no longer receive updates.** New apps should use the kits above.

## Tips and tricks

- Treat `^12.0` as the default Composer constraint for framework and first-party packages.
- Plan **one day or less** for a major upgrade; Laravel aims for that, not a multi-week rewrite.
- Prefer positional arguments (or your own wrappers) when calling framework methods if you care about BC. Named PHP arguments can break on a patch if Laravel renames a parameter.
- First-party add-ons (Cashier, Scout, …) only get bug fixes on their **latest major**. Pin and upgrade those on their own schedule.
- For a new UI, use the 12 starter kits, not Breeze/Jetstream.
- WorkOS kits are optional; default kits use Laravel’s own auth.

## Pitfalls

- **Master ≠ frozen 12.** The HTML page warns this is an upcoming version. Do not assume every 12.x patch note lives here.
- **Do not copy every historical changelog.** This page does not list 6.x–11.x feature dumps; it is versioning + support + current major.
- Laravel 10 is past both bug and security dates in this table. Laravel 11 is past bug-fix; security ended 12 Mar 2026.
- Minor/patch “never break” does **not** apply to named-argument parameter names.
- Choosing an old starter (Breeze/Jetstream) means no further upstream kit updates.

## Short examples

```json
{
    "require": {
        "php": "^8.2",
        "laravel/framework": "^12.0"
    }
}
```

```php
// Fragile: Laravel may rename $userId in a future release.
User::query()->find(userId: $id);

// Safer for framework calls: positional.
User::query()->find($id);
```
