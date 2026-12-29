<?php

namespace App\Console\Commands;

use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\SingleLegIncome;
use Illuminate\Console\Command;

class SingleLegLevelIncomeDis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:single-leg-level-income-dis';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute 15-level income generated from single leg incomes.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $incomes = SingleLegIncome::where([['status', 'Paid'], ['level_status', 0]])->whereDate('created_at', date('Y-m-d'))->get();
        foreach ($incomes as $value) {

            $memberid = $value['memberid'];
            $masterid = $value['masterid'];
            $name = getName($memberid);
            $share = $value['amount'];
            $sponsorid = getSponsorid($memberid);

            $limit = 16;
            for ($i = 1; $i < $limit; $i++) {
                $level = $i;

                $level_amount = $share / 100 * levelRate($level);

                if ($sponsorid != 'Root') {
                    $var = MemberDetail::where('memberid', $sponsorid)->first();
                    $status = $var->status;
                    $downline = $var->downline;

                    $capping = capping($sponsorid);
                    $achieved = Income3xachieved($sponsorid);
                    $balance = $capping - $achieved;

                    if ($balance <= $level_amount) {
                        $amount = $balance;
                    } else {
                        $amount = $level_amount;
                    }

                    if ($amount > 0 && $status == 'Active') {

                        $insert = new LevelIncome();
                        $insert->memberid = $sponsorid;
                        $insert->masterid = $masterid;
                        $insert->level = $level;
                        $insert->level_id = $memberid;
                        $insert->amount = $amount;
                        $insert->downline = $downline;
                        $insert->name = $name;
                        // $insert->staking_income = $share;

                        if ($level >= 1 && $level <= 15 && $downline >= $level) {

                            $insert->status = 'Paid';
                            $insert->save();

                            // Master ID find
                            $master = MemberDetail::where('memberid', $var->masterid)->first();

                            if ($amount > 0 && $master) {

                                $wallet = $master->wallet;
                                $master->wallet += $amount;
                                $master->save();

                                walletTransfer(
                                    $master->memberid,
                                    $amount,
                                    'debit',
                                    $wallet,
                                    'Level Income',
                                    $i . ' Level Income Amount Added into Master Wallet from Slave ID ' . $sponsorid
                                );
                            }

                        } else {
                            $insert->status = 'Flushed';
                            $insert->save();
                        }
                    }

                    $sponsorid = $var['sponsorid'];
                }
            }
            $update = SingleLegIncome::where('id', $value->id)->update(['level_status' => 1]);
        }

        return Command::SUCCESS;
    }
}
