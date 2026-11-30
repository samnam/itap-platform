<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Replaces well-known default passwords (from old imports and setup tools) with random ones
 * and signs those accounts out. Owners then set a new password with "Forgot password".
 *
 * Run once on production at an agreed time: affected people can't log in until they reset.
 *   php artisan itap:expire-default-passwords --dry-run   (count only)
 *   php artisan itap:expire-default-passwords             (apply)
 */
class ExpireDefaultPasswords extends Command
{
    protected $signature = 'itap:expire-default-passwords {--dry-run : Only count affected accounts}';

    protected $description = 'Replace known default passwords with random ones and sign those accounts out';

    /** Defaults that were hard-coded in earlier versions of the backend. */
    private const KNOWN_DEFAULTS = ['12345678', '123456789'];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $counts = [];

        foreach ([User::class, Company::class] as $model) {
            $model::query()->whereNotNull('password')->select(array_merge(['id', 'password'], $model === User::class ? ['type'] : []))
                ->chunkById(200, function ($accounts) use ($model, $dryRun, &$counts) {
                    foreach ($accounts as $account) {
                        if (! $this->usesDefault($account->password)) {
                            continue;
                        }
                        $label = $model === User::class ? ($account->type ?? 'user') : 'company';
                        $counts[$label] = ($counts[$label] ?? 0) + 1;

                        if (! $dryRun) {
                            $model::whereKey($account->id)->update(['password' => Hash::make(Str::password(40))]);
                            $account->tokens()->delete();
                        }
                    }
                });
        }

        $total = array_sum($counts);
        $this->table(['Account type', 'Accounts'], collect($counts)->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->info($dryRun
            ? "$total account(s) use a default password. Nothing changed (dry run)."
            : "$total account(s) secured: password replaced and signed out. They must use \"Forgot password\".");

        return self::SUCCESS;
    }

    private function usesDefault(string $hash): bool
    {
        foreach (self::KNOWN_DEFAULTS as $default) {
            if (Hash::check($default, $hash)) {
                return true;
            }
        }

        return false;
    }
}
