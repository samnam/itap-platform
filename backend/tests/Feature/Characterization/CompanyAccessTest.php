<?php

namespace Tests\Feature\Characterization;

use App\Models\BusinessHour;
use App\Models\Company;
use App\Models\CompanyService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/**
 * Characterization: who can reach /api/company/* and which company they act on.
 * Production has 445 users and 13 companies, so companies 1-13 all share an id with a real user.
 */
class CompanyAccessTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    /** An individual user and a company that happen to have the same id. */
    private function sameIdPair(): array
    {
        $user = $this->makeUser();
        $company = $this->makeCompany();
        $company->forceFill(['id' => $user->id])->save();

        return [User::find($user->id), Company::find($user->id)];
    }

    private function week(): array
    {
        return array_map(fn ($d) => ['day' => $d, 'start_time' => '08:00', 'end_time' => '17:00', 'is_closed' => false],
            ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']);
    }

    /** FIXED (finding #27): individuals are refused on company routes; nothing is read or written. */
    public function test_individuals_are_refused_on_company_routes(): void
    {
        [$user, $company] = $this->sameIdPair();
        $this->actingAs($user);

        $this->getJson('/api/company/analytics/overview')->assertForbidden()
            ->assertExactJson(['message' => 'Unauthorized: Only Company Owners or Admins can perform this action.']);
        $this->postJson('/api/company/services', ['name' => 'Fake service'])->assertForbidden();
        $this->postJson('/api/company/business-hours', ['hours' => $this->week()])->assertForbidden();
        $this->getJson('/api/company/settings')->assertForbidden();

        $this->assertSame(0, CompanyService::count());
        $this->assertSame(0, BusinessHour::count());
    }

    /** FIXED (finding #27): a company admin acts for their own company, not the company that shares their user id. */
    public function test_company_admin_acts_for_their_own_company(): void
    {
        [$adminUser, $sameIdCompany] = $this->sameIdPair();
        $employer = $this->makeCompany();
        \App\Models\Employee::create(['user_id' => $adminUser->id, 'company_id' => $employer->id, 'role' => 'admin', 'status' => 'active']);

        $this->actingAs(User::find($adminUser->id))->postJson('/api/company/services', ['name' => 'Ours'])->assertSuccessful();

        $this->assertSame($employer->id, (int) CompanyService::sole()->company_id);
        $this->assertNotSame($sameIdCompany->id, $employer->id);
    }

    public function test_company_account_manages_its_own_services_and_hours(): void
    {
        $company = $this->makeCompany();

        $this->actingAs($company)->postJson('/api/company/services', ['name' => 'Design'])->assertSuccessful();
        $this->actingAs($company)->postJson('/api/company/business-hours', ['hours' => $this->week()])->assertSuccessful();
        $this->actingAs($company)->getJson('/api/company/analytics/overview')->assertOk();
    }

    public function test_employee_admin_can_list_employees_but_regular_employee_cannot(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeEmployee($company, [], ['role' => 'admin']);
        $staff = $this->makeEmployee($company);

        $this->actingAs($admin->user)->getJson('/api/company/employees')->assertOk();
        $this->actingAs($staff->user)->getJson('/api/company/employees')->assertForbidden();
    }

    /** FIXED (finding #41): editing a location can't move it to another company. */
    public function test_location_cannot_be_moved_to_another_company(): void
    {
        $mine = $this->makeCompany();
        $other = $this->makeCompany();
        $location = \App\Models\CompanyLocation::create(['company_id' => $mine->id, 'name' => 'HQ']);

        $this->actingAs($mine)->putJson("/api/company/locations/{$location->id}", ['name' => 'HQ 2', 'company_id' => $other->id])->assertOk();

        $this->assertSame([$mine->id, 'HQ 2'], [(int) $location->fresh()->company_id, $location->fresh()->name]);
    }
}
