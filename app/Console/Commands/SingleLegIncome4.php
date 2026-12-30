<?php

namespace App\Console\Commands;

use App\Services\PoolService;
use Illuminate\Console\Command;

class SingleLegIncome4 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:single-leg-income-4';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute Single Leg Pool 4 income.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        app(PoolService::class)->distributeSingleLegPoolIncome('V4');

        return Command::SUCCESS;
    }
}
