<?php

namespace App\Console\Commands;

use App\Services\PoolService;
use Illuminate\Console\Command;

class SingleLegIncome1 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:single-leg-income-1';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute Single Leg Pool 1 income.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        app(PoolService::class)->distributeSingleLegPoolIncome('V1');

        return Command::SUCCESS;
    }
}
