<?php

namespace Tests\Feature;

use App\Models\CompanyLocation;
use App\Models\NfcTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** Tenant isolation and roles: the most important guarantees of the company API. */
class CompanyAccessTest extends TestCase
{
    use CompanyFixtures, RefreshDatabase;

    public function test_users_without_a_company_are_rejected(): void
    {
        $this->getJson('/api/company/employees')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/company/employees')->assertForbidden();
    }

    public function test_a_company_cannot_read_or_change_another_companys_data(): void
    {
        [$a, $ownerA] = $this->makeCompany('Alpha');
        [$b] = $this->makeCompany('Beta');
        $empB = $this->makeEmployee($b);
        $locB = CompanyLocation::create(['company_id' => $b->id, 'name' => 'Beta HQ']);
        $tagB = NfcTag::create(['company_id' => $b->id, 'status' => 'IN_STOCK']);
        $deptB = $b->departments()->create(['name' => 'Ops']);

        $this->actingAs($ownerA);
        $this->getJson("/api/company/employees/{$empB->id}/info")->assertNotFound();
        $this->putJson("/api/company/employees/{$empB->id}/info", ['fName' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/company/employees/{$empB->id}")->assertNotFound();
        $this->putJson("/api/company/locations/{$locB->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/company/departments/{$deptB->id}")->assertNotFound();
        $this->getJson("/api/company/nfc-tags/{$tagB->id}")->assertNotFound();
        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tagB->id, 'user_id' => $empB->user_id])->assertNotFound();

        $this->assertSame([], $this->getJson('/api/company/employees')->json('data.data'));
        $this->assertSame('Beta HQ', $locB->fresh()->name);
        $this->assertSame('Staff', $empB->fresh()->position);
    }

    public function test_cannot_assign_a_tag_to_someone_outside_the_company(): void
    {
        [$a, $ownerA] = $this->makeCompany('Alpha');
        [$b] = $this->makeCompany('Beta');
        $outsider = $this->makeEmployee($b);
        $tag = NfcTag::create(['company_id' => $a->id, 'status' => 'IN_STOCK']);

        $this->actingAs($ownerA)->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tag->id, 'user_id' => $outsider->user_id])
            ->assertUnprocessable();
        $this->assertNull($tag->fresh()->user_id);
    }

    public function test_regular_employees_can_read_but_not_change(): void
    {
        [$company] = $this->makeCompany();
        $staff = $this->makeEmployee($company);

        $this->actingAs($staff->user);
        $this->getJson('/api/company/employees')->assertOk();
        $this->getJson('/api/company/analytics/overview')->assertOk();
        $this->postJson('/api/company/locations', ['name' => 'X'])->assertForbidden();
        $this->putJson('/api/company/profile/info', ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/company/leads/notification-settings')->assertForbidden();
        $this->deleteJson("/api/company/employees/{$staff->id}")->assertForbidden();
    }

    public function test_company_admin_employees_can_change(): void
    {
        [$company] = $this->makeCompany();
        $admin = $this->makeEmployee($company, 'admin');

        $this->actingAs($admin->user)->postJson('/api/company/locations', ['name' => 'Doha HQ', 'headquarters' => true])->assertCreated();
        $this->getJson('/api/company/leads/notification-settings')->assertOk();
    }
}
