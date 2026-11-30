<?php

namespace App\Console\Commands;

use App\Services\SuperAdmin\FakeAnalyticsService;
use Illuminate\Console\Command;
use RuntimeException;

class FakeAnalyticsCommand extends Command
{
    protected $signature = 'analytics:fake {email : Company or user email to target}
        {--days=30 : Number of days to simulate}
        {--clear : Clear existing stats before seeding}';

    protected $description = 'Generate fake spiky-random analytics for a company (card_hourly_stats, visits, card_location_stats)';

    public function __construct(
        private readonly FakeAnalyticsService $fakeAnalyticsService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $days = (int) $this->option('days');
        $clear = (bool) $this->option('clear');

        $company = $this->fakeAnalyticsService->resolveCompanyByEmail($email);
        if ($company === null) {
            $this->error("Company not found for email: {$email} (tried company and user lookup)");

            return self::FAILURE;
        }

        try {
            $result = $this->fakeAnalyticsService->generateForCompany($company, $days, $clear);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(
            "Done for {$result['company_name']}: "
            . "{$result['hourly_stat_slots']} hourly stat slots, "
            . "{$result['visits_created']} visits, "
            . "{$result['location_records']} location records."
        );

        return self::SUCCESS;
    }
}
