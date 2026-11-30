<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use App\Models\Company;
use App\Models\CompanyStatistic;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanCompanyFakeDataCommand extends Command
{
    protected $signature = 'company:fake:clean {email : Company or user email used to resolve the company (same rules as analytics:fake)}
        {--dry-run : List what would be deleted without changing data}
        {--force : Skip confirmation prompts}
        {--skip-employees : Do not remove employee users}
        {--skip-analytics : Do not remove hourly stats, visits, location stats, leads, or reset company_statistics}
        {--all-employees : Remove every employee for the company except admin role and users whose email matches the company email (still requires confirmation or --force)}';

    protected $description = 'Remove demo/seed-style data for a company: analytics (stats, visits, leads), and employees created by company:setup (employee{n}@domain) or optionally all employees.';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $company = $this->resolveCompany($email);
        if (!$company) {
            $this->error("Company not found for email: {$email} (tried company and user lookup)");

            return self::FAILURE;
        }

        $cards = Card::where('company_id', $company->id)->get();
        $cardIds = $cards->pluck('id')->all();

        $this->info("Company: {$company->name} (ID {$company->id})");
        if ($cardIds === []) {
            $this->warn('No cards found for this company; analytics cleanup will only affect company-scoped visits and company_statistics.');
        }

        $analyticsSummary = $this->describeAnalyticsCleanup($company->id, $cardIds);
        $employeeSummary = $this->describeEmployeeCleanup($company, (bool) $this->option('all-employees'));

        if (!$this->option('skip-analytics')) {
            $this->newLine();
            $this->info('Analytics & leads (all leads on company cards are removed, same as analytics:fake --clear):');
            foreach ($analyticsSummary as $line) {
                $this->line('  ' . $line);
            }
        }

        if (!$this->option('skip-employees')) {
            $this->newLine();
            $this->info('Employees to remove:');
            foreach ($employeeSummary['lines'] as $line) {
                $this->line('  ' . $line);
            }
            if ($employeeSummary['users']->isEmpty()) {
                $this->warn('  (none matched)');
            }
        }

        if ($dryRun) {
            $this->newLine();
            $this->comment('Dry run — no changes made.');

            return self::SUCCESS;
        }

        if (!$force && !$this->confirm('Proceed with deletion?', false)) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        if (!$this->option('skip-analytics')) {
            DB::transaction(function () use ($company, $cardIds) {
                if ($cardIds !== []) {
                    CardHourlyStat::whereIn('card_id', $cardIds)->delete();
                    Lead::whereIn('card_id', $cardIds)->delete();
                    CardLocationStat::whereIn('card_id', $cardIds)->delete();
                }
                DB::table('visits')
                    ->where(function ($q) use ($company, $cardIds) {
                        $q->where('company_id', $company->id);
                        if ($cardIds !== []) {
                            $q->orWhereIn('card_id', $cardIds);
                        }
                    })
                    ->delete();

                CompanyStatistic::where('company_id', $company->id)->update([
                    'taps_count'   => 0,
                    'visits_count' => 0,
                ]);
            });
            $this->info('Analytics data cleared.');
        }

        if (!$this->option('skip-employees')) {
            $removed = 0;
            foreach ($employeeSummary['users'] as $user) {
                $user->delete();
                $removed++;
            }
            $this->info("Removed {$removed} employee user(s) (cascades employees and their cards).");
        }

        return self::SUCCESS;
    }

    private function resolveCompany(string $email): ?Company
    {
        $company = Company::where('email', $email)->first();
        if ($company) {
            return $company;
        }

        $user = User::where('email', $email)->first();
        if ($user && $user->company_id) {
            return Company::find($user->company_id);
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function describeAnalyticsCleanup(int $companyId, array $cardIds): array
    {
        $lines = [];

        if ($cardIds !== []) {
            $lines[] = 'card_hourly_stats: ' . CardHourlyStat::whereIn('card_id', $cardIds)->count();
            $lines[] = 'leads (on company cards): ' . Lead::whereIn('card_id', $cardIds)->count();
            $lines[] = 'card_location_stats: ' . CardLocationStat::whereIn('card_id', $cardIds)->count();
        } else {
            $lines[] = 'card_hourly_stats: 0 (no cards)';
            $lines[] = 'leads (on company cards): 0 (no cards)';
            $lines[] = 'card_location_stats: 0 (no cards)';
        }

        $visitCount = DB::table('visits')
            ->where(function ($q) use ($companyId, $cardIds) {
                $q->where('company_id', $companyId);
                if ($cardIds !== []) {
                    $q->orWhereIn('card_id', $cardIds);
                }
            })
            ->count();
        $lines[] = 'visits (company_id or card_id in company cards): ' . $visitCount;

        $stat = CompanyStatistic::where('company_id', $companyId)->first();
        if ($stat) {
            $lines[] = "company_statistics: reset taps_count ({$stat->taps_count}) and visits_count ({$stat->visits_count}) to 0";
        } else {
            $lines[] = 'company_statistics: no row';
        }

        return $lines;
    }

    /**
     * @return array{lines: list<string>, users: \Illuminate\Support\Collection<int, User>}
     */
    private function describeEmployeeCleanup(Company $company, bool $allEmployees): array
    {
        $companyEmail = strtolower((string) $company->email);
        $domain = explode('@', $companyEmail)[1] ?? '';

        $employees = Employee::query()
            ->where('company_id', $company->id)
            ->with('user')
            ->get();

        $lines = [];
        $toDelete = collect();

        foreach ($employees as $employee) {
            $user = $employee->user;
            if (!$user) {
                continue;
            }

            $userEmail = strtolower((string) $user->email);

            if ($userEmail === $companyEmail) {
                $lines[] = "skip {$userEmail} (matches company login email)";

                continue;
            }

            if ($employee->role === 'admin') {
                $lines[] = "skip {$userEmail} (employee role is admin)";

                continue;
            }

            $isFakePattern = $domain !== '' && (bool) preg_match(
                '/^employee\d+@' . preg_quote($domain, '/') . '$/',
                $userEmail
            );

            if ($allEmployees || $isFakePattern) {
                $toDelete->push($user);
                $lines[] = ($allEmployees ? 'remove (all-employees): ' : 'remove (employee{n}@domain): ') . $userEmail;
            } else {
                $lines[] = "skip {$userEmail} (not employee{n}@{$domain}; use --all-employees to remove)";
            }
        }

        return [
            'lines'  => $lines,
            'users'  => $toDelete->unique('id')->values(),
        ];
    }
}
