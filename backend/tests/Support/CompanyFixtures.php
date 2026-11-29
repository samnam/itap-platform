<?php

namespace Tests\Support;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Str;

trait CompanyFixtures
{
    /** A company with an owner account. Returns [company, owner]. */
    protected function makeCompany(string $name = 'Acme'): array
    {
        $owner = User::factory()->create(['type' => 'company', 'account_type' => 'company']);
        $company = Company::create(['name' => $name, 'email' => Str::slug($name).'@example.test', 'slug' => Str::slug($name), 'owner_user_id' => $owner->id]);

        return [$company, $owner];
    }

    protected function makeEmployee(Company $company, string $role = 'employee', array $userAttrs = []): Employee
    {
        $user = User::factory()->create(['type' => 'employee'] + $userAttrs);

        return Employee::create(['user_id' => $user->id, 'company_id' => $company->id, 'role' => $role, 'position' => 'Staff']);
    }
}
