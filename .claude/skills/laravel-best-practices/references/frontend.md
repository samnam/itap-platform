# Frontend integration

Use for Laravel rendering, frontend boundaries, assets, and localization. Follow the
existing Blade/Livewire/Inertia/separate-client choice. Do not introduce a second
frontend architecture to implement an ordinary feature.

## Select the boundary

| Existing surface | Preserve |
| --- | --- |
| Blade | Controller/view data contract, layouts, components, form redirect/error flow |
| Livewire | Installed component API, lifecycle, authorization and server validation |
| Inertia | Page/component names, props, redirects, errors, shared data and adapter version |
| Separate SPA/API | Explicit API schema, auth/CORS/CSRF contract, independent client routing |
| Folio | Page-based routing convention and middleware; not a replacement for business services |

Laravel's broad frontend notes are not sufficient documentation for every Livewire,
Inertia, Vue, React, or Svelte API. Inspect installed packages and versioned project
documentation before using framework-specific component or form features.

## Blade and components

Prepare data before rendering; do not query from templates or component presentation
loops. Eager-load needed relationships and compute business decisions in PHP services
or appropriate model behavior. Simple presentation branching/formatting is valid.

Use escaped `{{ }}` for untrusted content. Raw output needs intentionally sanitized or
trusted HTML. When embedding data in JavaScript, use the supported safe encoder such
as `Js::from` in the correct context, not manually interpolated quoted JSON. Encoding
safe for a script is not automatically correct for every HTML attribute context.

Prefer components/partials for repeated UI with clear props and slots. Keep substantial
reusable JavaScript/CSS in assets, while preserving legitimate framework inline
directives, component scripts, and small initialization. Do not ban all inline code.

Use framework form helpers/directives for CSRF, spoofed HTTP methods, old input, and
validation messages. Authorization directives help presentation but do not enforce
server permissions. Avoid duplicate submissions and expose useful pending/error
states when asynchronous actions are introduced.

Avoid dynamic template code built from untrusted strings. Component render closures
must not interpolate raw attribute data into Blade source. Check reserved component
names when an apparently normal prop/method conflicts with framework internals.

Use view composers when multiple rendering paths genuinely share view data; ordinary
controller-passed data is simpler otherwise. Avoid global sharing that queries data
for every request when only one view needs it.

## Assets and rendering contracts

Use the project's build tool and lockfile scripts. New Laravel apps commonly use
Vite; maintaining an existing Mix app does not authorize a bundler migration.
Check entry points, manifest/hot-file resolution, deployment asset path, and SSR
requirements where relevant. Do not load both pipelines accidentally.

Do not expose server secrets through client environment variables or shared props.
Build-time client configuration is visible to browsers. Distinguish the dev server
origin, public assets, processed assets, and CDN URLs when diagnosing missing files.

An HTTP test may disable Vite when it tests only backend behavior, but this does not
verify that assets build or the page works. Run the relevant build/browser check
when frontend behavior or asset integration changes.

## Localization and dates

Use the application's translation convention for user-facing copy and validation
messages. Preserve language keys and placeholders; missing keys can display literally.
Pluralization rules depend on locale and may affect Eloquent table inference if the
global pluralizer is changed. Do not rename stored tables as a translation side effect.

Format display dates/numbers using the intended locale/timezone while preserving
machine-readable API formats. Check null and invalid data without hiding underlying
contract failures. Avoid translating internal enum values or database keys on storage.

## Verify the affected UI

Check successful submission, validation errors/old input, denied access, loading and
empty states when affected. For visible changes, inspect the rendered result at
relevant sizes; verify keyboard/focus and labels where new controls are added. Keep
backend authorization tests even when a button is hidden in the UI.

Sources: frontend/starter kits, views/Blade/Vite, localization, Folio/Precognition
topics in [the source map](source-map.md).
