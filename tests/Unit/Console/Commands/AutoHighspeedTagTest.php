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
use App\Models\Seedbox;
use App\Models\Torrent;

/**
 * @see App\Console\Commands\AutoHighspeedTag
 */
it('runs successfully', function (): void {
    $this->artisan('auto:highspeed_tag')
        ->assertExitCode(0)
        ->run();
});

it('tags torrents seeded from a seedbox', function (): void {
    $seedbox = Seedbox::factory()->create(['ip' => '10.0.0.1']);

    $seedboxSeeded = Torrent::factory()->create(['highspeed' => false]);
    $seeded = Torrent::factory()->create(['highspeed' => false]);

    Peer::factory()->create([
        'torrent_id' => $seedboxSeeded->id,
        'ip'         => inet_pton($seedbox->ip),
        'seeder'     => true,
        'active'     => true,
    ]);

    Peer::factory()->create([
        'torrent_id' => $seeded->id,
        'ip'         => inet_pton('10.0.0.2'),
        'seeder'     => true,
        'active'     => true,
    ]);

    $this->artisan('auto:highspeed_tag')
        ->assertExitCode(0)
        ->run();

    expect($seedboxSeeded->refresh()->highspeed)->toBe(1)
        ->and($seeded->refresh()->highspeed)->toBe(0);
});

it('untags torrents no longer seeded from a seedbox', function (): void {
    $seedbox = Seedbox::factory()->create(['ip' => '10.0.0.1']);

    $inactive = Torrent::factory()->create(['highspeed' => true]);
    $leeched = Torrent::factory()->create(['highspeed' => true]);

    Peer::factory()->create([
        'torrent_id' => $inactive->id,
        'ip'         => inet_pton($seedbox->ip),
        'seeder'     => true,
        'active'     => false,
    ]);

    Peer::factory()->create([
        'torrent_id' => $leeched->id,
        'ip'         => inet_pton($seedbox->ip),
        'seeder'     => false,
        'active'     => true,
    ]);

    $this->artisan('auto:highspeed_tag')
        ->assertExitCode(0)
        ->run();

    expect($inactive->refresh()->highspeed)->toBe(0)
        ->and($leeched->refresh()->highspeed)->toBe(0);
});
