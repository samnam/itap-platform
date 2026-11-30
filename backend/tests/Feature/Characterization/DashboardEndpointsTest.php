<?php

namespace Tests\Feature\Characterization;

use App\Models\CardHourlyStat;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Endpoints the new dashboard relies on that were broken in the original code. */
class DashboardEndpointsTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    /** FIXED (finding #58): the activity chart always returned 500 (undefined $user in a demo-account hack). */
    public function test_company_activity_chart(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $card = $this->makeCard($employee->user, ['company_id' => $company->id]);
        CardHourlyStat::create(['card_id' => $card->id, 'date' => now()->toDateString(), 'hour' => 9, 'taps' => 4, 'leads' => 1]);

        $res = $this->actingAs($company)->getJson('/api/company/analytics/activity?range=7_days')->assertOk();

        $res->assertJsonStructure(['categories', 'series' => [['name', 'data'], ['name', 'data']]]);
        $this->assertCount(count($res->json('categories')), $res->json('series.0.data'));
        $this->assertSame(4, (int) array_sum($res->json('series.0.data')));
        $this->assertSame(1, (int) array_sum($res->json('series.1.data')));
    }

    /** FIXED (finding #59): the role sent to the status endpoint was ignored. */
    public function test_company_can_change_an_employees_role_and_status(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);

        $this->actingAs($company)->putJson("/api/company/employees/{$employee->id}/status", ['role' => 'admin', 'status' => 'inactive'])
            ->assertOk();
        $this->assertSame(['admin', 'inactive'], [$employee->fresh()->role, $employee->fresh()->status]);

        $this->actingAs($company)->putJson("/api/company/employees/{$employee->id}/status", ['role' => 'owner'])
            ->assertUnprocessable();
    }

    /** A company can't change another company's employee. */
    public function test_company_cannot_change_another_companys_employee(): void
    {
        $other = $this->makeEmployee($this->makeCompany());
        $this->actingAs($this->makeCompany())->putJson("/api/company/employees/{$other->id}/status", ['role' => 'admin'])
            ->assertNotFound();
        $this->assertNotSame('admin', $other->fresh()->role);
    }

    /** FIXED (finding #60): the super-admin card list returned an empty object. */
    public function test_super_admin_card_list_is_paginated(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);

        $this->actingAs($this->makeUser(['type' => 'super_admin']))->getJson('/api/admin/cards?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.per_page', 10)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.user.id', $user->id);
    }
}
