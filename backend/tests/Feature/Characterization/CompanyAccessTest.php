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

    /** KNOWN ISSUE: an individual can read the analytics of the company with the same id. */
    public function test_individual_reads_same_id_company_analytics(): void
    {
        [$user, $company] = $this->sameIdPair();
        $this->makeEmployee($company);

        $res = $this->actingAs($user)->getJson('/api/company/analytics/overview')->assertOk();
        $this->assertSame(1, $res->json('data.employees_count') ?? $res->json('employees_count'));
    }

    /** KNOWN ISSUE: an individual can add services to the company with the same id. */
    public function test_individual_adds_service_to_same_id_company(): void
    {
        [$user, $company] = $this->sameIdPair();

        $this->actingAs($user)->postJson('/api/company/services', ['name' => 'Fake service'])->assertSuccessful();
        $this->assertSame($company->id, (int) CompanyService::sole()->company_id);
    }

    /** KNOWN ISSUE: an individual overwrites the same-id company's hours (the request then crashes with 500, after writing). */
    public function test_individual_overwrites_same_id_company_hours(): void
    {
        [$user, $company] = $this->sameIdPair();

        $this->actingAs($user)->postJson('/api/company/business-hours', ['hours' => $this->week()])->assertStatus(500);
        $this->assertSame(7, BusinessHour::where('company_id', $company->id)->count());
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
}
