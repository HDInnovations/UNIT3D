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

use App\Models\Peer;
use App\Models\Torrent;
use App\Models\User;

test('index paginates the peers', function (): void {
    $torrent = Torrent::factory()->create();
    $users = User::factory()->times(26)->create();

    Peer::query()->insert($users->map(fn (User $user) => [
        'peer_id'    => str_pad((string) $user->id, 20, '0'),
        'ip'         => inet_pton('127.0.0.1'),
        'port'       => 6881,
        'agent'      => 'qBittorrent/5.1.0',
        'uploaded'   => 0,
        'downloaded' => 0,
        'left'       => 0,
        'seeder'     => true,
        'active'     => true,
        'visible'    => true,
        'torrent_id' => $torrent->id,
        'user_id'    => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ])->all());

    $response = $this->actingAs($users->first())->get(route('peers', ['id' => $torrent->id]));

    $response->assertOk();
    $response->assertViewIs('torrent.peers');
    $response->assertViewHas('peers', fn ($peers) => $peers->count() === 25 && $peers->total() === 26);
});
