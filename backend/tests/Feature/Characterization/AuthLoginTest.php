<?php

namespace Tests\Feature\Characterization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/**
 * Characterization: POST /api/login and /api/logout as they behave today (AuthenticatedSessionController).
 * These pin current behaviour, including known problems, so refactoring can't change it by accident.
 */
class AuthLoginTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    public function test_individual_login_returns_user_and_token(): void
    {
        $this->makeUser(['email' => 'sam@example.test']);

        $res = $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'password123'])->assertOk();

        $this->assertMatchesSnapshot($res, 'auth.login.individual');
    }

    public function test_company_account_login_falls_back_to_companies_table(): void
    {
        $this->makeCompany(['email' => 'hello@acme.test']);

        $res = $this->postJson('/api/login', ['email' => 'hello@acme.test', 'password' => 'password123'])->assertOk();

        $this->assertSame('company', $res->json('account_type'));
        $this->assertMatchesSnapshot($res, 'auth.login.company');
    }

    public function test_wrong_password_returns_400_not_401(): void
    {
        $this->makeUser(['email' => 'sam@example.test']);

        $res = $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'nope']);

        $this->assertMatchesSnapshot($res, 'auth.login.wrong-password');
    }

    public function test_missing_fields_return_validation_errors(): void
    {
        $this->assertMatchesSnapshot($this->postJson('/api/login', []), 'auth.login.validation');
    }

    /** KNOWN ISSUE: no attempt limit beyond the global 120/min API limit (LoginRequest's limiter is unused). */
    public function test_repeated_failures_are_not_locked_out(): void
    {
        $this->makeUser(['email' => 'sam@example.test']);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => "wrong$i"])->assertStatus(400);
        }

        $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'password123'])->assertOk();
    }

    /** KNOWN ISSUE: hard-coded store-review account bypasses the password hash check. */
    public function test_hardcoded_review_account_bypasses_hash_check(): void
    {
        $this->makeUser(['email' => 'test@itap.qa', 'password' => 'something-else']);

        $this->postJson('/api/login', ['email' => 'test@itap.qa', 'password' => '#Test123'])->assertOk();
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = $this->makeUser();
        $t1 = $user->createToken('a')->plainTextToken;
        $user->createToken('b');

        $res = $this->withToken($t1)->postJson('/api/logout');

        $this->assertMatchesSnapshot($res, 'auth.logout');
        $this->assertSame(1, $user->tokens()->count());
    }
}
