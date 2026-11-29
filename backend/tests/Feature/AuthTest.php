<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AssertsLegacyContract;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use AssertsLegacyContract, RefreshDatabase;

    public function test_login_returns_legacy_envelope_and_token(): void
    {
        $user = User::factory()->superAdmin()->create(['email' => 'a@example.test']);

        $res = $this->postJson('/api/login', ['email' => 'a@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['message', 'account_type', 'data' => ['id', 'email', 'profile_url_slug'], 'token']);

        $this->assertSame('super_admin', $res->json('account_type'));
        $this->assertArrayNotHasKey('password', $res->json('data'));

        $this->withToken($res->json('token'))->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'a@example.test']);
        $this->postJson('/api/login', ['email' => 'a@example.test', 'password' => 'nope'])->assertUnauthorized();
    }

    public function test_user_endpoint_matches_legacy_and_never_leaks_push_token(): void
    {
        $user = User::factory()->create(['mName' => 'M', 'fcm_token' => 'secret-token'])->fresh(); // as loaded by the auth guard

        $res = $this->actingAs($user)->getJson('/api/user')->assertOk();

        $this->assertMatchesLegacy($res, 'user');
        $this->assertNull($res->json('fcm_token'));
        $this->assertStringNotContainsString('secret-token', $res->getContent());
    }

    public function test_logout_revokes_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }
}
