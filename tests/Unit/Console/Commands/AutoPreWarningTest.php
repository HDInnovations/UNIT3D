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

use App\Models\Group;
use App\Models\History;
use App\Models\Torrent;
use App\Models\User;
use App\Notifications\UserPreWarning;
use Illuminate\Support\Facades\Notification;

/**
 * @see App\Console\Commands\AutoPreWarning
 */
it('runs successfully', function (): void {
    $this->artisan('auto:prewarning')
        ->assertExitCode(0)
        ->run();
});

it('prewarns every hit and run of a user and notifies them once', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'group_id' => Group::factory()->create(['is_immune' => false])->id,
    ]);

    Torrent::factory()
        ->count(2)
        ->create(['size' => 100])
        ->each(fn (Torrent $torrent) => History::factory()->create([
            'user_id'           => $user->id,
            'torrent_id'        => $torrent->id,
            'prewarned_at'      => null,
            'hitrun'            => false,
            'immune'            => false,
            'actual_downloaded' => 100,
            'active'            => false,
            'seedtime'          => 0,
            'updated_at'        => now()->subDays(2),
        ]));

    $this->artisan('auto:prewarning')
        ->assertExitCode(0)
        ->run();

    expect(History::query()->where('user_id', '=', $user->id)->whereNull('prewarned_at')->count())->toBe(0);

    Notification::assertSentToTimes($user, UserPreWarning::class, 1);
});

it('prewarns banned users without notifying them', function (): void {
    Notification::fake();

    $banned = Group::query()->where('slug', '=', 'banned')->sole();
    $banned->update(['is_immune' => false]);

    $user = User::factory()->create([
        'group_id' => $banned->id,
    ]);

    History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => Torrent::factory()->create(['size' => 100])->id,
        'prewarned_at'      => null,
        'hitrun'            => false,
        'immune'            => false,
        'actual_downloaded' => 100,
        'active'            => false,
        'seedtime'          => 0,
        'updated_at'        => now()->subDays(2),
    ]);

    $this->artisan('auto:prewarning')
        ->assertExitCode(0)
        ->run();

    expect(History::query()->where('user_id', '=', $user->id)->whereNull('prewarned_at')->count())->toBe(0);

    Notification::assertNotSentTo($user, UserPreWarning::class);
});

it('does not prewarn a torrent seeded long enough', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'group_id' => Group::factory()->create(['is_immune' => false])->id,
    ]);

    History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => Torrent::factory()->create(['size' => 100])->id,
        'prewarned_at'      => null,
        'hitrun'            => false,
        'immune'            => false,
        'actual_downloaded' => 100,
        'active'            => false,
        'seedtime'          => config('hitrun.seedtime') + 1,
        'updated_at'        => now()->subDays(2),
    ]);

    $this->artisan('auto:prewarning')
        ->assertExitCode(0)
        ->run();

    expect(History::query()->where('user_id', '=', $user->id)->whereNull('prewarned_at')->count())->toBe(1);

    Notification::assertNotSentTo($user, UserPreWarning::class);
});
