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

    /** FIXED (finding #5): after 5 failures per email+IP in a minute, login returns 429, even with the right password. */
    public function test_repeated_failures_are_locked_out(): void
    {
        $this->makeUser(['email' => 'sam@example.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => "wrong$i"])->assertStatus(400);
        }

        $res = $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'password123'])->assertStatus(429);
        $this->assertStringStartsWith('Too many login attempts.', $res->json('message'));

        // Other accounts from the same IP are not affected.
        $this->makeUser(['email' => 'other@example.test']);
        $this->postJson('/api/login', ['email' => 'other@example.test', 'password' => 'password123'])->assertOk();
    }

    public function test_successful_login_resets_the_failure_count(): void
    {
        $this->makeUser(['email' => 'sam@example.test']);
        foreach (range(1, 4) as $i) {
            $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'wrong'])->assertStatus(400);
        }
        $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'password123'])->assertOk();

        foreach (range(1, 4) as $i) {
            $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'wrong'])->assertStatus(400);
        }
        $this->postJson('/api/login', ['email' => 'sam@example.test', 'password' => 'password123'])->assertOk();
    }

    /** FIXED (finding #4): the review account needs its real stored password; the hard-coded bypass is gone. */
    public function test_review_account_uses_its_stored_password(): void
    {
        $this->makeUser(['email' => 'test@itap.qa', 'password' => 'something-else']);

        $this->postJson('/api/login', ['email' => 'test@itap.qa', 'password' => '#Test123'])->assertStatus(400);
        $this->postJson('/api/login', ['email' => 'test@itap.qa', 'password' => 'something-else'])->assertOk();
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
