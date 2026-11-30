# Encryption

Source: [Encryption](https://laravel.com/docs/master/encryption) · [raw](https://raw.githubusercontent.com/laravel/docs/master/encryption.md)

## When to use

Encrypt application secrets at rest (API tokens, third-party credentials) so they can be decrypted later. Laravel encrypts via OpenSSL using AES-256 and AES-128. Every encrypted value is signed with a MAC so the plaintext cannot be modified after encryption.

This is **not** password hashing. Passwords are one-way — use [hashing.md](hashing.md). Laravel also encrypts cookies and session cookies with the same key.

## Core API

| Piece | Role |
| --- | --- |
| `config/app.php` `key` | Encrypter key; driven by `APP_KEY` |
| `php artisan key:generate` | Builds a cryptographically secure key (PHP CSPRNG) |
| `Crypt` facade | Documented encrypter entry point |
| `Crypt::encryptString($value)` | Encrypt; OpenSSL **AES-256-CBC** + MAC |
| `Crypt::decryptString($payload)` | Decrypt; fails closed on tamper or wrong key |
| `Illuminate\Contracts\Encryption\DecryptException` | Thrown when decrypt cannot succeed |
| `APP_PREVIOUS_KEYS` | Comma-delimited previous keys for graceful rotation |

Installer typically sets `APP_KEY`. You must have a key before using the encrypter.

## Usage

Encrypt on write, decrypt on read. Store only ciphertext in the database.

**Encrypt.** `Crypt::encryptString` uses AES-256-CBC and attaches a MAC. The MAC prevents decrypting values a malicious user has altered.

**Decrypt.** `Crypt::decryptString` reverses that. If the MAC is invalid or the value cannot be decrypted, Laravel throws `DecryptException` — catch it.

**Rotate keys.** Changing `APP_KEY` logs out every authenticated session because Laravel encrypts every cookie, including the session cookie. Data encrypted with the old key also becomes unreadable.

Mitigation: list old keys in `APP_PREVIOUS_KEYS`. Encrypt always uses the **current** `APP_KEY`. Decrypt tries the current key first, then each previous key until one works. Users stay signed in while you re-encrypt stored values.

```ini
APP_KEY="base64:J63qRTDLub5NuZvP+kb8YIorGS6qFYHKVo6u7179stY="
APP_PREVIOUS_KEYS="base64:2nLsGFGzyoae2ax3EF2Lyq/hH6QghBGLIq5uL+Gp8/w="
```

## Tips and tricks

- Generate keys with `key:generate`, not a handmade string.
- Catch `DecryptException` at every decrypt site; tampered or wrong-key data is expected.
- Keep previous keys until sessions expire and encrypted columns have been rewritten under the new key.
- Multiple previous keys are allowed (comma-delimited).
- Encryption is for values you must read back (tokens, secrets). User passwords use `Hash::make`.

## Pitfalls

- Missing or weak `APP_KEY` breaks encryption, cookies, and sessions.
- Rotating `APP_KEY` without `APP_PREVIOUS_KEYS` logs everyone out and strands encrypted columns.
- Do not `Hash::make` data you need to decrypt, and do not `Crypt` user passwords.
- A thrown decrypt is a failed integrity check — treat the payload as untrusted.
- Ciphertext is not access control; still authorize who may decrypt.
- Docs show storing encrypted API tokens on the user model — still protect those rows.

## Short examples

```php
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

public function store(Request $request): RedirectResponse
{
    $request->user()->fill([
        'token' => Crypt::encryptString($request->token),
    ])->save();

    return redirect('/secrets');
}

try {
    $decrypted = Crypt::decryptString($encryptedValue);
} catch (DecryptException $e) {
    // invalid MAC, wrong key, or corrupt payload
}
```
