<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanySetupCommand extends Command
{
    protected $signature = 'company:setup {email : Admin company email}
        {--company-name= : Company display name (default: derived from email)}
        {--password= : Admin password (default: a random one, printed at the end)}
        {--employees=0 : Number of employees to create}
        {--employee-emails= : Comma-separated employee emails (overrides count if provided)}
        {--employee-password= : Password for employees (default: random per run, printed at the end)}';

    protected $description = 'Create a company account with admin email and employees. Each employee gets a card.';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email format.');
            return self::FAILURE;
        }

        // Check existing User (Individual)
        $existingUser = User::where('email', $email)->first();
        if ($existingUser && $existingUser->hasVerifiedEmail()) {
            $this->error('The email has already been taken as Individual.');
            return self::FAILURE;
        }

        // Check existing Company
        $existingCompany = Company::where('email', $email)->first();
        if ($existingCompany && $existingCompany->hasVerifiedEmail()) {
            $this->error('The email has already been taken as Company.');
            return self::FAILURE;
        }

        $companyName = $this->option('company-name')
            ? ucfirst(strtolower(trim($this->option('company-name'))))
            : $this->deriveCompanyNameFromEmail($email);

        // No well-known defaults: generate strong passwords when none are given (shown in the summary table).
        $password = $this->option('password') ?: \Illuminate\Support\Str::password(16);
        $employeePassword = $this->option('employee-password') ?: \Illuminate\Support\Str::password(16);

        $employeeEmails = $this->resolveEmployeeEmails($email);
        $employeeCount = count($employeeEmails);

        $this->info("Creating company: {$companyName} ({$email})");
        $this->info("Employees to create: {$employeeCount}");

        try {
            $result = DB::transaction(function () use (
                $email,
                $companyName,
                $password,
                $employeeEmails,
                $employeePassword,
                $employeeCount
            ) {
                $company = $this->createCompany($email, $companyName, $password, $employeeCount);
                $created = [];
                $skipped = [];

                foreach ($employeeEmails as $index => $empEmail) {
                    $result = $this->createEmployeeWithCard($company, $empEmail, $employeePassword, $index + 1);
                    if ($result['created']) {
                        $created[] = $result['data'];
                    } else {
                        $skipped[] = $result['data'];
                    }
                }

                return [
                    'company' => $company,
                    'password' => $password,
                    'created' => $created,
                    'skipped' => $skipped,
                ];
            });

            $this->newLine();
            $this->info('Company created successfully.');
            $this->table(
                ['Field', 'Value'],
                [
                    ['ID', $result['company']->id],
                    ['Name', $result['company']->name],
                    ['Slug', $result['company']->slug],
                    ['Email', $result['company']->email],
                    ['Password', $result['password']],
                    ['Employee password', $employeePassword],
                ]
            );

            if (!empty($result['created'])) {
                $this->newLine();
                $this->info('Employees created:');
                $this->table(
                    ['Email', 'User ID', 'Employee ID', 'Card ID'],
                    array_map(fn ($r) => [$r['email'], $r['user_id'], $r['employee_id'], $r['card_id']], $result['created'])
                );
            }

            if (!empty($result['skipped'])) {
                $this->newLine();
                $this->warn('Skipped employees:');
                foreach ($result['skipped'] as $s) {
                    $this->line("  - {$s['email']}: {$s['reason']}");
                }
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Operation failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function deriveCompanyNameFromEmail(string $email): string
    {
        $local = explode('@', $email)[0] ?? 'company';
        $name = preg_replace('/[^a-zA-Z0-9]+/', ' ', $local);
        $name = trim($name) ?: 'Company';
        return ucwords(strtolower($name));
    }

    private function createCompany(
        string $email,
        string $name,
        string $password,
        int $employeeCount
    ): Company {
        $slug = Company::generateUniqueSlug($name);

        return Company::create([
            'name' => $name,
            'slug' => $slug,
            'email' => $email,
            'password' => Hash::make($password),
            'employees_size' => (string) $employeeCount,
            'email_verified_at' => now(),
        ]);
    }

    private function resolveEmployeeEmails(string $adminEmail): array
    {
        $explicit = $this->option('employee-emails');
        $count = (int) $this->option('employees');
        $domain = explode('@', $adminEmail)[1] ?? 'example.com';

        $emails = [];
        if ($explicit) {
            $emails = array_map('trim', explode(',', $explicit));
            $emails = array_values(array_filter($emails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        }

        if ($count > count($emails)) {
            $start = count($emails) + 1;
            for ($i = $start; $i <= $count; $i++) {
                $emails[] = "employee{$i}@{$domain}";
            }
        }

        return $emails;
    }

    private function createEmployeeWithCard(Company $company, string $email, string $password, int $index): array
    {
        $companyId = $company->id;
        $companyName = $company->name;

        $user = User::where('email', $email)->first();

        if ($user) {
            if (!in_array($user->type, ['employee', 'individual'])) {
                return [
                    'created' => false,
                    'data' => ['email' => $email, 'reason' => "User type '{$user->type}' cannot be added as employee."],
                ];
            }

            $alreadyInCompany = Employee::where('user_id', $user->id)->where('company_id', $companyId)->exists();
            if ($alreadyInCompany) {
                return [
                    'created' => false,
                    'data' => ['email' => $email, 'reason' => 'Already an employee in this company.'],
                ];
            }

            $updates = ['email_verified_at' => now()];
            if ($user->type === 'individual') {
                $updates['type'] = 'employee';
            }
            $user->update($updates);
        } else {
            $fName = $this->nameFromEmail($email, $index);
            $slug = Str::slug($fName) . '-' . rand(1000, 9999);
            while (User::where('profile_url_slug', $slug)->exists()) {
                $slug = Str::slug($fName) . '-' . rand(1000, 9999);
            }

            $user = User::create([
                'type' => 'employee',
                'fName' => $fName,
                'mName' => null,
                'lName' => null,
                'email' => $email,
                'password' => Hash::make($password),
                'phone_num' => '0000000',
                'profile_url_slug' => $slug,
                'email_verified_at' => now(),
            ]);
        }

        $employee = Employee::create([
            'user_id' => $user->id,
            'company_id' => $companyId,
            'department_id' => null,
            'position' => 'Member',
            'role' => 'employee',
            'status' => 'active',
        ]);

        $fullName = trim($user->fName . ' ' . ($user->mName ?? '') . ' ' . ($user->lName ?? '')) ?: $user->fName;

        $card = Card::create([
            'type' => 'EMPLOYEE',
            'user_id' => $user->id,
            'company_id' => $companyId,
            'company_name' => $companyName,
            'bio' => $user->bio,
            'phone_num' => $user->phone_num,
            'email' => $user->email,
            'full_name' => $fullName,
            'position' => $employee->position,
            'profile_image' => $user->profile_image,
            'card_number' => 1,
            'is_primary' => true,
        ]);

        return [
            'created' => true,
            'data' => [
                'email' => $email,
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'card_id' => $card->id,
            ],
        ];
    }

    private function nameFromEmail(string $email, int $index): string
    {
        $local = explode('@', $email)[0] ?? '';
        $parts = preg_replace('/[^a-zA-Z0-9]+/', ' ', $local);
        $parts = trim($parts);
        if ($parts) {
            return ucwords(strtolower($parts));
        }
        return "Employee {$index}";
    }
}
