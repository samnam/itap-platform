<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Models\Company;
use App\Services\SuperAdmin\CreateRandomLeadsService;
use Illuminate\Console\Command;

class CreateRandomLeadsCommand extends Command
{
    protected $signature = 'leads:create-random
        {company_id : The company ID to create leads for}
        {--count=10 : Number of random leads to create}';

    protected $description = 'Create random leads across Qatar (denser in Doha) for a company, using values from company cards and connected_with = Card Slug';

    public function __construct(
        private readonly CreateRandomLeadsService $createRandomLeadsService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $companyId = $this->argument('company_id');
        $count = (int) $this->option('count');

        $company = Company::find($companyId);
        if (!$company) {
            $this->error("Company not found: {$companyId}");
            return self::FAILURE;
        }

        $cards = Card::where('company_id', $company->id)
            ->with(['user:id,profile_url_slug', 'company:id,slug'])
            ->get();

        if ($cards->isEmpty()) {
            $this->error("No cards found for company: {$company->name}");
            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $this->createRandomLeadsService->createLeads($company, $cards, $count);

        $bar->finish();
        $this->newLine();
        $this->info("Created {$count} random leads for company '{$company->name}' across Qatar (~75% in Doha).");

        return self::SUCCESS;
    }
}
