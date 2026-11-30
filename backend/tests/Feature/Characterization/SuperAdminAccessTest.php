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

    /** FIXED (finding #42): bulk delete never removes super admins (incl. yourself). */
    public function test_bulk_delete_spares_super_admins(): void
    {
        $admin = $this->makeUser(['type' => 'super_admin']);
        $otherAdmin = $this->makeUser(['type' => 'super_admin']);
        $customer = $this->makeUser();

        $this->actingAs($admin)->postJson('/api/admin/users/bulk-delete', ['ids' => [$admin->id, $otherAdmin->id, $customer->id]]);

        $this->assertModelExists($admin);
        $this->assertModelExists($otherAdmin);
        $this->assertModelMissing($customer);
    }

    /** FIXED (finding #43): fake-data generators are off unless ALLOW_DEMO_DATA is set on the server. */
    public function test_demo_data_tools_are_disabled_by_default(): void
    {
        $admin = $this->makeUser(['type' => 'super_admin']);
        $company = $this->makeCompany();
        $this->actingAs($admin);

        $this->postJson('/api/admin/leads/random', ['company_id' => $company->id, 'number_of_leads' => 5])->assertForbidden();
        $this->postJson('/api/admin/analytics/fake', ['company_id' => $company->id])->assertForbidden();
        $this->postJson('/api/admin/nfc-tags/fake-claimed', ['company_id' => $company->id, 'number_of_nfc_tags' => 5])->assertForbidden();
        $this->assertSame(0, \App\Models\Lead::count());
    }

    /** FIXED (finding #44): push tokens are never sent in responses (admin lists, login, profile). */
    public function test_push_tokens_are_never_returned(): void
    {
        $admin = $this->makeUser(['type' => 'super_admin']);
        $this->makeUser(['fcm_token' => 'secret-push-token']);
        $this->actingAs($admin);

        foreach (['/api/admin/users', '/api/admin/search?type=individuals', '/api/admin/statistics'] as $url) {
            $this->assertStringNotContainsString('secret-push-token', $this->getJson($url)->assertOk()->getContent(), $url);
        }
    }
}
