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

use App\Models\History;
use App\Models\Torrent;
use App\Models\User;

test('index paginates the history and totals all of it', function (): void {
    $torrent = Torrent::factory()->create();
    $user = User::factory()->create();

    History::factory()->times(26)->create([
        'torrent_id'        => $torrent->id,
        'actual_uploaded'   => 100,
        'actual_downloaded' => 50,
    ]);

    $response = $this->actingAs($user)->get(route('history', ['id' => $torrent->id]));

    $response->assertOk();
    $response->assertViewIs('torrent.history');
    $response->assertViewHas('histories', fn ($histories) => $histories->count() === 25 && $histories->total() === 26);
    $response->assertViewHas('totals', fn ($totals) => (int) $totals->uploaded === 2600 && (int) $totals->downloaded === 1300);
});

test('index returns an ok response for a torrent without history', function (): void {
    $torrent = Torrent::factory()->create();
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('history', ['id' => $torrent->id]));

    $response->assertOk();
    $response->assertViewIs('torrent.history');
});
