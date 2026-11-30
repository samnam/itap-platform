# Security

Source: [Laravel master docs — Security](https://laravel.com/docs/master)

Master is the upcoming-release documentation branch. APIs can still change. These files compress the official Security pages for coding agents — not a full copy.

Guards and providers identify who is logged in. Gates and policies decide what they may do. Email verification, encryption, hashing, and the password broker cover the rest of the stack.

| File | Official page | Use when |
| --- | --- | --- |
| [authentication.md](authentication.md) | [Authentication](https://laravel.com/docs/master/authentication) | Guards/providers, `Auth::attempt`, session vs token, login/logout, custom guards |
| [authorization.md](authorization.md) | [Authorization](https://laravel.com/docs/master/authorization) | Gates vs policies, `Gate::authorize`, `can` middleware, `@can` |
| [verification.md](verification.md) | [Email Verification](https://laravel.com/docs/master/verification) | `MustVerifyEmail`, signed verify links, `verified` middleware |
| [encryption.md](encryption.md) | [Encryption](https://laravel.com/docs/master/encryption) | `Crypt::encryptString` / `decryptString`, `APP_KEY`, key rotation |
| [hashing.md](hashing.md) | [Hashing](https://laravel.com/docs/master/hashing) | `Hash::make` / `check`, bcrypt/Argon2, `needsRehash`, `HASH_VERIFY` |
| [passwords.md](passwords.md) | [Resetting Passwords](https://laravel.com/docs/master/passwords) | Password broker, `Password::sendResetLink` / `reset`, token cleanup |

Raw sources: [authentication.md](https://raw.githubusercontent.com/laravel/docs/master/authentication.md), [authorization.md](https://raw.githubusercontent.com/laravel/docs/master/authorization.md), [verification.md](https://raw.githubusercontent.com/laravel/docs/master/verification.md), [encryption.md](https://raw.githubusercontent.com/laravel/docs/master/encryption.md), [hashing.md](https://raw.githubusercontent.com/laravel/docs/master/hashing.md), [passwords.md](https://raw.githubusercontent.com/laravel/docs/master/passwords.md).
