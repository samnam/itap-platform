# Artisan Console

Source: [laravel.com/docs/master/artisan](https://laravel.com/docs/master/artisan) · [raw artisan.md](https://raw.githubusercontent.com/laravel/docs/master/artisan.md)

## When to use

Custom CLI entry points, one-off ops, Tinker REPL, calling commands from HTTP or other commands. Keep `handle` light and defer work to application services.

## Core API

| Surface | Role |
| --- | --- |
| `php artisan list` / `help {cmd}` | Discover commands |
| `make:command SendEmails` | Class in `app/Console/Commands` |
| `#[Signature]` / `#[Description]` | Name, args, options, help text |
| `$signature` | Route-like `{arg}` / `{--opt}` syntax (also valid) |
| `handle()` | Entry; container injects type-hints; return int exit code |
| `Isolatable` | Adds `--isolated`; cache lock so only one instance runs |
| `PromptsForMissingInput` | Ask for required args instead of erroring |
| `Artisan::command()` | Closure commands in `routes/console.php` |
| `Artisan::call` / `queue` / `callSilently` | Run from PHP |
| `$this->ask` / `secret` / `confirm` / `choice` / `anticipate` | I/O prompts |
| `Laravel\Prompts\{search,confirm}` | Rich prompts for missing input |

## Usage

Generate, then define signature + `handle`:

```php
#[Signature('mail:send {user}')]
#[Description('Send a marketing email to a user')]
class SendEmails extends Command
{
    public function handle(DripEmailer $drip): void
    {
        $drip->send(User::find($this->argument('user')));
    }
}
```

Signature tokens: `{user}` required, `{user?}` optional, `{user=foo}` default, `{user*}` array, `{--queue}` boolean switch, `{--queue=}` value, `{--queue=default}` option default, `{--Q|queue=}` shortcut (`-Qdefault`), `{user : desc}` description.

Closure command:

```php
Artisan::command('mail:send {user}', function (DripEmailer $drip, string $user) {
    $drip->send(User::find($user));
})->purpose('Send drip e-mails to a user');
```

Isolation: `implements Isolatable` then `php artisan mail:send 1 --isolated` (or `--isolated=12` for a custom skip exit code). Override `isolatableId()` / `isolationLockExpiresAt()` (default lock TTL is one hour if the process dies).

Missing-input prompts: `implements PromptsForMissingInput`; customize with `promptForMissingArgumentsUsing()` (string, `[question, placeholder]`, or a Prompts closure). Use `afterPromptingForMissingArguments()` to prompt options only when args were prompted.

```php
protected function promptForMissingArgumentsUsing(): array
{
    return [
        'user' => ['Which user ID should receive the mail?', 'E.g. 123'],
    ];
}

protected function afterPromptingForMissingArguments(InputInterface $input, OutputInterface $output): void
{
    $input->setOption('queue', confirm(label: 'Would you like to queue the mail?', default: $this->option('queue')));
}
```

Programmatic: `Artisan::call('mail:send', ['user' => $id, '--queue' => 'default'])` or a full string `Artisan::call('mail:send 1 --queue=default')`. Array options: `'--id' => [5, 13]`. Boolean flags: `'--force' => true`. `Artisan::queue(...)` plus `onConnection` / `onQueue`. Extra commands: `->withCommands([...])` in `bootstrap/app.php`. `$this->call` / `callSilently` from another command.

## Tips and tricks

- `php artisan tinker` — do not use `dispatch()` in Tinker; use `Bus::dispatch` or `Queue::push` (GC-dependent dispatch).
- Output: `info`, `error`, `line`, `warn`, `table`, `withProgressBar`, `newLine`.
- `$this->fail('msg')` exits immediately with code `1`. Returning nothing from `handle` is `0`.
- `trap(SIGTERM, ...)` for graceful shutdown loops.
- `php artisan stub:publish` to customize `make:*` stubs.
- Events: `ArtisanStarting`, `CommandStarting`, `CommandFinished`.

## Pitfalls

- `Isolatable` needs a lock-capable default cache (`memcached`, `redis`, `dynamodb`, `database`, `file`, `array`) and a shared cache across servers. Skipped isolated runs still exit `0` unless you pass `--isolated=N`.
- Tinker allow-list is small (`clear-compiled`, `down`, `env`, `inspire`, `migrate`, …); add others in `tinker.php` `commands`.
- Sail: `./vendor/bin/sail artisan …`, not host PHP.
- Commands auto-register from `app/Console/Commands`; extra dirs need `withCommands`.

## Short examples

```php
protected $signature = 'mail:send
                        {user : The ID of the user}
                        {--Q|queue= : Queue name}';

$name = $this->ask('What is your name?', 'Taylor');
$password = $this->secret('What is the password?');
if ($this->confirm('Do you wish to continue?', true)) { /* ... */ }
$name = $this->choice('What is your name?', ['Taylor', 'Dayle'], $defaultIndex);
$name = $this->anticipate('What is your name?', ['Taylor', 'Dayle']);

$exit = Artisan::call('migrate:refresh', ['--force' => true]);
$this->callSilently('mail:send', ['user' => 1, '--queue' => 'default']);
$this->info('The command was successful!');
```
