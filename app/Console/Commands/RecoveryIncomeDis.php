<?php

namespace App\Console\Commands;

use App\Models\MemberDetail;
use App\Models\RecoveryIncome;
use App\Models\SingleLegIncome;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RecoveryIncomeDis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:recovery-income-dis';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute monthly recovery income for eligible active members.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        $members = MemberDetail::where([
            ['status', 'Active'],
            ['package', '>', 0],
        ])->get();

        foreach ($members as $value) {

            $memberid = $value->memberid;
            $masterid = $value->masterid;

            $packageAmount = (float) $value->package;

            if ($packageAmount <= 0) {
                continue;
            }

            // Member must have been active for at least 1 month
            $activeFrom = $value->activated_at ?? $value->package_activated_at ?? $value->created_at;

            if (!$activeFrom || Carbon::parse($activeFrom)->copy()->addMonthNoOverflow()->gt($now)) {
                continue;
            }

            // If Single Leg Income grew within the last 1 month, Recovery Income stops/pauses
            $lastSingleLeg = SingleLegIncome::where('memberid', $memberid)
                ->where('status', 'Paid')
                ->whereNotNull('created_at')
                ->latest('created_at')
                ->first();

            if ($lastSingleLeg && Carbon::parse($lastSingleLeg->created_at)->copy()->addMonthNoOverflow()->gt($now)) {
                continue;
            }

            // Monthly payout guard: skip if recovery was already paid within the last 1 month
            $lastRecovery = RecoveryIncome::where('memberid', $memberid)
                ->where('status', 'Paid')
                ->whereNotNull('created_at')
                ->latest('created_at')
                ->first();

            if ($lastRecovery && Carbon::parse($lastRecovery->created_at)->copy()->addMonthNoOverflow()->gt($now)) {
                continue;
            }

            // Cap recovery strictly at 100% of package amount
            $alreadyRecovered = (float) RecoveryIncome::where('memberid', $memberid)
                ->where('status', 'Paid')
                ->sum('amount');

            $package_amount = $packageAmount * 1.5;

            $remainingCap = round($package_amount - $alreadyRecovered, 4);

            if ($remainingCap <= 0) {
                continue;
            }

            $monthlyAmount = round($package_amount * 5 / 100, 4);

            $amount = $remainingCap <= $monthlyAmount ? $remainingCap : $monthlyAmount;

            if ($amount > 0) {

                $installment = RecoveryIncome::where('memberid', $memberid)->count() + 1;

                $insert = new RecoveryIncome();
                $insert->memberid = $memberid;
                $insert->masterid = $masterid;
                $insert->package_amount = $package_amount;
                $insert->rate = 5;
                $insert->installment = $installment;
                $insert->amount = $amount;
                $insert->total_recovered = round($alreadyRecovered + $amount, 4);
                $insert->status = 'Paid';
                $insert->save();

                // Master ID find
                $master = MemberDetail::where('memberid', $value->masterid)->first();

                // Master wallet mein income add
                if ($amount > 0 && $master) {

                    $wallet = $master->wallet;
                    $master->wallet += $amount;
                    $master->save();

                    walletTransfer(
                        $master->memberid,
                        $amount,
                        'debit',
                        $wallet,
                        'Recovery Income',
                        'Recovery Income amount has been transferred into Master wallet from Slave ID ' . $memberid
                    );
                }
            }
        }

        return Command::SUCCESS;
    }
}
