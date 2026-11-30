<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ChangeUserPasswordCommand extends Command
{
    protected $signature = 'user:password {email : User or Company email address}
        {password : New password}';

    protected $description = 'Change a user or company password by email.';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $password = $this->argument('password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email format.');
            return self::FAILURE;
        }

        // Search in users table first
        $user = User::where('email', $email)->first();
        if ($user) {
            $user->password = Hash::make($password);
            $user->save();
            $this->info("Password updated successfully for User: {$user->email}.");
            return self::SUCCESS;
        }

        // Search in companies table
        $company = Company::where('email', $email)->first();
        if ($company) {
            $company->password = Hash::make($password);
            $company->save();
            $this->info("Password updated successfully for Company: {$company->email} ({$company->name}).");
            return self::SUCCESS;
        }

        $this->error("No user or company found with email '{$email}'.");
        return self::FAILURE;
    }
}
