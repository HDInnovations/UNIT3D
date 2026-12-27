<?php

declare(strict_types=1);

/**
 * NOTICE OF LICENSE.
 *
 * UNIT3D Community Edition is open-sourced software licensed under the GNU Affero General Public License v3.0
 * The details is bundled with this project in the file LICENSE.txt.
 *
 * @project    UNIT3D Community Edition
 *
 * @author     HDVinnie <hdinnovations@protonmail.com>
 * @license    https://www.gnu.org/licenses/agpl-3.0.en.html/ GNU Affero General Public License v3.0
 */

namespace App\Console\Commands;

use App\Models\History;
use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AutoRefundDownload extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auto:refund_download';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refunds download to users based on seed time.';

    /**
     * Execute the console command.
     *
     * @throws Exception|Throwable If there is an error during the execution of the command.
     */
    final public function handle(): void
    {
        $MIN_SEEDTIME = config('hitrun.seedtime');
        $FULL_REFUND_SEEDTIME = 12 * 30 * 24 * 60 * 60 + $MIN_SEEDTIME;
        $COMMAND_RUN_PERIOD = 24 * 60 * 60; // This command is run every 24 hours

        $refundableHistories = History::query()
            ->join('torrents', 'torrents.id', '=', 'history.torrent_id')
            ->join('users', 'users.id', '=', 'history.user_id')
            ->join('groups', 'groups.id', '=', 'users.group_id')
            ->where('history.active', '=', 1)
            ->where('history.seeder', '=', 1)
            ->where('history.seedtime', '>=', $MIN_SEEDTIME)
            ->where('history.seedtime', '<=', $FULL_REFUND_SEEDTIME + $MIN_SEEDTIME + $COMMAND_RUN_PERIOD)
            ->where('history.created_at', '<=', now()->subSeconds($MIN_SEEDTIME))
            ->whereColumn('torrents.user_id', '!=', 'history.user_id')
            ->when(!config('other.refundable'), fn ($query) => $query->where(
                fn ($query) => $query
                    ->where('groups.is_refundable', '=', true)
                    ->orWhere('torrents.refundable', '=', true)
            ));

        $refundedDownloadDelta = 'LEAST(history.downloaded, LEAST(1, history.seedtime / '.(int) $FULL_REFUND_SEEDTIME.') * torrents.size) - history.refunded_download';

        // Batched by user so each transaction only briefly locks the rows the announce also writes
        $refundableHistories->clone()
            ->distinct()
            ->orderBy('history.user_id')
            ->pluck('history.user_id')
            ->chunk(1000)
            ->each(fn ($userIds) => DB::transaction(function () use ($refundableHistories, $refundedDownloadDelta, $userIds): void {
                $histories = $refundableHistories->clone()->whereIn('history.user_id', $userIds);

                // Refund each user the sum of all their torrents. A joined update only
                // updates each user once, so it would refund just one of their torrents.
                User::withoutTimestamps(
                    fn () => User::query()
                        ->joinSub(
                            $histories->clone()
                                ->select('history.user_id')
                                /** @phpstan-ignore argument.type (Raw bindings are fine because we cast it to an integer first before concatenating with string literals) */
                                ->selectRaw('SUM('.$refundedDownloadDelta.') AS refunded_download_delta')
                                ->groupBy('history.user_id'),
                            'refunds',
                            fn ($join) => $join->on('refunds.user_id', '=', 'users.id'),
                        )
                        ->update([
                            'users.downloaded' => DB::raw('GREATEST(0, users.downloaded - refunds.refunded_download_delta)'),
                        ])
                );

                History::withoutTimestamps(
                    fn () => $histories->clone()
                        ->update([
                            /** @phpstan-ignore argument.type (Raw bindings are fine because we cast it to an integer first before concatenating with string literals) */
                            'history.refunded_download' => DB::raw('history.refunded_download + ('.$refundedDownloadDelta.')'),
                        ])
                );
            }, 5));

        $this->comment('Automated download refund command complete');
    }
}
