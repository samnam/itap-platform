<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AssignEmployeeAvatarsCommand extends Command
{
    protected $signature = 'company:assign-avatars
        {company? : Company name or slug (omit to process all companies)}
        {--force : Overwrite existing profile images}
        {--dry-run : Preview changes without saving}';

    protected $description = 'Assign random sex-based avatars to employee user profiles and cards.';

    private const AVATAR_BASE     = 'images/avatars';
    private const AVATAR_BASE_URL = 'https://app.itap.qa';

    public function handle(): int
    {
        $companyIdentifier = $this->argument('company');
        $force             = (bool) $this->option('force');
        $dryRun            = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN — no changes will be saved.');
        }

        $maleAvatars   = $this->loadAvatars('male');
        $femaleAvatars = $this->loadAvatars('female');

        if ($maleAvatars->isEmpty() && $femaleAvatars->isEmpty()) {
            $this->error('No avatar images found in public/' . self::AVATAR_BASE . '/{male,female}/');
            return self::FAILURE;
        }

        $this->line("Male avatars found   : {$maleAvatars->count()}");
        $this->line("Female avatars found : {$femaleAvatars->count()}");

        $query = Employee::with(['user', 'company'])
            ->whereHas('user');

        if ($companyIdentifier) {
            $company = Company::where('name', $companyIdentifier)
                ->orWhere('slug', $companyIdentifier)
                ->orWhere(DB::raw('LOWER(name)'), strtolower($companyIdentifier))
                ->first();

            if (!$company) {
                $this->error("Company not found: \"{$companyIdentifier}\"");
                return self::FAILURE;
            }

            $this->info("Processing company: {$company->name} (ID: {$company->id})");
            $query->where('company_id', $company->id);
        } else {
            $this->info('Processing all companies.');
        }

        $updated = 0;
        $skipped = 0;

        $query->chunk(100, function (Collection $employees) use (
            $maleAvatars,
            $femaleAvatars,
            $force,
            $dryRun,
            &$updated,
            &$skipped
        ) {
            foreach ($employees as $employee) {
                $user = $employee->user;

                if (!$force && $user->profile_image) {
                    $skipped++;
                    continue;
                }

                $avatars = $this->resolveAvatarPool($user->sex, $maleAvatars, $femaleAvatars);

                if ($avatars->isEmpty()) {
                    $skipped++;
                    continue;
                }

                $avatarUrl = $avatars->random();

                if (!$dryRun) {
                    DB::transaction(function () use ($user, $employee, $avatarUrl) {
                        $user->update(['profile_image' => $avatarUrl]);

                        Card::where('user_id', $user->id)
                            ->where('company_id', $employee->company_id)
                            ->where('type', 'EMPLOYEE')
                            ->update(['profile_image' => $avatarUrl]);
                    });
                }

                $this->line(sprintf(
                    '  [%s] %s (%s) → %s',
                    $dryRun ? 'preview' : 'updated',
                    $user->email,
                    $user->sex ?: 'unknown sex',
                    basename($avatarUrl)
                ));

                $updated++;
            }
        });

        $this->newLine();
        $this->info($dryRun ? 'Preview complete.' : 'Done.');
        $this->table(
            ['Action', 'Count'],
            [
                [$dryRun ? 'Would update' : 'Updated', $updated],
                ['Skipped (already has image)', $skipped],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * Load all avatar filenames from a gender subfolder as full public URLs.
     */
    private function loadAvatars(string $gender): Collection
    {
        $dir = public_path(self::AVATAR_BASE . '/' . $gender);

        if (!is_dir($dir)) {
            return collect();
        }

        return collect(scandir($dir))
            ->filter(fn(string $f) => preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f))
            ->map(fn(string $f) => self::AVATAR_BASE_URL . '/' . self::AVATAR_BASE . '/' . $gender . '/' . $f)
            ->values();
    }

    /**
     * Pick the avatar pool based on stored sex value.
     * Falls back to a merged pool when sex is unknown.
     */
    private function resolveAvatarPool(?string $sex, Collection $male, Collection $female): Collection
    {
        $normalized = strtolower(trim($sex ?? ''));

        if (in_array($normalized, ['male', 'm'])) {
            return $male;
        }

        if (in_array($normalized, ['female', 'f'])) {
            return $female;
        }

        // Unknown sex — pick from either pool
        return $male->merge($female);
    }
}
