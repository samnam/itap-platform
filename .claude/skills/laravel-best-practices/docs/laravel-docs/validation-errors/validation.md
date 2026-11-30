# Validation

Source: https://laravel.com/docs/master/validation — raw: https://raw.githubusercontent.com/laravel/docs/master/validation.md

## When to use

Validate incoming HTTP data. Prefer a Form Request when rules and authorization belong together. Use `$request->validate()` in simple controllers. Use `Validator::make` when you need named bags, `after` hooks, or manual fail handling. Custom domain checks: `make:rule` or a one-off closure.

## Core API

| Surface | Role |
| --- | --- |
| `$request->validate($rules, $messages, $attributes)` | Throws `ValidationException`; web redirect + flashed errors/input; XHR/JSON → **422** |
| `$request->validateWithBag($bag, $rules)` | Same, named `MessageBag` |
| `php artisan make:request StorePostRequest` | Form Request in `app/Http/Requests`: `authorize()`, `rules()`, optional `after()` |
| `php artisan make:rule Name` / `--implicit` | `ValidationRule` object (`--implicit` runs on empty) |
| `php artisan lang:publish` | `lang/en/validation.php` (skeleton has no `lang/` by default) |
| `Validator::make($data, $rules, $messages, $attributes)` | Manual validator; `->validate()`, `->validateWithBag()`, `->fails()`, `->after()`, `->stopOnFirstFailure()` |
| `$request->validated()` / `$request->safe()` | Validated array, or `ValidatedInput` (`only`/`except`/`all`/`merge`/`collect`) |
| `Illuminate\Validation\Rule` | Fluent `unique`, `exists`, `in`, `enum`, `email`, `excludeIf`, `forEach`, `dimensions` |
| `Illuminate\Validation\Rules\File` / `Password` | Fluent file and password builders |

**Important rules** (not every rule; see the official page for the rest):

| Rule | Meaning |
| --- | --- |
| `required` / `filled` / `present` / `missing` | Exist+non-empty / non-empty if present / key exists / key absent |
| `nullable` / `sometimes` | Allow `null`; run other rules only if the field is present |
| `bail` | Stop further rules on this attribute after first failure |
| `string` / `integer` / `numeric` / `boolean` / `array` / `list` | Types; `integer:strict` rejects integer strings; `array:key,key` rejects extra keys |
| `email` / `url` / `uuid` / `ulid` / `enum` | Format; `email:rfc,dns`; `Rule::enum(BackedEnum::class)` |
| `min` / `max` / `between` / `size` / `confirmed` | Size (chars / number / array count / file kb) and `field` + `field_confirmation` |
| `in` / `not_in` / `regex` / `distinct` | Allowed values; `Rule::in([...])`; uniqueness inside an array |
| `date` / `date_format` / `after` / `before` | Dates via `strtotime` or an explicit format |
| `unique:table,column` / `exists:table,column` | DB; `Rule::unique('users')->ignore($id)` / `Rule::exists(...)->where(...)` |
| `file` / `image` / `mimes` / `mimetypes` / `extensions` | Uploads; prefer `File::types()`; never trust `extensions` alone |
| `accepted` / `current_password` | TOS-style yes/on/1/true; current auth password |
| `required_if` / `required_with` / `required_without` / `exclude_if` | Conditional require / drop from `validated()` |
| `prohibited` / `prohibited_if` | Field must be empty or absent |

## Usage

`$request->validate([...])` continues on success. Failure throws `Illuminate\Validation\ValidationException`. Traditional HTTP: redirect to the previous URL; errors and input are flashed. XHR / `Accept: application/json`: **422 Unprocessable Entity**:

```json
{
    "message": "The team name must be a string. (and 4 more errors)",
    "errors": {
        "team_name": ["The team name must be a string."],
        "authorization.role": ["The selected authorization.role is invalid."],
        "users.0.email": ["The users.0.email field is required."]
    }
}
```

Nested keys are flattened with **dot** notation. Rules may be `|` strings or arrays (arrays required when mixing `Rule` objects). Nested fields: `'author.name'`. Literal periods: `'v1\\.0'`.

**Form Request.** Type-hint it on the controller; validation runs **before** the action. `authorize()` returning `false` is **403**. Use `$this->user()`, `$this->route('comment')`, or the bound model as `$this->comment`. After success: `$request->validated()` or `$request->safe()->only([...])`. Override `messages()` (`'title.required' => '...'`) and `attributes()` (`'email' => 'email address'`). `prepareForValidation()` may `$this->merge([...])` before rules; `passedValidation()` runs after success.

