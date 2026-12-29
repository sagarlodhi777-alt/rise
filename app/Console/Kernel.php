<?php

namespace App\Console;

use App\Models\Setting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    protected $commands = [
        \App\Console\Commands\RewardGen::class,
        \App\Console\Commands\DaoRecycleIds::class,
        \App\Console\Commands\BinaryIncomeDis::class,
        \App\Console\Commands\SingleLegLevelIncomeDis::class,
        \App\Console\Commands\SingleLegIncome1::class,
        \App\Console\Commands\SingleLegIncome2::class,
        \App\Console\Commands\SingleLegIncome3::class,
        \App\Console\Commands\SingleLegIncome4::class,
        \App\Console\Commands\DaoIncomeDis::class,
        \App\Console\Commands\RecoveryIncomeDis::class,
    ];
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        
        $schedule->command('app:single-leg-income-1')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:single-leg-income-2')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:single-leg-income-3')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:single-leg-income-4')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:single-leg-level-income-dis')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:reward-gen')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('app:dao-recycle-ids')->everyMinute()->withoutOverlapping();
        $schedule->command('app:binary-income-dis')->daily()->withoutOverlapping();
        $schedule->command('app:dao-income-dis')->daily()->withoutOverlapping();
        $schedule->command('app:recovery-income-dis')->daily()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
