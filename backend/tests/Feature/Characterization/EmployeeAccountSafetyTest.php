<?php

namespace Tests\Feature\Characterization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Findings #48-#49: default employee passwords and company control over employee logins. */
class EmployeeAccountSafetyTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public function test_new_employee_without_password_gets_no_guessable_default(): void
    {
        $company = $this->makeCompany();

        $this->actingAs($company)->postJson('/api/company/employees', ['fName' => 'Nawal', 'lName' => 'H', 'email' => 'nawal@acme.test', 'phone_num' => '+97450000002', 'position' => 'Rep'])->assertSuccessful();

        $hash = User::where('email', 'nawal@acme.test')->value('password');
        foreach (['12345678', '123456789', 'password'] as $guess) {
            $this->assertFalse(Hash::check($guess, $hash), "default password '$guess' still used");
        }
    }

    public function test_import_creates_employees_without_default_password(): void
    {
        $company = $this->makeCompany();
        $csv = UploadedFile::fake()->createWithContent('team.csv', "fname,lname,email,position\nSara,Q,sara@acme.test,Sales\n");

        $this->actingAs($company)->post('/api/company/employees/import', ['file' => $csv], ['Accept' => 'application/json'])->assertOk();

        $this->assertFalse(Hash::check('12345678', User::where('email', 'sara@acme.test')->value('password')));
    }

    public function test_company_cannot_take_over_an_existing_customer_account(): void
    {
        $customer = $this->makeUser(['email' => 'customer@example.test']);
        $company = $this->makeCompany();
        $this->actingAs($company);

        $this->postJson('/api/company/employees', ['fName' => 'X', 'email' => 'customer@example.test', 'phone_num' => '+97450000001', 'password' => 'Attacker123!']);
        $employee = \App\Models\Employee::where('user_id', $customer->id)->first();
        if ($employee) {
            $this->putJson("/api/company/employees/{$employee->id}/info", ['password' => 'Attacker123!', 'email' => 'attacker@evil.test']);
        }

        $this->assertTrue(Hash::check('password123', $customer->fresh()->password), 'company changed a customer password');
        $this->assertSame('customer@example.test', $customer->fresh()->email);
    }

    public function test_company_cannot_set_employee_passwords(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);

        $this->actingAs($company)->putJson("/api/company/employees/{$employee->id}/info", ['password' => 'Changed123!'])->assertUnprocessable();
        $this->assertTrue(Hash::check('password123', $employee->user->fresh()->password));
    }

    public function test_expire_default_passwords_command(): void
    {
        $weak = $this->makeUser(['password' => '12345678']);
        $weaker = $this->makeUser(['type' => 'employee', 'password' => '123456789']);
        $fine = $this->makeUser(['password' => 'Strong-Pass-2026']);
        $company = $this->makeCompany(['password' => '12345678']);
        $weak->createToken('phone');

        $this->artisan('itap:expire-default-passwords --dry-run')->assertSuccessful();
        $this->assertTrue(Hash::check('12345678', $weak->fresh()->password), 'dry run must not change anything');

        $this->artisan('itap:expire-default-passwords')->expectsOutputToContain('3 account(s) secured')->assertSuccessful();

        $this->assertFalse(Hash::check('12345678', $weak->fresh()->password));
        $this->assertFalse(Hash::check('123456789', $weaker->fresh()->password));
        $this->assertFalse(Hash::check('12345678', $company->fresh()->password));
        $this->assertTrue(Hash::check('Strong-Pass-2026', $fine->fresh()->password));
        $this->assertSame(0, $weak->tokens()->count());
    }

    /** FIXED (finding #51): removing an employee who has their own account only unlinks them. */
    public function test_removing_an_existing_customer_keeps_their_account(): void
    {
        $customer = $this->makeUser(['email' => 'customer@example.test']);
        $personalCard = $this->makeCard($customer);
        $company = $this->makeCompany();
        $this->actingAs($company)->postJson('/api/company/employees', ['fName' => 'X', 'email' => 'customer@example.test', 'phone_num' => '+97450000001'])->assertCreated();
        $employee = \App\Models\Employee::where('user_id', $customer->id)->sole();

        $this->deleteJson("/api/company/employees/{$employee->id}")->assertOk();

        $this->assertModelExists($customer);
        $this->assertModelExists($personalCard);
        $this->assertModelMissing($employee);
        $this->assertSame('individual', $customer->fresh()->type);
        $this->assertSame(0, \App\Models\Card::where('user_id', $customer->id)->where('company_id', $company->id)->count());
    }

    public function test_removing_a_company_created_employee_deletes_the_account(): void
    {
        $company = $this->makeCompany();
        $this->actingAs($company)->postJson('/api/company/employees', ['fName' => 'New', 'email' => 'new@acme.test', 'phone_num' => '+97450000003'])->assertCreated();
        $user = User::where('email', 'new@acme.test')->sole();

        $this->deleteJson('/api/company/employees/'.\App\Models\Employee::where('user_id', $user->id)->value('id'))->assertOk();

        $this->assertModelMissing($user);
    }
}
