<?php

namespace App\Console\Commands;

use App\Models\MemberDetail;
use App\Models\SingleLegIncome;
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
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 0]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;
            $masterid = $value->masterid;

            $activated_at = $value->activated_at;

            $totalMembers = MemberDetail::where('activated_at', '>=', $activated_at)->where('memberid', '!=', $memberid)->count();

            if ($totalMembers >= 5) {
                $amount = 10;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->masterid = $masterid;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->level_status = 0;
                    $insert->pool = 'Pool 1';
                    $insert->save();

                    $value->rank_status += 1;
                    $value->save();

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
                            'Single Leg Income',
                            'Single Leg Income Amount Added into Master Wallet from Slave ID ' . $memberid
                        );
                    }
                }
            }
        }

        return Command::SUCCESS;
    }
}
