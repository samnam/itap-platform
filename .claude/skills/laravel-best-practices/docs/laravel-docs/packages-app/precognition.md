# Precognition

Source: https://laravel.com/docs/master/precognition

Raw: https://raw.githubusercontent.com/laravel/docs/master/precognition.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Live frontend validation **without copying** Form Request rules to JS.
- A precognitive request runs middleware + Form Request validation and **does not** run the controller.
- Inertia **2.3+** has Precognition built in — use Inertia Forms docs. Older Inertia needs Precognition 0.x.

## Core API / commands

| Item | Rule |
| --- | --- |
| Backend | `HandlePrecognitiveRequests` on the route + a Form Request |
| Vue | `npm install laravel-precognition-vue` — `useForm` |
| React | `npm install laravel-precognition-react` |
| Alpine/Blade | `laravel-precognition-alpine` (see official page) |
| Client | `form.validate('field')`, `submit()`, `setValidationTimeout`, `validateFiles` |
| Request | `$this->isPrecognitive()` to vary rules |
| Tests | `$this->withPrecognition()->post(...)`; `assertSuccessfulPrecognition()` |

## Usage (compressed)

```php
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;

Route::post('/users', function (StoreUserRequest $request) {
    // runs only on real submit
})->middleware([HandlePrecognitiveRequests::class]);
```

```vue
<script setup>
import { useForm } from 'laravel-precognition-vue';

const form = useForm('post', '/users', { name: '', email: '' });
const submit = () => form.submit();
form.setValidationTimeout(3000);
</script>

<template>
    <input v-model="form.name" @change="form.validate('name')" />
    <div v-if="form.invalid('name')">{{ form.errors.name }}</div>
    <button :disabled="form.processing">Create User</button>
</template>
```

`validating`, `hasErrors`, `valid('email')`, `invalid('email')` — a field is valid/invalid **only after** it changed and a response arrived. `forgetError('avatar')` for file inputs. Wizard step: `form.validate({ only: ['name', 'email'], onSuccess, onValidationError })`. `submit()` returns an Axios promise.

React uses the same `useForm` idea from `laravel-precognition-react`. Axios: `import { client } from 'laravel-precognition-vue'` then `client.axios().defaults.headers…` or `client.use(window.axios)`.

Arrays: `form.validate('users.*.email')`, `profile.*`, `users.*.*`.

```php
'password' => [
    'required',
    $this->isPrecognitive() ? Password::min(8) : Password::min(8)->uncompromised(),
],
'avatar' => [
    ...$this->isPrecognitive() ? [] : ['required'],
    'image',
],
```

Files are **not** uploaded on precognitive requests by default (`validateFiles()` to include them). Skip side-effects in other middleware with `if (! $request->isPrecognitive())`.

## Tips and tricks

- Keep heavy rules (`uncompromised`, unique with slow IO) off the live path via `isPrecognitive()`.
- Tests should `expect(User::count())->toBe(0)` after a successful precognitive POST — controller must not run.
- Inertia 2.3+: do not install the old JS helper unless the Inertia docs say so.

## Pitfalls

- Missing `HandlePrecognitiveRequests` → frontend `validate` hits the real controller.
- Counting analytics in middleware without `isPrecognitive()` inflates numbers.
- File `required` on precognitive requests always fails (no file sent).
- `valid()` is false until the first debounce round-trip.

## Short examples

```php
$response = $this->withPrecognition()
    ->post('/register', ['name' => 'Taylor Otwell']);

$response->assertSuccessfulPrecognition();
```
