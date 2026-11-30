# Console Tests

Source: https://laravel.com/docs/master/console-tests

Raw: https://raw.githubusercontent.com/laravel/docs/master/console-tests.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Assert an Artisan command’s exit code, stdout, questions, search prompts, confirmations, or tables.
- Enable `CommandStarting` / `CommandFinished` during tests.

## Core API

`$this->artisan('command')` returns a pending command you can chain. Pest uses `test()` closures; PHPUnit uses a Feature `TestCase` method. Same chain in both tabs.

| Method | Role |
| --- | --- |
| `assertExitCode($code)` / `assertNotExitCode($code)` | Exact exit status |
| `assertSuccessful()` / `assertFailed()` | `0` vs non-zero (docs: success is `0`) |
| `expectsQuestion($question, $answer)` | Mock `ask` / `choice` |
| `expectsSearch($label, search:, answers:, answer:)` | Laravel Prompts `search` / `multisearch` |
| `expectsConfirmation($question, 'yes'|'no')` | Yes/no confirm |
| `expectsOutput($text)` / `doesntExpectOutput($text)` | Full line; no-arg `doesntExpectOutput()` = no output at all |
| `expectsOutputToContain` / `doesntExpectOutputToContain` | Substring |
| `expectsTable($headers, $rows)` | Artisan `table` output |
| `WithConsoleEvents` | Dispatch console events in this test class |

## Usage (compressed)

Exit code:

```php
test('console command', function () {
    $this->artisan('inspire')->assertExitCode(0);
});
```

```php
public function test_console_command(): void
{
    $this->artisan('inspire')->assertExitCode(0);
}
```

Shortcuts: `assertSuccessful()`, `assertFailed()`, `assertNotExitCode(1)`.

Questions + output (same example in both Pest and PHPUnit tabs):

```php
$this->artisan('question')
    ->expectsQuestion('What is your name?', 'Taylor Otwell')
    ->expectsQuestion('Which language do you prefer?', 'PHP')
    ->expectsOutput('Your name is Taylor Otwell and you prefer PHP.')
    ->doesntExpectOutput('Your name is Taylor Otwell and you prefer Ruby.')
    ->assertExitCode(0);
```

Prompts search:

```php
$this->artisan('example')
    ->expectsSearch('What is your name?', search: 'Tay', answers: [
        'Taylor Otwell',
        'Taylor Swift',
        'Darian Taylor',
    ], answer: 'Taylor Otwell')
    ->assertExitCode(0);
```

No output / partial output:

```php
$this->artisan('example')->doesntExpectOutput()->assertExitCode(0);
$this->artisan('example')->expectsOutputToContain('Taylor')->assertExitCode(0);
```

Confirmation:

```php
$this->artisan('module:import')
    ->expectsConfirmation('Do you really wish to run this command?', 'no')
    ->assertExitCode(1);
```

Tables (headers, then row arrays — avoids matching the whole rendered table):

```php
$this->artisan('users:all')
    ->expectsTable(['ID', 'Email'], [
        [1, 'taylor@example.com'],
        [2, 'abigail@example.com'],
    ]);
```

Console events are **off** in tests by default. Enable:

```php
use Illuminate\Foundation\Testing\WithConsoleEvents;

pest()->use(WithConsoleEvents::class);
```

```php
class ConsoleEventTest extends TestCase
{
    use WithConsoleEvents;
}
```

## Tips and tricks

- Chain expectations, then end with `assertExitCode` / `assertSuccessful`.
- Use `expectsTable` instead of reconstructing ASCII tables in `expectsOutput`.
- `expectsSearch` is for Prompts `search` / `multisearch`, not plain `ask`.
- Pair with Feature tests + `RefreshDatabase` when the command writes to the DB ([database-testing.md](database-testing.md)).

## Pitfalls

- **Question text must match** what the command asks; a wording change fails `expectsQuestion`.
- `doesntExpectOutput('line')` is “this line must not appear”; `doesntExpectOutput()` with no args is “no output at all”.
- `CommandStarting` / `CommandFinished` will not fire unless `WithConsoleEvents` is on the class / `pest()->use()`.
- This page tests **your** Artisan commands via `$this->artisan()`, not a real shell.

## Short examples

```php
test('inspire succeeds', function () {
    $this->artisan('inspire')->assertSuccessful();
});
```

```php
$this->artisan('inspire')->assertFailed();
$this->artisan('inspire')->assertNotExitCode(1);
```
