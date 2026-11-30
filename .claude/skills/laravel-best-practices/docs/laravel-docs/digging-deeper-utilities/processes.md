# Processes

Source: https://laravel.com/docs/master/processes

Raw: https://raw.githubusercontent.com/laravel/docs/master/processes.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Run shell commands from Laravel (Symfony Process wrapper).
- Pipe commands, run async, or fan out a pool.
- Fake subprocesses in tests (`Process::fake`).

## Core API

Facade: `Illuminate\Support\Facades\Process`.

| Method | Role |
| --- | --- |
| `run($command)` | Sync; waits; returns `ProcessResult` |
| `start($command)` | Async; `running()`, `wait()`, `id()`, `signal()` |
| `pipe(...)` | Stdout of one command into the next (sync) |
| `pool(...)` / `concurrently(...)` | Concurrent processes |
| `path` / `input` / `timeout` / `idleTimeout` / `forever` / `env` / `tty` / `quietly` | Options |

`ProcessResult`: `command()`, `successful()`, `failed()`, `output()`, `errorOutput()`, `exitCode()`, `throw()`, `throwIf()`, `seeInOutput()`.

Defaults: timeout **60s** → `ProcessTimedOutException`. `forever()` disables. `idleTimeout` is “no output for N seconds”. Inherited env; set a key to `false` to strip it. `quietly()` drops output to save memory. **TTY is not supported on Windows.**

## Usage

```php
$result = Process::run('ls -la');
$result->output();
Process::run('ls -la')->throw();

$result = Process::path(__DIR__)->timeout(120)->run('bash import.sh');
$result = Process::input('Hello World')->run('cat');
$result = Process::forever()->env(['IMPORT_PATH' => __DIR__])->run('bash import.sh');

Process::run('ls -la', function (string $type, string $output) {
    echo $output;
});
```

Pipeline:

```php
$result = Process::pipe(['cat example.txt', 'grep -i "laravel"']);
```

Async + pool:

```php
$process = Process::timeout(120)->start('bash import.sh');
$result = $process->wait();

[$first, $second, $third] = Process::concurrently(function (Pool $pool) {
    $pool->path(__DIR__)->command('ls -la');
    $pool->path(app_path())->command('ls -la');
    $pool->path(storage_path())->command('ls -la');
});
```

Tests:

```php
Process::fake();
Process::fake([
    '*' => Process::result(output: 'Test output', errorOutput: 'Test error output', exitCode: 1),
    'cat *' => Process::result(output: 'Test "cat" output'),
]);
Process::assertRan('bash import.sh');
Process::assertRan(fn (PendingProcess $p, ProcessResult $r) => $p->command === 'bash import.sh' && $p->timeout === 60);
Process::assertDidntRun('rm -rf /');
Process::assertRanTimes('bash import.sh', times: 1);
Process::preventStrayProcesses();
```

Unmatched fakes still run the real binary unless you `preventStrayProcesses()`. Async fakes: `Process::describe()->output('...')->exitCode(0)->iterations(3)`.

## Tips and tricks

- `concurrently()` = pool start + wait; destructure results.
- Name pipe/pool processes with `as('first')` so output callbacks get a key.
- `preventStrayProcesses()` in tests so real binaries never run.
- `throw()` only if you want non-zero exit to become `ProcessFailedException`.

## Pitfalls

- Default 60s timeout kills long imports unless you `timeout` / `forever`.
- `tty()` fails on Windows.
- Unfaked tests run **real** commands. Always `fake()` + consider `preventStrayProcesses()`.
- `quietly()` means `output()` will be empty — do not debug with it on.
- Pool `wait()` returns results keyed as added (or by `as()` name).

## Short examples

```php
$pool = Process::pool(function (Pool $pool) {
    $pool->path(__DIR__)->command('bash import-1.sh');
    $pool->path(__DIR__)->command('bash import-2.sh');
})->start();
$results = $pool->wait();
```
