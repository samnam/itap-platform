# HTTP Tests

Source: https://laravel.com/docs/master/http-tests

Raw: https://raw.githubusercontent.com/laravel/docs/master/http-tests.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Hit routes from a Feature test without a real HTTP client.
- Authenticate with `actingAs`, send JSON (`getJson` / `postJson`), assert status and body.
- Test uploads, views, redirects, validation, or session.

## Core API

Requests return `Illuminate\Testing\TestResponse` (simulated internally, not a real network call). CSRF middleware is **disabled** in tests.

| Method | Role |
| --- | --- |
| `get` / `post` / `put` / `patch` / `delete` | Form / HTML requests |
| `json` / `getJson` / `postJson` / `putJson` / `patchJson` / `deleteJson` / `optionsJson` | JSON APIs |
| `withHeaders` / `withCookie(s)` / `withSession` | Request extras |
| `actingAs($user, $guard = null)` | Authenticate; that guard becomes default for the test |
| `actingAsGuest()` | Force unauthenticated |
| `assertStatus` / `assertOk` / `assertCreated` / `assertSuccessful` | Status |
| `assertJson` / `assertExactJson` / `assertJsonPath` | JSON body |
| `assertRedirect` / `assertRedirectToRoute` | Redirects |
| `assertAuthenticated` / `assertGuest` / `assertAuthenticatedAs` | On **`$this`**, not the response |

Pest: `test('…', function () { … })`. PHPUnit: class extending `Tests\TestCase`.

## Usage (compressed)

```php
test('the application returns a successful response', function () {
    $response = $this->get('/');
    $response->assertStatus(200);
});
```

JSON:

```php
$response = $this->postJson('/api/user', ['name' => 'Sally']);

$response
    ->assertStatus(201)
    ->assertJson(['created' => true]); // fragment; extra keys still pass

expect($response['created'])->toBeTrue(); // Pest; PHPUnit: $this->assertTrue($response['created'])
```

`assertExactJson` requires a full match. `assertJsonPath('team.owner.name', 'Darian')` (closure allowed). Fluent:

```php
use Illuminate\Testing\Fluent\AssertableJson;

$this->getJson('/users/1')->assertJson(fn (AssertableJson $json) =>
    $json->where('id', 1)->missing('password')->etc()
);
```

Without `etc()`, extra attributes at that nesting level fail (guards against leaking secrets). `etc()` does **not** cover nested arrays.

Auth:

```php
$user = User::factory()->create();

$this->actingAs($user)
    ->withSession(['banned' => false])
    ->get('/');

$this->actingAs($user, 'web');
$this->actingAsGuest();
```

Uploads: `Storage::fake('avatars')` + `UploadedFile::fake()->image('avatar.jpg')` then `Storage::disk('avatars')->assertExists($file->hashName())`. Size/MIME: `->image('avatar.jpg', $w, $h)->size(100)`, `->create('document.pdf', $kb, 'application/pdf')`.

Debug: `$response->dump()` / `dumpHeaders()` / `dumpSession()`, or `dd` / `ddJson`. Exceptions: `Exceptions::fake()` then `assertReported`; or `withoutExceptionHandling()`. Many routes: `WithCachedRoutes` (`pest()->use` vs `use` trait).

Common assertions: `assertSee`, `assertRedirect($uri)`, `assertRedirectBack()`, `assertNoContent()`, `assertValid` / `assertInvalid` (JSON or session errors). Auth assertions live on the test case: `$this->assertAuthenticated()`.

## Tips and tricks

- Chain `$response->assertStatus(201)->assertJson([...])`.
- Prefer `getJson` / `postJson` for APIs so Accept/Content-Type are JSON.
- `assertJson` is a **fragment**; use `assertExactJson` or fluent + no `etc()` when the whole object matters.
- `UploadedFile::fake()` + `Storage::fake()` avoids touching the real disk.

## Pitfalls

- **One request per test.** Extra requests in the same method can behave unexpectedly.
- Do not mock the `Request` facade — pass data into `get`/`post`. Do not mock `Config`; use `Config::set`.
- `assertJson` passing with extra keys is intended; it is not an exact match.
- Fluent JSON without `etc()` still will not detect extra keys **nested** below the `etc()` level.
- `assertAuthenticated*` is on `$this`, not `$response`.

## Short examples

```php
test('an action that requires authentication', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/profile')
        ->assertStatus(200);
});
```

```php
$this->postJson('/user', ['name' => 'Sally'])
    ->assertStatus(201)
    ->assertJsonPath('team.owner.name', 'Darian');
```
