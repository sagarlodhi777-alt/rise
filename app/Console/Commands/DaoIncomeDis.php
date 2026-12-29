<?php

namespace App\Console\Commands;

use App\Models\DaoIncome;
use App\Models\MemberDetail;
use App\Models\PackageDetail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DaoIncomeDis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:dao-income-dis';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Distribute daily DAO income based on yesterday CTO.';

    private function dailyCTO()
    {
        $count = PackageDetail::whereDate('created_at', date('Y-m-d', strtotime('-1 day')))->count();
        return $count * 2;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cto = $this->dailyCTO();
        $members = MemberDetail::where([['status', 'Active'], ['dao_status', 1]])->get();
        $membersCount = count($members);

        if ($cto <= 0 || $membersCount <= 0) {
            return Command::SUCCESS;
        }

        $total_amount = ($cto / 100) * 5;
        $perMemberAmount = $total_amount / $membersCount;
        $now = Carbon::now();

        foreach ($members as $value) {
            $memberid = $value->memberid;
            $masterid = $value->masterid;

            // Daily duplicate payout guard
            $alreadyPaid = DaoIncome::where('memberid', $memberid)
                ->whereDate('created_at', date('Y-m-d'))
                ->exists();

            if ($alreadyPaid) {
                continue;
            }

            $capping = capping($memberid);
            $achieved = Income3xachieved($memberid);
            $balance = $capping - $achieved;
            $amount = $balance <= $perMemberAmount ? $balance : $perMemberAmount;

            if ($amount <= 0) {
                continue;
            }

            DB::transaction(function () use ($value, $memberid, $masterid, $cto, $membersCount, $total_amount, $amount) {
                $insert = new DaoIncome();
                $insert->memberid = $memberid;
                $insert->masterid = $masterid;
                $insert->monthly_cto = $cto;
                $insert->members = $membersCount;
                $insert->total_amount = $total_amount;
                $insert->amount = $amount;
                $insert->dao_rank = 'Member';
                $insert->status = 'Paid';
                $insert->save();

                // Master ID find
                $master = MemberDetail::where('memberid', $value->masterid)
                    ->lockForUpdate()
                    ->first();

                // Master wallet mein income add
                if ($master) {
                    $wallet = $master->wallet;
                    $master->wallet += $amount;
                    $master->save();

                    walletTransfer(
                        $master->memberid,
                        $amount,
                        'debit',
                        $wallet,
                        'DAO Income',
                        'DAO Income amount has been transferred into Master wallet from Slave ID ' . $memberid
                    );
                }
            });
        }

        return Command::SUCCESS;
    }
}
