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

use App\Enums\UserGroup;
use App\Models\Group;
use App\Models\User;
use App\Services\Unit3dAnnounce;
use Exception;
use Illuminate\Console\Command;
use Throwable;

class AutoGroup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auto:group {user_ids?*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically change a users group class if requirements met';

    /**
     * Execute the console command.
     *
     * @throws Exception|Throwable If there is an error during the execution of the command.
     */
    final public function handle(): void
    {
        $now = now();
        $timestamp = $now->getTimestamp();

        $groups = Group::query()
            ->where('autogroup', '=', 1)
            ->orderByDesc('position')
            ->get();

        $userIds = array_map(intval(...), (array) $this->argument('user_ids'));

        $userQuery = User::query()
            ->withSum('seedingTorrents as seedsize', 'size')
            ->withSum(['history as actual_uploaded' => fn ($query) => $query->withTrashed()], 'actual_uploaded')
            ->withAvg(['seedSizeHistory as avg_seed_size' => fn ($query) => $query->where('created_at', '>', now()->subDays(15))], 'seed_size')
            ->withCount([
                'torrents as uploads',
                'warnings' => fn ($query) => $query->where('active', '=', true),
            ])
            ->withAvg(['history as avg_seedtime' => fn ($query) => $query->withTrashed()], 'seedtime');

        if ($userIds !== []) {
            $userQuery->whereIntegerInRaw('id', $userIds);
        } else {
            $userQuery->whereIntegerInRaw('group_id', $groups->pluck('id'));
        }

        $userQuery->eachById(function (User $user) use ($groups, $timestamp): void {
            foreach ($groups as $group) {
                if (
                    ($group->min_uploaded === null || $user->uploaded >= $group->min_uploaded)
                    // @phpstan-ignore property.notFound ($user->actual_uploaded is a custom selector in withSum)
                    && ($group->min_actual_uploaded === null || $user->actual_uploaded >= $group->min_actual_uploaded)
                    && ($group->min_ratio === null || $user->ratio >= $group->min_ratio)
                    && ($group->min_age === null || $timestamp - $user->created_at->getTimestamp() >= $group->min_age)
                    // @phpstan-ignore property.notFound ($user->avg_seedtime is a custom selector in withAvg)
                    && ($group->min_avg_seedtime === null || $user->avg_seedtime >= $group->min_avg_seedtime)
                    // @phpstan-ignore property.notFound ($user->seedsize is a custom selector in withSum)
                    && ($group->min_seedsize === null || $user->seedsize >= $group->min_seedsize)
                    // @phpstan-ignore property.notFound ($user->avg_seed_size is a custom selector in withAvg)
                    && ($group->min_avg_seedsize === null || $user->avg_seed_size >= $group->min_avg_seedsize)
                    // @phpstan-ignore property.notFound ($user->uploads is a custom selector in withCount)
                    && ($group->min_uploads === null || $user->uploads >= $group->min_uploads)
                ) {
                    $user->group_id = $group->id;

                    // Leech ratio dropped below sites minimum
                    if ($user->group_id === UserGroup::LEECH->value) {
                        // Keep these as 0/1 instead of false/true
                        // because it reduces 6% custom casting overhead
                        // @phpstan-ignore assign.propertyType
                        $user->can_download = 0;
                    } elseif ($user->warnings_count < config('hitrun.max_warnings')) {
                        // @phpstan-ignore assign.propertyType
                        $user->can_download = 1;
                    }

                    $user->save();

                    if ($user->wasChanged()) {
                        cache()->forget('user:'.$user->passkey);

                        Unit3dAnnounce::addUser($user);
                    }

                    break;
                }
            }
        }, 100);

        $elapsed = (int) $now->diffInSeconds(now(), true);
        $this->comment('Automated user group command complete ('.$elapsed.' s)');
    }
}
