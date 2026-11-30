<?php

namespace Tests\Feature\Characterization;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\ResetPasswordWithOtp;
use App\Notifications\VerifyEmailWithOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/**
 * Characterization: individual registration, email OTP verification, password reset.
 * POST /api/in.register, /api/resend-otp, /api/verify-otp, /api/forgot-password, /api/reset-password.
 */
class RegistrationAndOtpTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function register(array $extra = [])
    {
        return $this->postJson('/api/in.register', $extra + [
            'fName' => 'mona', 'lName' => 'ALI', 'email' => 'mona@example.test',
            'password' => 'Secret123!', 'phone_num' => '+974 5012 3456',
        ]);
    }

    private function sentCode(User $user, string $class): string
    {
        $code = null;
        Notification::assertSentTo($user, $class, function ($n) use (&$code) {
            $code = (string) $n->otp;

            return true;
        });

        return $code;
    }

    public function test_register_creates_unverified_user_with_slug_card_and_token(): void
    {
        $res = $this->register()->assertCreated();

        $this->assertMatchesSnapshot($res, 'register.created');
        $user = User::where('email', 'mona@example.test')->sole();
        $this->assertSame(['Mona', 'Ali', 'MonaAli-23456', null], [$user->fName, $user->lName, $user->profile_url_slug, $user->email_verified_at]);
        $this->assertSame(1, $user->cards()->count());
        // Registration itself sends no code; the app asks for one with /resend-otp.
        Notification::assertNothingSent();
    }

    public function test_register_rejects_verified_emails_and_validates(): void
    {
        $this->makeUser(['email' => 'mona@example.test']);

        $this->assertMatchesSnapshot($this->register(), 'register.taken');
        $this->assertMatchesSnapshot($this->postJson('/api/in.register', ['email' => 'not-an-email']), 'register.validation');
    }

    public function test_email_verification_with_otp(): void
    {
        $token = $this->register()->json('token');
        $user = User::where('email', 'mona@example.test')->sole();

        $this->assertMatchesSnapshot($this->withToken($token)->postJson('/api/resend-otp'), 'otp.resent');
        $code = $this->sentCode($user, VerifyEmailWithOtp::class);

        $this->assertMatchesSnapshot($this->withToken($token)->postJson('/api/verify-otp', ['otp' => '000000' === $code ? '111111' : '000000']), 'otp.invalid');
        $this->assertMatchesSnapshot($this->withToken($token)->postJson('/api/verify-otp', ['otp' => $code]), 'otp.verified');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(0, OtpCode::count());
    }

    public function test_verify_by_email_without_token_and_expired_code(): void
    {
        $this->register();
        $user = User::where('email', 'mona@example.test')->sole();
        $this->postJson('/api/resend-otp', ['email' => 'mona@example.test'])->assertOk();
        $code = $this->sentCode($user, VerifyEmailWithOtp::class);
        OtpCode::query()->update(['expires_at' => now()->subMinute()]);

        $this->assertMatchesSnapshot($this->postJson('/api/verify-otp', ['email' => 'mona@example.test', 'otp' => $code]), 'otp.expired');
    }

    public function test_password_reset_flow_and_sessions(): void
    {
        $user = $this->makeUser(['email' => 'sam@example.test']);
        $oldToken = $user->createToken('phone')->plainTextToken;

        $this->assertMatchesSnapshot($this->postJson('/api/forgot-password', ['email' => 'sam@example.test']), 'reset.requested');
        $code = $this->sentCode($user, ResetPasswordWithOtp::class);
        $this->postJson('/api/verify-otp', ['email' => 'sam@example.test', 'otp' => $code, 'purpose' => 'reset_password'])->assertOk();

        $this->assertMatchesSnapshot($this->postJson('/api/reset-password', ['email' => 'sam@example.test', 'otp' => $code, 'password' => 'NewSecret123!', 'password_confirmation' => 'NewSecret123!']), 'reset.done');
        $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'NewSecret123!'])->assertOk();

        // FIXED (finding #20): a reset signs out every session from before it.
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_unknown_email_on_reset_and_resend(): void
    {
        $this->assertMatchesSnapshot($this->postJson('/api/forgot-password', ['email' => 'nobody@example.test']), 'reset.unknown');
        $this->assertMatchesSnapshot($this->postJson('/api/resend-otp', ['email' => 'nobody@example.test']), 'otp.resend-unknown');
    }

    /** FIXED (finding #17): no fixed code can reset a password, even for the configured review account. */
    public function test_review_code_never_resets_a_password(): void
    {
        config(['itap.review_account.email' => 'test@itap.qa', 'itap.review_account.otp' => '999999']);
        $user = $this->makeUser(['email' => 'test@itap.qa']);

        $this->postJson('/api/reset-password', ['email' => 'test@itap.qa', 'otp' => '999999', 'password' => 'Hijacked123!', 'password_confirmation' => 'Hijacked123!'])->assertStatus(400);
        $this->postJson('/api/login', ['email' => 'test@itap.qa', 'password' => 'password123'])->assertOk();
    }

    /** The review shortcut for email verification only works when configured on the server. */
    public function test_review_verification_code_requires_configuration(): void
    {
        $this->register(['email' => 'test@itap.qa']);
        $this->postJson('/api/verify-otp', ['email' => 'test@itap.qa', 'otp' => '999999'])->assertStatus(400);

        config(['itap.review_account.email' => 'test@itap.qa', 'itap.review_account.otp' => '999999']);
        $this->postJson('/api/verify-otp', ['email' => 'test@itap.qa', 'otp' => '999999'])->assertOk();
        $this->postJson('/api/verify-otp', ['email' => 'test@itap.qa', 'otp' => '999999', 'purpose' => 'reset_password'])->assertStatus(400);
    }

    /** FIXED (finding #18): after 5 wrong codes the code is cancelled and further tries get 429. */
    public function test_reset_code_guessing_is_limited_per_account(): void
    {
        $user = $this->makeUser(['email' => 'sam@example.test']);
        $this->postJson('/api/forgot-password', ['email' => 'sam@example.test']);
        $code = $this->sentCode($user, ResetPasswordWithOtp::class);
        $wrong = $code === '000000' ? '111111' : '000000';
        $attempt = fn ($otp) => $this->postJson('/api/reset-password', ['email' => 'sam@example.test', 'otp' => $otp, 'password' => 'Guess123!', 'password_confirmation' => 'Guess123!']);

        for ($i = 0; $i < 5; $i++) {
            $attempt($wrong)->assertStatus(400);
        }
        $this->assertMatchesSnapshot($attempt($code), 'reset.locked');
        $this->assertSame(0, OtpCode::where('type', 'reset_password')->count());
    }

    /** FIXED (finding #17): registering the review email only replaces that account when configured. */
    public function test_review_account_replacement_requires_configuration(): void
    {
        $old = $this->makeUser(['email' => 'test@itap.qa', 'email_verified_at' => '2026-01-01 00:00:00']);

        $this->register(['email' => 'test@itap.qa'])->assertUnprocessable();
        $this->assertModelExists($old);

        config(['itap.review_account.email' => 'test@itap.qa', 'itap.review_account.otp' => '999999']);
        $this->register(['email' => 'test@itap.qa'])->assertCreated();
        $this->assertModelMissing($old);
    }

    /** KNOWN ISSUE (#21): re-registering an unverified email replaces its password and issues a token. */
    public function test_reregistering_unverified_email_takes_it_over(): void
    {
        $this->register();
        $res = $this->register(['password' => 'Attacker123!', 'fName' => 'eve'])->assertOk();

        $this->assertNotEmpty($res->json('token'));
        $this->assertSame('Eve', User::where('email', 'mona@example.test')->value('fName'));
        Notification::assertNothingSent(); // and despite the message, no new code is sent (#22)
    }
}
