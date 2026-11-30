# Prompts

Source: https://laravel.com/docs/master/prompts

Raw: https://raw.githubusercontent.com/laravel/docs/master/prompts.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Interactive Artisan (or any CLI PHP) input: placeholders, validation, search, forms.
- Included with current Laravel. Other PHP apps: `composer require laravel/prompts`.
- Supported: macOS, Linux, **Windows with WSL**. Native Windows PHP falls back (Laravel configures fallbacks for you).

## Core API / commands

| Function | Role |
| --- | --- |
| `text`, `textarea`, `number`, `password` | Scalar input (`number` uses arrows) |
| `confirm` | Yes/no |
| `select`, `multiselect` | Fixed option lists |
| `suggest` | Text + suggestions |
| `search`, `multisearch` | Async filtered options (closure) |
| `pause` | “Press ENTER” |
| `form` | Sequential prompts, one result array |
| `note` / `info` / `warning` / `error` / `alert` | Messages |
| `table`, `spin`, `progress`, `clear` | Display / wait / iterate |
| `Prompt::fallbackWhen` / `fallbackUsing` | Non-Laravel or custom fallbacks |

Common args: `label`, `placeholder`, `default`, `hint`, `required` (bool or message), `validate` (closure → error string or `null`, **or** `['attr' => 'rules']`), `transform` (before validate).

## Usage (compressed)

```php
use function Laravel\Prompts\text;

$name = text(
    label: 'What is your name?',
    placeholder: 'E.g. Taylor Otwell',
    default: $user?->name,
    hint: 'This will be displayed on your profile.',
    required: true,
    transform: fn (string $value) => trim($value),
    validate: fn (string $value) => strlen($value) < 3
        ? 'The name must be at least 3 characters.'
        : null,
);
```

Laravel validator form: `validate: ['name' => 'required|max:255|unique:users']`.

`search` / `multisearch` closures receive the typed string and must return a list. Associative array → keys returned. When filtering values, use `array_values` / `->values()` so the list does not become associative. `scroll` caps visible rows (shrunk to terminal height).

```php
use function Laravel\Prompts\form;

$responses = form()
    ->text('What is your name?', required: true)
    ->password('What is the password?')
    ->submit();
```

`spin(callback:, message:)` needs **PCNTL** to animate; otherwise a static spinner. `progress` maps an iterable or manual `start` / `advance` / `finish`.

Fallbacks (non-Laravel): `Prompt::fallbackWhen(! $input->isInteractive() || windows_os() || app()->runningUnitTests())`. Per-class `TextPrompt::fallbackUsing` → Symfony Question Helper.

Tests (Artisan): `expectsPromptsInfo`, `expectsPromptsWarning`, `expectsPromptsError`, `expectsPromptsAlert`, `expectsPromptsIntro`, `expectsPromptsOutro`, `expectsPromptsTable`.

## Tips and tricks

- Keep labels/validation under ~74 chars (80-column terminals truncate).
- `required: 'Your name is required.'` customizes the message.
- `multisearch` `required: true` forces at least one selection.

## Pitfalls

- Native Windows (no WSL) cannot run the full TUI — fallbacks or WSL.
- `spin` without PCNTL looks frozen (static).
- Returning a filtered collection without `values()` makes `search` return keys.
- Fallbacks must be registered **per prompt class** outside Laravel.

## Short examples

```php
use function Laravel\Prompts\{info, table, pause};

info('Package installed successfully.');
table(headers: ['Name', 'Email'], rows: User::all(['name', 'email'])->toArray());
pause('Press ENTER to continue.');
```
