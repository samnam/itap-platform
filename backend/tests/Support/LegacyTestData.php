<?php

namespace Tests\Support;

use App\Models\Card;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;

/** Synthetic records shaped like the production data. Deterministic values keep snapshots stable. */
trait LegacyTestData
{
    private int $userSeq = 0;

    private int $companySeq = 0;

    protected function makeUser(array $attrs = []): User
    {
        $n = ++$this->userSeq;

        return User::create($attrs + [
            'type' => 'individual',
            'fName' => 'Test',
            'lName' => "User$n",
            'email' => "user$n@example.test",
            'email_verified_at' => '2026-01-01 00:00:00',
            'password' => 'password123',
            'phone_num' => '+97450000000',
            'profile_url_slug' => "test-user-$n",
        ]);
    }

    /**
     * Individual users get an empty default card on creation (UserObserver), so this fills that
     * card in rather than adding a second one. card_number is always assigned by Card::boot().
     */
    protected function makeCard(User $user, array $attrs = []): Card
    {
        $values = $attrs + [
            'user_id' => $user->id,
            'full_name' => trim($user->fName.' '.$user->lName),
            'email' => $user->email,
            'phone_num' => $user->phone_num,
            'type' => 'PERSONAL',
            'status' => 'ACTIVE',
            'is_primary' => true,
            'bio' => 'Hello from Doha',
            'company_name' => 'Example Co',
            'position' => 'Engineer',
        ];

        $default = $user->cards()->first();
        if ($default && ! isset($attrs['force_new'])) {
            $default->update($values);

            return $default->fresh();
        }
        unset($values['force_new']);

        return Card::create($values);
    }

    protected function makeCompany(array $attrs = []): Company
    {
        $n = ++$this->companySeq;

        $company = Company::create($attrs + [
            'name' => "Company $n",
            'email' => "company$n@example.test",
            'password' => 'password123',
            'industry' => 'IT',
            'phone_num' => '+97444000000',
            'address' => 'Doha',
            'description' => 'A test company',
            'website' => 'https://example.test',
            'employees_size' => '10 - 50',
            'slug' => "company-$n",
        ]);
        // email_verified_at isn't fillable on Company; verified accounts are the normal case.
        $company->forceFill(['email_verified_at' => '2026-01-01 00:00:00'])->save();

        return $company;
    }

    protected function makeTag(array $attrs = []): \App\Models\NfcInventory
    {
        return \App\Models\NfcInventory::create($attrs + ['id' => (string) \Illuminate\Support\Str::uuid(), 'status' => 'IN_STOCK', 'assigned' => 0]);
    }

    protected function makeEmployee(Company $company, array $userAttrs = [], array $attrs = []): Employee
    {
        $user = $this->makeUser($userAttrs + ['type' => 'employee']);

        return Employee::create($attrs + [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'position' => 'Staff',
            'role' => 'employee',
            'status' => 'active',
        ]);
    }
}
