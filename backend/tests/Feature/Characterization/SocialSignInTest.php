<?php

namespace Tests\Feature\Characterization;

use App\Models\User;
use App\Models\UserSocialAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Characterization: POST /api/auth/google/auto and /api/auth/apple/auto (HandlesSocialAuth). */
class SocialSignInTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'web-client', 'services.google.allowed_ids' => ['ios-client']]);
    }

    private function googleSays(array $claims, int $status = 200): void
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response($claims + ['aud' => 'ios-client', 'iss' => 'https://accounts.google.com'], $status)]);
    }

    private function appleSays(string $id, ?string $email, ?string $name = null): void
    {
        $user = (new SocialiteUser)->map(['id' => $id, 'email' => $email, 'name' => $name]);
        $driver = Mockery::mock();
        $driver->shouldReceive('userFromToken')->andReturn($user);
        Socialite::shouldReceive('driver')->with('apple')->andReturn($driver);
    }

    public function test_google_first_sign_in_creates_verified_linked_user_with_card(): void
    {
        $this->googleSays(['sub' => 'g-123', 'email' => 'mona@gmail.test', 'name' => 'Mona Al Ali', 'picture' => 'https://lh3.example/p.jpg']);

        // First sign-in answers 201; returning sign-ins answer 200.
        $res = $this->postJson('/api/auth/google/auto', ['id_token' => 't'])->assertCreated();

        $this->assertSame(['login_success', 'Profile Created successfully'], [$res->json('status'), $res->json('message')]);
        $user = User::where('email', 'mona@gmail.test')->sole();
        // FIXED (finding #25): the middle name is kept (was saved as '').
        $this->assertSame(['Mona', 'Al', 'Ali'], [$user->fName, $user->mName, $user->lName]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(UserSocialAccount::where(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-123'])->exists());
        $this->assertSame(1, $user->cards()->count());
        $this->assertNotEmpty($res->json('token'));
    }

    public function test_google_returning_user_logs_in(): void
    {
        $user = $this->makeUser(['email' => 'mona@gmail.test']);
        UserSocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-123']);
        $this->googleSays(['sub' => 'g-123', 'email' => 'mona@gmail.test']);

        $res = $this->postJson('/api/auth/google/auto', ['id_token' => 't'])->assertOk();

        $this->assertSame(['login_success', 'Login success', $user->id], [$res->json('status'), $res->json('message'), $res->json('user.id')]);
    }

    public function test_google_cannot_take_over_a_password_account_or_company(): void
    {
        $this->makeUser(['email' => 'mona@gmail.test']);
        $this->makeCompany(['email' => 'hello@acme.test']);

        $this->googleSays(['sub' => 'g-1', 'email' => 'mona@gmail.test']);
        $this->assertMatchesSnapshot($this->postJson('/api/auth/google/auto', ['id_token' => 't']), 'social.google.password-account');

        $this->googleSays(['sub' => 'g-2', 'email' => 'hello@acme.test']);
        $this->assertMatchesSnapshot($this->postJson('/api/auth/google/auto', ['id_token' => 't']), 'social.google.company-email');
    }

    public function test_google_rejects_bad_tokens(): void
    {
        $this->googleSays(['error' => 'invalid_token'], 400);
        $this->assertMatchesSnapshot($this->postJson('/api/auth/google/auto', ['id_token' => 't']), 'social.google.invalid');

        Http::fake(['oauth2.googleapis.com/*' => Http::response(['sub' => 'g', 'email' => 'x@y.test', 'aud' => 'someone-elses-app', 'iss' => 'accounts.google.com'])]);
        $this->postJson('/api/auth/google/auto', ['id_token' => 't'])->assertStatus(498);
        $this->assertSame(0, User::count());
    }

    public function test_apple_first_sign_in_and_return(): void
    {
        $this->appleSays('a-1', 'relay@privaterelay.appleid.test', 'Sara Q');

        $this->postJson('/api/auth/apple/auto', ['id_token' => 't'])->assertCreated()->assertJsonPath('message', 'Profile Created successfully');
        $this->postJson('/api/auth/apple/auto', ['id_token' => 't'])->assertOk()->assertJsonPath('message', 'Login success');
        $this->assertSame(1, User::count());
    }

    /** FIXED (finding #24): a first Apple sign-in without an email gets a clear 422 (was a 500 crash). */
    public function test_apple_first_sign_in_without_email_is_explained(): void
    {
        $this->appleSays('a-2', null);

        $this->assertMatchesSnapshot($this->postJson('/api/auth/apple/auto', ['id_token' => 't']), 'social.apple.no-email');
        $this->assertSame(0, User::count());
    }
}
