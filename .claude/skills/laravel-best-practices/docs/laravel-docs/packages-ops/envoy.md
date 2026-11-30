# Laravel Envoy

**Source:** [laravel.com/docs/master/envoy](https://laravel.com/docs/master/envoy) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/envoy.md) · Context7 `/websites/laravel_master`

## When to use

Run deployment / Artisan / restart tasks on **remote servers** with Blade-style scripts. Mac and Linux only; Windows via **WSL2**. Not a queue worker, not Docker, not a full CI system.

## Core API

| Piece | Role |
| --- | --- |
| `Envoy.blade.php` | App-root script: servers, tasks, stories, hooks |
| `@servers([...])` | Named SSH hosts (must be **one line**) |
| `@task('name', ['on' => ..., 'parallel' => true, 'confirm' => true])` | Shell on remotes |
| `@story('name')` | Named group of tasks |
| `@setup` / `@include` | Local PHP before tasks / require files |
| `@import('path')` | Merge another Envoy file |
| `@before` `@after` `@error` `@success` `@finished` | Local PHP hooks (not remote) |
| `@slack` `@discord` `@telegram` `@microsoftTeams` | Notify from `@finished` |

Commands:

```shell
composer require laravel/envoy --dev
php vendor/bin/envoy
php vendor/bin/envoy run deploy
php vendor/bin/envoy run deploy --branch=master
```

## Usage

Install as a **dev** Composer package. Binary: `vendor/bin/envoy`. Define `@servers` then `@task` bodies as shell. `on` selects servers. Default: serial per server; `'parallel' => true` runs them together.

CLI flags become Blade variables (`--branch=master` → `$branch`). Use `{{ $branch }}`, `@if`, loops inside tasks.

Stories list task names; `envoy run deploy` runs the story or a task of that name.

`'confirm' => true` prompts before destructive tasks.

Local machine: `@servers(['localhost' => '127.0.0.1'])`.

Hooks are **PHP executed locally**. `@before`/`@after`/`@error` get `$task`. `@finished` gets `$exitCode` (`null` or `>= 0`). `@success` only if every task succeeded.

Notifications sit in `@finished`: Slack webhook + `#channel` or `@user` (optional custom message); Discord webhook; Telegram bot id + chat id; Teams webhook (message, theme, options).

## Tips and tricks

- Import vendor Envoy files so packages can ship stories.
- `@include('vendor/autoload.php')` when `@setup` needs app classes.
- Keep deploy as a **story** (`update-code` then `install-dependencies`) so you can run pieces alone.
- Put `@slack` / `@discord` in `@finished`, not inside `@task` (hooks are local PHP).

## Pitfalls

- Native Windows is unsupported; use WSL2.
- `@servers` must stay on a **single line**.
- Parallel + `migrate --force` on multiple webs can race; migrate on one host.
- Hooks never run on the remote; they cannot `cd` on the server.
- Task failure is exit code `> 0`; `@error` then `@finished`.
- Slack needs the **full** Incoming Webhook URL.

## Short examples

```blade
@servers(['web' => ['user@192.168.1.1'], 'workers' => ['user@192.168.1.2']])

@task('restart-queues', ['on' => 'workers'])
    cd /home/user/example.com
    php artisan queue:restart
@endtask

@task('deploy', ['on' => ['web-1', 'web-2'], 'parallel' => true, 'confirm' => true])
    cd /home/user/example.com
    @if ($branch)
        git pull origin {{ $branch }}
    @endif
    php artisan migrate --force
@endtask

@story('deploy')
    update-code
    install-dependencies
@endstory

@finished
    @slack('webhook-url', '#bots')
    @telegram('bot-id','chat-id')
@endfinished
```
