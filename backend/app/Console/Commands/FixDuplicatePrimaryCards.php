<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up for finding #16: owners with more than one primary card keep only
 * their most recently updated active primary card (or the most recent one if none is active).
 */
class FixDuplicatePrimaryCards extends Command
{
    protected $signature = 'itap:fix-duplicate-primary-cards {--dry-run : Only list what would change}';
    protected $description = 'Leave each card owner with a single primary card';

    public function handle(): int
    {
        $userIds = DB::table('cards')->whereNull('deleted_at')->where('is_primary', true)->whereNotNull('user_id')
            ->groupBy('user_id')->havingRaw('count(*) > 1')->pluck('user_id');

        $changed = 0;
        foreach ($userIds as $userId) {
            $cards = DB::table('cards')->whereNull('deleted_at')->where('is_primary', true)->where('user_id', $userId)
                ->orderByRaw("status = 'ACTIVE' desc")->orderByDesc('updated_at')->get(['id', 'card_number', 'status']);
            $keep = $cards->shift();
            $this->line("User {$userId}: keep card #{$keep->card_number}, unset ".$cards->pluck('card_number')->map(fn ($n) => "#$n")->join(', '));
            if (! $this->option('dry-run')) {
                DB::table('cards')->whereIn('id', $cards->pluck('id'))->update(['is_primary' => false, 'updated_at' => now()]);
            }
            $changed += $cards->count();
        }

        $this->info(($this->option('dry-run') ? 'Would change ' : 'Changed ')."{$changed} card(s) for ".count($userIds).' owner(s).');

        return self::SUCCESS;
    }
}
