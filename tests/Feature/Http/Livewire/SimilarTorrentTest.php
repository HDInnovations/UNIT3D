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

use App\Http\Livewire\SimilarTorrent;
use App\Models\Category;
use App\Models\History;
use App\Models\TmdbMovie;
use App\Models\TmdbTv;
use App\Models\Torrent;
use App\Notifications\TorrentsDeleted;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->asStaffUser();

    $this->similarTorrents = function (string $meta): \Livewire\Features\SupportTesting\Testable {
        $work = $meta === 'movie' ? TmdbMovie::factory()->create() : TmdbTv::factory()->create();
        $category = Category::factory()->create([
            'movie_meta' => $meta === 'movie',
            'tv_meta'    => $meta === 'tv',
            'game_meta'  => false,
            'music_meta' => false,
            'no_meta'    => false,
        ]);

        [$this->hidden, $this->shown, $this->unselected] = array_map(
            fn (string $name) => Torrent::factory()->create([
                'name'           => $name,
                'category_id'    => $category->id,
                'tmdb_movie_id'  => $meta === 'movie' ? $work->id : null,
                'tmdb_tv_id'     => $meta === 'tv' ? $work->id : null,
                'igdb'           => null,
                'season_number'  => 1,
                'episode_number' => 0,
            ]),
            ['Hidden 1080p', 'Shown 2160p', 'Unselected 2160p'],
        );

        return Livewire::test(SimilarTorrent::class, [
            'category' => $category,
            'work'     => $work,
            'tmdbId'   => $work->id,
            'igdbId'   => null,
        ]);
    };
});

test('only the selected torrents that are shown are deleted', function (string $meta): void {
    Notification::fake();

    $similarTorrents = ($this->similarTorrents)($meta);
    $history = History::factory()->create(['torrent_id' => $this->shown->id]);

    // The selection and the filter arrive with the deletion
    $similarTorrents
        ->update(
            calls: [['method' => 'deleteRecords', 'params' => ['Trumped'], 'path' => '']],
            updates: ['checked' => [(string) $this->hidden->id, (string) $this->shown->id], 'name' => '2160p'],
        )
        ->assertSet('checked', [])
        ->assertDispatched('swal:modal', message: '1 torrent deleted successfully!');

    $this->assertSoftDeleted($this->shown);
    $this->assertNotSoftDeleted($this->hidden);
    $this->assertNotSoftDeleted($this->unselected);

    Notification::assertSentTo(
        $history->user,
        fn (TorrentsDeleted $notification) => $notification->reason === 'Trumped'
            && $notification->torrents->modelKeys() === [$this->shown->id],
    );
})->with(['movie', 'tv']);

test('nothing is deleted when the filters hide all of the selected torrents', function (): void {
    ($this->similarTorrents)('tv')
        ->set('checked', [$this->hidden->id])
        ->set('name', '2160p')
        ->call('deleteRecords', 'Trumped')
        ->assertDispatched('error')
        ->assertNotDispatched('swal:modal');

    $this->assertNotSoftDeleted($this->hidden);
});

test('only staff can select and delete torrents', function (string $meta): void {
    ($this->similarTorrents)($meta)->assertSeeHtml(['x-bind="selectAll"', 'x-bind="selectItem"']);

    $this->asAuthenticatedUser();

    ($this->similarTorrents)($meta)
        ->assertDontSeeHtml(['x-bind="selectAll"', 'x-bind="selectGroup"', 'x-bind="selectItem"'])
        ->set('checked', [$this->shown->id])
        ->call('deleteRecords', 'Trumped');

    $this->assertNotSoftDeleted($this->shown);
})->with(['movie', 'tv']);

test('torrent rows are keyed so that a filter does not reuse the row of another torrent', function (string $meta): void {
    ($this->similarTorrents)($meta)->assertSeeHtml([
        'wire:key="torrent-'.$this->hidden->id.'"',
        'wire:key="torrent-'.$this->shown->id.'"',
        'wire:key="torrent-'.$this->unselected->id.'"',
    ]);
})->with(['movie', 'tv']);
