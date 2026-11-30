# Hashing

Source: [Hashing](https://laravel.com/docs/master/hashing) · [raw](https://raw.githubusercontent.com/laravel/docs/master/hashing.md)

## When to use

Store user passwords (and similar secrets) with a slow, one-way hasher. The `Hash` facade supports **Bcrypt** and **Argon2**. Starter kits use bcrypt for registration and authentication. This is not reversible encryption — see [encryption.md](encryption.md).

Bcrypt is a good password hasher because its work factor is adjustable. As hardware gets faster, increase the cost. Slow hashing is intentional: it makes rainbow tables and brute-force slower.

## Core API

| Piece | Role |
| --- | --- |
| `HASH_DRIVER` | `bcrypt` (default), `argon`, `argon2id` |
| `php artisan config:publish hashing` | Publish full hasher config |
| `Hash::make($plain, $options = [])` | Create a hash |
| `Hash::check($plain, $hashed)` | Verify plain text against a hash |
| `Hash::needsRehash($hashed)` | True if work factor / algorithm is stale |
| `HASH_VERIFY` | Default on; `false` allows mixed algorithms on `check` |
| `BCRYPT_ROUNDS` | Bcrypt cost (also used by auth rehash — see [authentication.md](authentication.md)) |

Bcrypt `make` option: `rounds` (Laravel’s default is enough for most apps). Argon2 options: `memory`, `time`, `threads` (see PHP `password_hash`). Auth `attempt` can rehash automatically (`rehash_on_login` in published hashing config).

## Usage

On register or password change, persist `Hash::make($plain)` — never the plain password. `Auth::attempt` hashes internally for comparison; if you verify yourself (password confirm, custom login), use `Hash::check`.

**Work factor.** Raise bcrypt `rounds` (or Argon2 memory/time) over time. Then old hashes `needsRehash`. Rehash while you still have the plain text — typically during login — and save. Starter kits and `attempt` do this unless you set `rehash_on_login` to `false`.

**Algorithm verification.** `Hash::check` first confirms the hash was built with the app’s **current** algorithm. A mismatch throws `RuntimeException` (possible manipulation). That is correct when you do not change algorithms. During a bcrypt → argon2id migration, set `HASH_VERIFY=false` so old hashes still verify.

## Tips and tricks

- Slow is the point; do not drop cost in production to “speed up login”.
- Override only when needed: `Hash::make('password', ['rounds' => 12])` or Argon2 `memory` / `time` / `threads`.
- Publish `hashing` when `HASH_DRIVER` is not enough (rounds, rehash-on-login).
- You cannot rehash from an old hash alone — you need the user’s plain password.
- `check` is the verify API; do not compare hashes with `===`.

## Pitfalls

- Never `Crypt` a password you should hash, and never `Hash` a value you must decrypt.
- Do not hash the password **before** `Auth::attempt` — the framework hashes for you.
- Leaving `HASH_VERIFY` on while mixing algorithms throws `RuntimeException` on old hashes.
- `needsRehash` without saving the new hash leaves users on the old work factor.
- Custom user providers must `Hash::check` in `validateCredentials` and `Hash::needsRehash` in `rehashPasswordIfRequired`.

## Short examples

```php
use Illuminate\Support\Facades\Hash;

$request->user()->fill([
    'password' => Hash::make($request->newPassword),
])->save();

if (Hash::check('plain-text', $hashedPassword)) {
    // match
}

if (Hash::needsRehash($hashed)) {
    $hashed = Hash::make('plain-text');
}

$hashed = Hash::make('password', ['rounds' => 12]);
$hashed = Hash::make('password', [
    'memory' => 1024,
    'time' => 2,
    'threads' => 2,
]);
```

```ini
HASH_DRIVER=bcrypt
HASH_VERIFY=false
```

```shell
php artisan config:publish hashing
```
