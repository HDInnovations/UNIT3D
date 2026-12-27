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

use App\Models\Torrent;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

/**
 * @see App\Console\Commands\AutoSyncTorrentsToMeilisearch
 */
it('syncs every torrent when no sync has finished yet', function (): void {
    $torrents = Torrent::factory()->times(2)->create(['updated_at' => now()->subDay()]);

    $engine = Mockery::spy(NullEngine::class);
    resolve(EngineManager::class)->forgetDrivers()->extend('null', fn () => $engine);

    $this->artisan('auto:sync_torrents_to_meilisearch')
        ->assertExitCode(0)
        ->run();

    $engine->shouldHaveReceived('update')->withArgs(fn ($models) => $models->pluck('id')->sort()->values()->all() === $torrents->pluck('id')->sort()->values()->all())->once();

    expect(cache()->get('meilisearch:torrents:last-synced-at'))->not->toBeNull();
});

it('syncs the torrents updated since the last sync started', function (): void {
    Torrent::factory()->create(['updated_at' => now()->subHours(2)]);
    $updated = Torrent::factory()->create(['updated_at' => now()->subMinutes(30)]);

    cache()->forever('meilisearch:torrents:last-synced-at', now()->subHour());

    $engine = Mockery::spy(NullEngine::class);
    resolve(EngineManager::class)->forgetDrivers()->extend('null', fn () => $engine);

    $this->artisan('auto:sync_torrents_to_meilisearch')
        ->assertExitCode(0)
        ->run();

    $engine->shouldHaveReceived('update')->withArgs(fn ($models) => $models->pluck('id')->all() === [$updated->id])->once();
});
