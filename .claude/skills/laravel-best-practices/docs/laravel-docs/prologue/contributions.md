# Contribution Guide

Source: https://laravel.com/docs/master/contributions

Raw: https://raw.githubusercontent.com/laravel/docs/master/contributions.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Opening a Laravel bug, PR, or feature proposal.
- Choosing `12.x` vs `master` for a patch.
- Reporting a security issue (never a public GitHub issue).
- Matching Laravel PHPDoc / PSR style in framework PRs.

## Core API / commands

No framework Artisan surface. Process, branches, and style tools:

| Action | Where / how |
| --- | --- |
| Bug + fix | PR, **Ready for review** (not Draft); tests must pass |
| Draft PRs | Closed after a few days if inactive |
| DocBlock / PHPStan / IDE noise | **PR only** — do not file a GitHub issue |
| Support questions | Not GitHub issues (see channels below) |
| New features | [framework discussions](https://github.com/laravel/framework/discussions); be willing to write some of the code |
| Informal internals | Discord `#internals` (Taylor often weekdays 8am–5pm America/Chicago) |
| Bug fixes | Latest bug-fix branch — currently **`12.x`**. Never `master` unless the bug exists **only** in the upcoming release |
| Minor BC features | Latest stable — currently **`12.x`** |
| Major / breaking features | Always **`master`** (upcoming release) |
| Compiled CSS/JS | **Do not commit** (`resources/css`, `resources/js` in `laravel/laravel`). Maintainers generate those |
| Security | Email **taylor@laravel.com** only |
| Style | PSR-2 + PSR-4; [StyleCI](https://styleci.io/) fixes after merge |
| Conduct reports | taylor@laravel.com |

### Support channels (not the issue tracker)

[GitHub Discussions](https://github.com/laravel/framework/discussions) · [Laracasts](https://laracasts.com/discuss) · [Laravel.io](https://laravel.io/forum) · [Stack Overflow `laravel`](https://stackoverflow.com/questions/tagged/laravel) · [Discord](https://discord.gg/laravel) · [Larachat](https://larachat.co) · [IRC #laravel](https://web.libera.chat/?nick=artisan&channels=#laravel)

### First-party repos (master list)

| Project | Repo |
| --- | --- |
| Application skeleton | [laravel/laravel](https://github.com/laravel/laravel) |
| Art | [laravel/art](https://github.com/laravel/art) |
| Boost | [laravel/boost](https://github.com/laravel/boost) |
| Docs | [laravel/docs](https://github.com/laravel/docs) |
| Dusk | [laravel/dusk](https://github.com/laravel/dusk) |
| Cashier Stripe / Paddle | [cashier](https://github.com/laravel/cashier) · [cashier-paddle](https://github.com/laravel/cashier-paddle) |
| Echo | [laravel/echo](https://github.com/laravel/echo) |
| Envoy | [laravel/envoy](https://github.com/laravel/envoy) |
| Folio | [laravel/folio](https://github.com/laravel/folio) |
| Framework | [laravel/framework](https://github.com/laravel/framework) |
| Horizon | [laravel/horizon](https://github.com/laravel/horizon) |
| Passport | [laravel/passport](https://github.com/laravel/passport) |
| Pennant | [laravel/pennant](https://github.com/laravel/pennant) |
| Pint | [laravel/pint](https://github.com/laravel/pint) |
| Prompts | [laravel/prompts](https://github.com/laravel/prompts) |
| Reverb | [laravel/reverb](https://github.com/laravel/reverb) |
| Sail | [laravel/sail](https://github.com/laravel/sail) |
| Sanctum | [laravel/sanctum](https://github.com/laravel/sanctum) |
| Scout | [laravel/scout](https://github.com/laravel/scout) |
| Socialite | [laravel/socialite](https://github.com/laravel/socialite) |
| Telescope | [laravel/telescope](https://github.com/laravel/telescope) |
| Starter kits | [livewire](https://github.com/laravel/livewire-starter-kit) · [react](https://github.com/laravel/react-starter-kit) · [svelte](https://github.com/laravel/svelte-starter-kit) · [vue](https://github.com/laravel/vue-starter-kit) |

Browse open bugs (GitHub login required): issues labeled `bug` under `user:laravel`.

## Usage (compressed)

1. Reproduce with a small code sample. Prefer a PR that fixes it over an issue-only report.
2. Target **`12.x`** for fixes and BC features; **`master`** for breaking/upcoming work.
3. Mark the PR ready; keep tests green. Do not leave it as draft.
4. Skip compiled assets. Skip perfect style (StyleCI runs after merge).
5. PHPDoc: two spaces after `@param`, type, two spaces, `$var`. Drop `@param`/`@return` when native types already say the same thing. **Keep** `@param`/`@return` for generics (`array<int, T>`).

## Tips and tricks

- A bug report’s job is a **repro**, not a demand that maintainers jump on it.
- Feature ideas without implementation intent belong in Discussions, not a drive-by issue.
- Wrong-branch PRs waste review: `master` is the next major, not “latest stable”.
- Compiled-file PRs are a security footgun; maintainers will not review huge generated bundles.
- StyleCI means you can ignore bike-shedding indent in framework PRs.

## Pitfalls

- GitHub issues are **not** Laravel support. Use Discussions/Discord/forums.
- DocBlock/PHPStan nits filed as issues will be rejected; send a PR.
- Draft PRs get closed. “Ready for review” is the gate.
- Security on a public issue is wrong; email Taylor.
- Code of conduct (from Ruby’s): tolerate opposing views; no personal attacks; assume good intent; no harassment.

## Short examples

```php
/**
 * Register a binding with the container.
 *
 * @param  string|array  $abstract
 * @param  \Closure|string|null  $concrete
 * @param  bool  $shared
 * @return void
 *
 * @throws \Exception
 */
public function bind($abstract, $concrete = null, $shared = false)
{
    // ...
}
```

```php
/** Execute the job. */
public function handle(AudioProcessor $processor): void
{
    // native types → no redundant @param / @return
}
```

```php
/**
 * @return array<int, \Illuminate\Mail\Mailables\Attachment>
 */
public function attachments(): array
{
    return [Attachment::fromStorage('/path/to/file')];
}
```
