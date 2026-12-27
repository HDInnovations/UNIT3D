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

/**
 * @see App\Console\Commands\AutoRefundDownload
 */
it('runs successfully', function (): void {
    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();
});

it('refunds every seeded torrent of a user', function (): void {
    config(['other.refundable' => true]);

    $uploader = User::factory()->create();
    $user = User::factory()->create(['downloaded' => 1000]);

    Torrent::factory()
        ->count(3)
        ->create(['user_id' => $uploader->id, 'size' => 100])
        ->each(fn (Torrent $torrent) => History::factory()->create([
            'user_id'           => $user->id,
            'torrent_id'        => $torrent->id,
            'downloaded'        => 100,
            'refunded_download' => 0,
            'seedtime'          => 12 * 30 * 24 * 60 * 60 + config('hitrun.seedtime'),
            'active'            => true,
            'seeder'            => true,
            'created_at'        => now()->subYears(2),
        ]));

    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();

    expect($user->refresh()->downloaded)->toBe(700)
        ->and(History::query()->where('user_id', '=', $user->id)->pluck('refunded_download')->all())->toBe([100, 100, 100]);
});

it('refunds each user only their own torrents', function (): void {
    config(['other.refundable' => true]);

    $uploader = User::factory()->create();
    $users = User::factory()->count(3)->create(['downloaded' => 1000]);
    $torrents = Torrent::factory()->count(3)->create(['user_id' => $uploader->id, 'size' => 100]);

    $users->each(fn (User $user, int $index) => $torrents->take($index + 1)->each(fn (Torrent $torrent) => History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => $torrent->id,
        'downloaded'        => 100,
        'refunded_download' => 0,
        'seedtime'          => 12 * 30 * 24 * 60 * 60 + config('hitrun.seedtime'),
        'active'            => true,
        'seeder'            => true,
        'created_at'        => now()->subYears(2),
    ])));

    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();

    expect($users->map(fn (User $user) => $user->refresh()->downloaded)->all())->toBe([900, 800, 700]);
});

it('refunds users in a refundable group', function (): void {
    config(['other.refundable' => false]);

    $uploader = User::factory()->create();
    $user = User::factory()->create([
        'group_id'   => Group::factory()->create(['is_refundable' => true])->id,
        'downloaded' => 1000,
    ]);

    History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => Torrent::factory()->create(['user_id' => $uploader->id, 'size' => 100, 'refundable' => false])->id,
        'downloaded'        => 100,
        'refunded_download' => 0,
        'seedtime'          => 12 * 30 * 24 * 60 * 60 + config('hitrun.seedtime'),
        'active'            => true,
        'seeder'            => true,
        'created_at'        => now()->subYears(2),
    ]);

    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();

    expect($user->refresh()->downloaded)->toBe(900);
});

it('refunds refundable torrents', function (): void {
    config(['other.refundable' => false]);

    $uploader = User::factory()->create();
    $user = User::factory()->create([
        'group_id'   => Group::factory()->create(['is_refundable' => false])->id,
        'downloaded' => 1000,
    ]);

    History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => Torrent::factory()->create(['user_id' => $uploader->id, 'size' => 100, 'refundable' => true])->id,
        'downloaded'        => 100,
        'refunded_download' => 0,
        'seedtime'          => 12 * 30 * 24 * 60 * 60 + config('hitrun.seedtime'),
        'active'            => true,
        'seeder'            => true,
        'created_at'        => now()->subYears(2),
    ]);

    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();

    expect($user->refresh()->downloaded)->toBe(900);
});

it('does not refund when neither the group nor the torrent is refundable', function (): void {
    config(['other.refundable' => false]);

    $uploader = User::factory()->create();
    $user = User::factory()->create([
        'group_id'   => Group::factory()->create(['is_refundable' => false])->id,
        'downloaded' => 1000,
    ]);

    History::factory()->create([
        'user_id'           => $user->id,
        'torrent_id'        => Torrent::factory()->create(['user_id' => $uploader->id, 'size' => 100, 'refundable' => false])->id,
        'downloaded'        => 100,
        'refunded_download' => 0,
        'seedtime'          => 12 * 30 * 24 * 60 * 60 + config('hitrun.seedtime'),
        'active'            => true,
        'seeder'            => true,
        'created_at'        => now()->subYears(2),
    ]);

    $this->artisan('auto:refund_download')
        ->assertExitCode(0)
        ->run();

    expect($user->refresh()->downloaded)->toBe(1000)
        ->and(History::query()->where('user_id', '=', $user->id)->value('refunded_download'))->toBe(0);
});
