# Laravel Homestead

**Source:** [laravel.com/docs/master/homestead](https://laravel.com/docs/master/homestead) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/homestead.md) · Context7 `/websites/laravel_master`

## When to use

**Legacy.** Docs: Homestead is no longer actively maintained; use **[Sail](sail.md)** instead.

Use only if you already run Vagrant, need a full Ubuntu VM (PHP 5.6–8.3, Nginx, MySQL 8, Postgres 15, Redis, Mailpit, …), or cannot use Docker. Not Valet (macOS native) and not Sail (Docker).

## Core API

Config: `Homestead.yaml` (provider, folders, sites, services, features, ports, variables).

| Command | Role |
| --- | --- |
| `git clone …/homestead.git ~/Homestead` then `git checkout release` | Global install |
| `bash init.sh` / Windows `init.bat` | Create `Homestead.yaml` |
| `vagrant up` / `vagrant destroy` / `vagrant ssh` | Box lifecycle |
| `vagrant reload --provision` | Apply YAML/Nginx/alias changes |
| `vagrant box update` | Update the box |
| `composer require laravel/homestead --dev` + `php vendor/bin/homestead make` | Per-project `Vagrantfile` |
| `share homestead.test` (inside `vagrant ssh`) | ngrok share |
| `php5.6`–`php8.3` / `php56`–`php83` | CLI PHP version |

## Usage

Needs **Vagrant** plus **VirtualBox 6.1.x** or **Parallels** (Apple Silicon **requires Parallels**). Windows: enable VT-x; Hyper-V may block it.

Global: clone Homestead, checkout `release`, `init.sh`. Per project: Composer + `homestead make` so teammates `vagrant up` after clone.

Map **one app per folder** (not one huge `~/code`). Never mount `.` — Vagrant then skips `/vagrant`. Windows: full paths, not `~/`. NFS: `type: "nfs"` (Windows: `vagrant-winnfsd`).

Sites:

```yaml
sites:
    - map: homestead.test
      to: /home/vagrant/project1/public
      php: "8.3"
      schedule: true
```

Default type is `laravel`. After site changes: `vagrant reload --provision`. If provision is stuck: `vagrant destroy && vagrant up`.

Hosts: mDNS (`hostname: homestead` → `homestead.local`) or `/etc/hosts` (`192.168.56.56 homestead.test`). Windows mDNS needs Bonjour.

Services: enable/disable in YAML (`postgresql` vs `mysql`). Features: `minio`, `meilisearch`, `mongodb`, `webdriver`, … MariaDB **replaces** MySQL; keep the `mysql` Laravel driver.

Default forwarded: HTTP **8000→80**, HTTPS **44300→443**. Host DB clients: MySQL **33060**, Postgres **54320**, user/pass `homestead`/`secret`. **Inside** the VM use 3306/5432.

Mailpit: `MAIL_HOST=localhost`, `MAIL_PORT=1025`; UI `http://localhost:8025`. Minio: port 9600, keys `homestead`/`secretkey`, region `us-east-1`.

Share: `vagrant ssh` then `share homestead.test` (not `vagrant share` with many sites). HTTPS: `sshare`.

## Tips and tricks

- `backup: true` dumps DBs on `vagrant destroy`.
- Aliases file + `vagrant reload --provision`.
- Per-site PHP: `php: "7.1"` under `sites`.
- Dusk: `features: - webdriver: true`.

## Pitfalls

- **Unmaintained** — prefer Sail for new work.
- Mapping a giant tree kills shared-folder IO.
- Host vs guest DB ports: host 33060, app config 3306.
- Apple Silicon: Parallels only.
- `share` exposes the VM; Vagrant is not a hardened host.
- Xdebug slows PHP; `sudo phpdismod xdebug` when done.

## Short examples

```yaml
provider: virtualbox
folders:
    - map: ~/code/project1
      to: /home/vagrant/project1
sites:
    - map: homestead.test
      to: /home/vagrant/project1/public
services:
    - enabled: ["postgresql"]
    - disabled: ["mysql"]
```

```shell
vagrant up
vagrant ssh
share homestead.test -region=eu
```
