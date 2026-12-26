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

use App\Enums\ModerationStatus;
use App\Models\Scopes\ApprovedScope;
use App\Models\Torrent;

/**
 * @see App\Console\Commands\AutoRemoveTimedTorrentBuffs
 */
it('runs successfully', function (): void {
    $this->artisan('auto:remove_torrent_buffs')
        ->assertExitCode(0)
        ->run();
});

it('resets bumps older than a week', function (): void {
    $createdAt = now()->subMonth()->startOfSecond();

    $expired = Torrent::factory()->create([
        'created_at' => $createdAt,
        'bumped_at'  => now()->subWeek()->subDay(),
    ]);

    $recent = Torrent::factory()->create([
        'created_at' => $createdAt,
        'bumped_at'  => now()->subDay()->startOfSecond(),
    ]);

    $this->artisan('auto:remove_torrent_buffs')
        ->assertExitCode(0)
        ->run();

    expect($expired->refresh()->bumped_at->equalTo($createdAt))->toBeTrue()
        ->and($recent->refresh()->bumped_at->equalTo($createdAt))->toBeFalse();
});

it('does not reset bumps of unapproved torrents', function (): void {
    $bumpedAt = now()->subWeek()->subDay()->startOfSecond();

    $pending = Torrent::factory()->create([
        'status'     => ModerationStatus::PENDING,
        'created_at' => now()->subMonth(),
        'bumped_at'  => $bumpedAt,
    ]);

    $this->artisan('auto:remove_torrent_buffs')
        ->assertExitCode(0)
        ->run();

    expect(Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($pending->id)->bumped_at->equalTo($bumpedAt))->toBeTrue();
});
