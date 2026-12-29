<?php

namespace App\Console\Commands;

use App\Models\MemberDetail;
use App\Models\PackageDetail;
use App\Models\RecycleId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DaoRecycleIds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:dao-recycle-ids';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate 62 $20 Slave IDs (4 per minute) for DAO members who reached 4x capping.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!Schema::hasTable('recycle_ids')) {
            $this->error('recycle_ids table does not exist.');
            return Command::FAILURE;
        }

        $daoMembers = MemberDetail::where([
            ['status', 'Active'],
            ['dao_status', 1],
        ])->get();

        foreach ($daoMembers as $member) {
            $memberid = $member->memberid;
            $cap = (float) capping($memberid);
            $achieved = (float) Income3xachieved($memberid);

            if ($cap <= 0 || $achieved < $cap) {
                continue;
            }

            $existing = RecycleId::where('memberid', $memberid)->first();
            if (!$existing) {
                $rec = new RecycleId();
                $rec->memberid = $memberid;
                $rec->total_ids = 62;
                $rec->created_count = 0;
                $rec->slave_ids = [];
                $rec->status = 'Processing';
                $rec->save();
            }
        }

        $pendingRecycles = RecycleId::where('status', 'Processing')
            ->whereColumn('created_count', '<', 'total_ids')
            ->get();

        $totalCreatedThisRun = 0;
        $package_amount = 20;

        foreach ($pendingRecycles as $pending) {
            $createdForMember = DB::transaction(function () use ($pending, $package_amount): int {
                $recycle = RecycleId::whereKey($pending->id)->lockForUpdate()->first();
                if (!$recycle || $recycle->status !== 'Processing' || $recycle->created_count >= $recycle->total_ids) {
                    return 0;
                }

                $master = MemberDetail::where('memberid', $recycle->memberid)->lockForUpdate()->first();
                if (!$master || $master->status !== 'Active') {
                    return 0;
                }

                $batchSize = min(4, (int) $recycle->total_ids - (int) $recycle->created_count);
                $slaveIds = is_array($recycle->slave_ids) ? $recycle->slave_ids : [];
                $now = now();
                $memberid = $master->memberid;

                for ($i = 1; $i <= $batchSize; $i++) {
                    $nextIndex = (int) $recycle->created_count + 1;
                    $position = ($nextIndex % 2 === 1) ? 'Left' : 'Right';

                    $memid = userId();
                    $var = new MemberDetail();
                    $var->memberid = $memid;
                    $var->masterid = $memberid;
                    $var->sponsorid = $memberid;
                    $var->position = $position;
                    $var->name = $master->name;
                    $var->email = $master->email;
                    $var->mobile = $master->mobile;
                    $var->password = $master->password;
                    $var->txn_password = $master->txn_password;
                    $var->country = $master->country;
                    $var->member_type = 'Slave';
                    $var->status = 'Active';
                    $var->activated_at = $now;
                    $var->package = $package_amount;
                    $var->self_biz = $package_amount;
                    $var->team_biz = $package_amount;
                    $var->save();

                    $staking = new PackageDetail();
                    $staking->memberid = $memid;
                    $staking->masterid = $memberid;
                    $staking->package = $package_amount;
                    $staking->package_value = $package_amount;
                    $staking->package_type = 'Activaction';
                    $staking->status = 'Active';
                    $staking->save();

                    updateDownline($memberid);
                    app(\App\Services\PoolService::class)->enterV1Pool($memid);

                    $wallet = $master->wallet;
                    $master->wallet -= $package_amount;
                    $master->save();

                    updateUpline($memberid, $memid);
                    binary_count_update($memid, $memberid, $position);
                    addPlacementId($memid, $memberid, $position);

                    $var->refresh();
                    binary_biz_update($memid, $var->placementid, $position, $package_amount);
                    team_biz_update($memberid, $package_amount);

                    walletTransfer(
                        $memberid,
                        $package_amount,
                        'credit',
                        $wallet,
                        'Activaction',
                        'Member ' . $memid . ' Activaction ' . $package_amount . ' $ deducted from Fund wallet'
                    );

                    $recycle->created_count = $nextIndex;
                    $slaveIds[] = $memid;
                }

                $recycle->slave_ids = $slaveIds;
                if ($recycle->created_count >= $recycle->total_ids) {
                    $recycle->status = 'Completed';
                    $recycle->completed_at = $now;
                }
                $recycle->save();

                return $batchSize;
            });

            $totalCreatedThisRun += $createdForMember;
        }

        $this->info('Created ' . $totalCreatedThisRun . ' recycle slave ID(s) this run.');

        return Command::SUCCESS;
    }
}
