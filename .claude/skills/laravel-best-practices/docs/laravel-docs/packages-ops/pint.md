# Laravel Pint

**Source:** [laravel.com/docs/master/pint](https://laravel.com/docs/master/pint) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/pint.md) · Context7 `/websites/laravel_master`

## When to use

PHP style fixer for Laravel apps. Opinionated wrapper around **PHP CS Fixer**. Ships with **new Laravel apps** — usually already installed. Not a static analyzer (no Psalm/PHPStan types). Not Prettier.

## Core API

```shell
composer require laravel/pint --dev   # older apps only
./vendor/bin/pint
./vendor/bin/pint --parallel
./vendor/bin/pint --parallel --max-processes=4
./vendor/bin/pint app/Models
./vendor/bin/pint app/Models/User.php
./vendor/bin/pint -v
./vendor/bin/pint --test
./vendor/bin/pint --diff=main
./vendor/bin/pint --dirty
./vendor/bin/pint --repair
./vendor/bin/pint --preset psr12
./vendor/bin/pint --config vendor/my-company/coding-style/pint.json
```

Config file (optional): project-root `pint.json`. Default preset: **`laravel`**. Also: `per`, `psr12`, `symfony`, `empty`.

Rules are PHP CS Fixer rules ([configurator](https://mlocati.github.io/php-cs-fixer-configurator)).

## Usage

No config required: Pint formats all `.php` files except `vendor`. `--parallel` is **experimental**; `--max-processes` caps cores (default: all).

| Flag | Behavior |
| --- | --- |
| (none) | Fix files, print what changed |
| `-v` | Extra detail |
| `--test` | Report only; **non-zero** if issues (CI check) |
| `--repair` | Fix **and** non-zero if anything changed |
| `--dirty` | Uncommitted Git changes only |
| `--diff=branch` | Files different from that branch (CI speed) |
| `--preset` | Override `pint.json` / default |

`pint.json`:

```json
{
    "preset": "laravel",
    "rules": {
        "simplified_null_return": true,
        "array_indentation": false,
        "new_with_parentheses": {
            "anonymous_class": true,
            "named_class": true
        }
    },
    "exclude": ["my-specific/folder"],
    "notName": ["*-my-file.php"],
    "notPath": ["path/to/excluded-file.php"]
}
```

`exclude` extra folders; `notName` glob; `notPath` exact path. `empty` preset + `rules` = from scratch.

CI (GitHub Actions): grant workflow **read and write**; `.github/workflows/lint.yml` — setup-php `tools: pint`, run `pint`, auto-commit (`stefanzweifel/git-auto-commit-action`). Docs sample uses PHP **8.4**.

## Tips and tricks

- `--test` on PRs; `--repair` if the job should fail after rewriting.
- `--diff=main` on large repos.
- Shared company style: `--config` pointing at a Composer package’s `pint.json`.
- Default Laravel preset matches framework style; do not invent a preset unless you must.

## Pitfalls

- `--parallel` is experimental — if CI flakes, drop it.
- `--test` does **not** write files; `--repair` does and still fails the job.
- Without `exclude`, generated folders besides `vendor` still get formatted.
- GitHub sample **commits** style fixes; that needs write permission, not just `pint --test`.
- Pint does not replace PHPStan; green Pint ≠ correct types.

## Short examples

```json
{ "preset": "psr12" }
```

```yaml
# .github/workflows/lint.yml (from docs)
- uses: shivammathur/setup-php@v2
  with:
    php-version: '8.4'
    tools: pint
- run: pint
```
