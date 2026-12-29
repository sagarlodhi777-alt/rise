<?php

namespace App\Console\Commands;

use App\Models\BinaryIncome;
use App\Models\MemberDetail;
use Illuminate\Console\Command;

class BinaryIncomeDis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:binary-income-dis';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute binary matching income for active members.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $members = MemberDetail::where([['status', 'Active'], ['left_balance', '>=', 20], ['right_balance', '>=', 20]])->get();
        foreach ($members as $member) {

            $left = $member['left_balance'];
            $right = $member['right_balance'];

            if ($left != 0 && $right != 0) {

                $left_balance = 0;
                $right_balance = 0;

                if ($left > $right) {
                    $matching = $right;
                    $left_balance = $left - $right;
                    $right_balance = 0;
                } elseif ($right > $left) {
                    $matching = $left;
                    $right_balance = $right - $left;
                    $left_balance = 0;
                } elseif ($right == $left) {
                    $matching = $left;
                    $left_balance = 0;
                    $right_balance = 0;
                }
                $memberid = $member['memberid'];
                $masterid = $member['masterid'];

                if ($matching > 0) {

                    $rate = 3;

                    $capping = capping($memberid);
                    $achieved = Income3xachieved($memberid);
                    $balance = $capping - $achieved;

                    $c_amount = $rate * $matching / 100;

                    if ($c_amount > $balance) {
                        $amount = $balance;
                        $flushout = $c_amount - $balance;
                    } else {
                        $amount = $c_amount;
                        $flushout = 0;
                    }

                    $frd_left = checkForwarded($memberid, 'Left');
                    $frd_right = checkForwarded($memberid, 'Right');

                    $var = new BinaryIncome();
                    $var->memberid = $memberid;
                    $var->masterid = $masterid;

                    $var->left_forwarded = $frd_left;
                    $var->left_new = $left - $frd_left;
                    $var->total_left = $left;
                    $var->right_forwarded = $frd_right;
                    $var->right_new = $right - $frd_right;
                    $var->total_right = $right;
                    $var->matching = $matching;
                    $var->total_amount = $c_amount;
                    $var->flushout = $flushout;
                    $var->amount = $amount;
                    $var->forward_left = $left_balance;
                    $var->forward_right = $right_balance;
                    $var->status = 'Paid';
                    $var->save();

                    $member->left_balance = $left_balance;
                    $member->right_balance = $right_balance;
                    $member->save();

                    $master = MemberDetail::where('memberid', $member->masterid)->first();
                    if ($amount > 0 && $master) {

                        $wallet = $master->wallet;
                        $master->wallet += $amount;
                        $master->save();

                        walletTransfer($master->memberid, $amount, 'debit', $wallet, 'Binary Income', 'Binary Income Amount Added into wallet.');
                    }
                }
            }
        }

        return Command::SUCCESS;
    }
}
