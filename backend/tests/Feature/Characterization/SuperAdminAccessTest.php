<?php

namespace Tests\Feature\Characterization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Finding #40: who can reach /api/admin/*. */
class SuperAdminAccessTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public static function adminReads(): array
    {
        return [['/api/admin/statistics'], ['/api/admin/users'], ['/api/admin/orders'], ['/api/admin/search?type=individuals'], ['/api/admin/notifications/history']];
    }

    /** @dataProvider adminReads */
    #[\PHPUnit\Framework\Attributes\DataProvider('adminReads')]
    public function test_regular_users_and_companies_are_refused(string $url): void
    {
        $this->actingAs($this->makeUser())->getJson($url)->assertForbidden();
        $this->actingAs($this->makeEmployee($this->makeCompany(), [], ['role' => 'admin'])->user)->getJson($url)->assertForbidden();
        $this->actingAs($this->makeCompany())->getJson($url)->assertForbidden();
    }

    public function test_regular_users_cannot_delete_users(): void
    {
        $victim = $this->makeUser();

        $this->actingAs($this->makeUser())->postJson('/api/admin/users/bulk-delete', ['ids' => [$victim->id]])->assertForbidden();
        $this->assertModelExists($victim);
    }

    public function test_super_admin_gets_in(): void
    {
        $this->actingAs($this->makeUser(['type' => 'super_admin']))->getJson('/api/admin/statistics')->assertOk();
    }
}
