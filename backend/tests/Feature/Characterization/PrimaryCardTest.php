<?php

namespace Tests\Feature\Characterization;

use App\Models\Card;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** FIXED (finding #16): an owner has at most one primary card. */
class PrimaryCardTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public function test_a_new_primary_card_replaces_the_old_one(): void
    {
        $user = $this->makeUser();
        $first = $this->makeCard($user);
        $second = $this->makeCard($user, ['force_new' => true, 'is_primary' => true]);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, Card::where('user_id', $user->id)->where('is_primary', true)->count());
    }

    public function test_other_owners_are_not_touched(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $aCard = $this->makeCard($a);
        $bCard = $this->makeCard($b);

        $bCard->update(['is_primary' => true, 'bio' => 'changed']);
        $this->assertTrue($aCard->fresh()->is_primary);
    }

    public function test_a_company_card_does_not_clear_its_employees_cards(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $employeeCard = $this->makeCard($employee->user, ['company_id' => $company->id]);

        Card::create(['company_id' => $company->id, 'type' => 'COMPANY', 'full_name' => 'Acme', 'status' => 'ACTIVE', 'is_primary' => true]);
        $this->assertTrue($employeeCard->fresh()->is_primary);
    }

    public function test_clean_up_command_fixes_existing_duplicates(): void
    {
        $user = $this->makeUser();
        $old = $this->makeCard($user);
        $new = $this->makeCard($user, ['force_new' => true]);
        // Legacy state: both primary (written directly, as the old code did).
        \DB::table('cards')->whereIn('id', [$old->id, $new->id])->update(['is_primary' => true]);
        \DB::table('cards')->where('id', $new->id)->update(['updated_at' => now()->addMinute()]);

        $this->artisan('itap:fix-duplicate-primary-cards --dry-run')->assertSuccessful();
        $this->assertSame(2, Card::where('user_id', $user->id)->where('is_primary', true)->count());

        $this->artisan('itap:fix-duplicate-primary-cards')->assertSuccessful();
        $this->assertSame([$new->id], Card::where('user_id', $user->id)->where('is_primary', true)->pluck('id')->all());
    }
}