**`after` hooks.** Form Request `after(): array` returns closures or invokable classes. Each receives `Illuminate\Validation\Validator` and may `$validator->errors()->add('field', '...')`. Same API: `$validator->after($callback)` / `after([...])`. Attributes: `#[StopOnFirstFailure]`, `#[RedirectTo('/dashboard')]`, `#[RedirectToRoute('dashboard')]`, `#[ErrorBag('login')]`.

**Views.** `$errors` (`MessageBag`) is always shared by `ShareErrorsFromSession`. `$errors->first('email')`, `->get('email')`, `->all()`, `->has('email')`. Blade: `@error('title') {{ $message }} @enderror` (second arg = bag name). Repopulate with `old('title')`. Optional fields need `nullable` because `TrimStrings` + `ConvertEmptyStringsToNull` turn `''` into `null`.

**Custom rules.** `make:rule Uppercase` → `validate(string $attribute, mixed $value, Closure $fail)`. `$fail('The :attribute must be uppercase.')` or `$fail('validation.uppercase')->translate()`. `DataAwareRule::setData` / `ValidatorAwareRule::setValidator` for extra data. One-off: a closure with the same three arguments. Empty attributes skip normal rules unless `--implicit`.

## Tips and tricks

- `Rule::forEach(fn (string|null $value, string $attribute) => [...])` for per-row nested rules (`companies.*.id`).
- Array error copy: `:index` (0-based), `:position` (1-based), `:ordinal-position` (`1st`); deeper: `:second-position`.
- `Password::min(8)->letters()->mixedCase()->numbers()->symbols()->uncompromised()`; app-wide `Password::defaults()` in a provider `boot()`, then `Password::defaults()`.
- Files: `File::types(['mp3','wav'])->min('1kb')->max('10mb')`; images `File::image()->dimensions(Rule::dimensions()->maxWidth(1000))`. SVG: `File::image(allowSvg: true)` or `image:allow_svg`.
- `$validator->sometimes('reason', 'required|max:500', fn (Fluent $input) => $input->games >= 100)`; nested item as second `Fluent`.
- Named bags: `withErrors($validator, 'login')` then `$errors->login->first('email')`.
- `exclude*` drops keys from `validated()`. Specify `array:name,username` or extra nested keys leak through.
- `Rule::unique('users')->ignore($user)->where(...)->withoutTrashed()`. `Rule::exists('staff')->where(...)`. `['array', Rule::exists(...)]` checks the whole list in one query.
- `Rule::email()->rfcCompliant(strict: false)->validateMxRecord()->preventSpoofing()`.
- Language file: `custom`, `attributes`, `values` arrays in `lang/xx/validation.php`.

## Pitfalls

- Without `nullable`, `null` fails `date` / `string` after empty-string conversion.
- Custom (and most built-in) rules **skip empty** values unless implicit. `unique` on `''` **passes**.
- Never pass user-controlled input to `Rule::unique()->ignore()` — SQL injection. Pass a model or system ID.
- `unique` includes soft-deleted rows unless `withoutTrashed()`.
- `extensions` is the client filename; pair with `mimes` / `mimetypes`. `image` rejects SVG by default (XSS).
- `integer` is `FILTER_VALIDATE_INT`, not PHP `int`; use `integer:strict` or combine with `numeric`.
- If you omit allowed array keys, `validated()` returns **all** nested keys, including unvalidated ones.
- `dns` / `spoof` email checks need the `intl` extension.
- `|` strings cannot hold `Rule` objects or closures — use an array of rules.

## Short examples

```php
$validated = $request->validate([
    'title' => ['bail', 'required', 'unique:posts', 'max:255'],
    'publish_at' => 'nullable|date',
    'users.*.email' => 'email|unique:users',
]);

public function store(StorePostRequest $request): RedirectResponse
{
    $validated = $request->validated();
    return redirect('/posts');
}

public function after(): array
{
    return [function (Validator $validator) {
        $validator->errors()->add('field', 'Something is wrong with this field!');
    }];
}

$request->validate([
    'email' => ['required', Rule::unique('users')->ignore($user)],
    'status' => [Rule::enum(ServerStatus::class)],
    'password' => ['required', 'confirmed', Password::defaults()],
    'attachment' => ['required', File::types(['mp3', 'wav'])->max('10mb')],
    'name' => ['required', new Uppercase],
]);
```
