# Localization

Source: https://laravel.com/docs/master/localization

Raw: https://raw.githubusercontent.com/laravel/docs/master/localization.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Translate UI / mail / validation copy.
- Switch locale per request (`App::setLocale`).
- Override a package’s language lines without editing vendor files.

## Core API / commands

Default locale: `config/app.php` `locale` (`APP_LOCALE`). Fallback: `fallback_locale` (`APP_FALLBACK_LOCALE`).

```shell
php artisan lang:publish
```

The skeleton has **no** `lang/` until you publish. That command creates `lang/` and Laravel’s default files.

| API | Role |
| --- | --- |
| `__($key, $replace = [])` | Translate; missing key returns the key |
| `trans()` | Same as `__` (also in [strings.md](strings.md)) |
| `trans_choice($key, $count, $replace = [])` | Pluralization |
| `App::setLocale($locale)` | Per-request locale |
| `App::currentLocale()` / `App::isLocale('en')` | Inspect |
| `Lang::stringable(fn (Money $m) => …)` | Format objects used as placeholders |
| `Pluralizer::useLanguage('spanish')` | Eloquent English→plural language |

Placeholders: `:name`. `:NAME` / `:Name` honor casing. `trans_choice` also accepts `:count` and a replacements array as the third argument.

## Usage

Two storage styles:

**Short keys** — PHP files per locale:

```text
/lang/en/messages.php
/lang/es/messages.php
```

```php
return ['welcome' => 'Welcome, :name'];
echo __('messages.welcome', ['name' => 'dayle']);
```

**JSON keys** — default English string as key (better for large apps):

```text
/lang/en.json
/lang/es.json
```

```json
{ "I love programming.": "Me encanta programar." }
```

```php
echo __('I love programming.');
```

Blade: `{{ __('messages.welcome') }}`.

Pluralization:

```php
'apples' => 'There is one apple|There are many apples',
'apples' => '{0} There are none|[1,19] There are some|[20,*] There are many',
echo trans_choice('messages.apples', 10);
'apples' => '{0} There are none|{1} There is one|[2,*] There are :count',
```

JSON files support the same `|` / range syntax.

Package overrides: `lang/vendor/{package}/{locale}/messages.php` — define only the lines you change.

ISO 15897 directories: `en_GB`, not `en-gb`.

```php
Lang::stringable(function (Money $money) {
    return $money->formatTo('en_GB');
});
```

## Tips and tricks

- JSON keys for product copy; PHP files for framework-style grouped keys (`validation`, `pagination`).
- Register `Lang::stringable` in `AppServiceProvider` when a third-party object lacks a useful `__toString`.
- `Pluralizer::useLanguage` supports `french`, `norwegian-bokmal`, `portuguese`, `spanish`, `turkish`.
- Override packages by filename under `lang/vendor/...`; untouched keys still load from the package.

## Pitfalls

- Missing translation → the **key** is returned (`messages.welcome` or the English sentence). Easy to ship untranslated strings.
- **Key / file conflicts:** `__('Action')` with `nl/action.php` present and **no** `nl.json` returns the **entire** PHP file array.
- After changing the pluralizer language, **set Eloquent table names explicitly**.
- `lang/` is not in a fresh app. Run `lang:publish` before adding files.
- Excess indentation is a Markdown-mail issue, not `__`, but JSON keys must match exactly (punctuation, spaces).

## Short examples

```php
use Illuminate\Support\Facades\App;

Route::get('/greeting/{locale}', function (string $locale) {
    if (! in_array($locale, ['en', 'es', 'fr'])) {
        abort(400);
    }
    App::setLocale($locale);
});
```
