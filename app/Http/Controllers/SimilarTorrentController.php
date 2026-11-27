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

namespace App\Http\Controllers;

use App\Enums\Occupation;
use App\Models\Category;
use App\Models\DiscogsRelease;
use App\Models\IgdbGame;
use App\Models\PersonalFreeleech;
use App\Models\TmdbMovie;
use App\Models\Torrent;
use App\Models\TorrentRequest;
use App\Models\TmdbTv;
use App\Services\Discogs\DiscogsScraper;
use App\Services\Igdb\IgdbScraper;
use App\Services\Tmdb\TMDBScraper;

class SimilarTorrentController extends Controller
{
    /**
     * Display the specified resource.
     */
    public function show(int $categoryId, int $tmdbId): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Contracts\Foundation\Application
    {
        $category = Category::query()->findOrFail($categoryId);

        switch (true) {
            case $category->movie_meta:
                $hasTorrents = Torrent::query()->where('category_id', '=', $categoryId)->where('tmdb_movie_id', '=', $tmdbId)->exists();

                abort_unless($hasTorrents, 404, 'No Similar Torrents Found');

                $meta = TmdbMovie::query()
                    ->with([
                        'genres',
                        'credits' => fn ($query) => $query
                            ->where('occupation_id', '!=', Occupation::ACTOR)
                            ->with(['person:id,still,name', 'occupation']),
                        'companies',
                        'collections.movies',
                    ])
                    ->findOrFail($tmdbId);
                $tmdb = $tmdbId;

                break;
            case $category->tv_meta:
                $hasTorrents = Torrent::query()->where('category_id', '=', $categoryId)->where('tmdb_tv_id', '=', $tmdbId)->exists();

                abort_unless($hasTorrents, 404, 'No Similar Torrents Found');

                $meta = TmdbTv::query()
                    ->with([
                        'genres',
                        'credits' => fn ($query) => $query
                            ->where('occupation_id', '!=', Occupation::ACTOR)
                            ->with(['person:id,still,name', 'occupation']),
                        'companies',
                        'networks'
                    ])
                    ->findOrFail($tmdbId);
                $tmdb = $tmdbId;

                break;
            case $category->game_meta:
                $hasTorrents = Torrent::query()->where('category_id', '=', $categoryId)->where('igdb', '=', $tmdbId)->exists();

                abort_unless($hasTorrents, 404, 'No Similar Torrents Found');

                $meta = IgdbGame::query()
                    ->with([
                        'genres',
                        'companies',
                        'platforms',
                    ])
                    ->findOrFail($tmdbId);

                $igdb = $tmdbId;

                break;
            case $category->music_meta:
                $hasTorrents = Torrent::query()->where('category_id', '=', $categoryId)->where('discogs_id', '=', $tmdbId)->exists();

                abort_unless($hasTorrents, 404, 'No Similar Torrents Found');

                $meta = DiscogsRelease::query()
                    ->with([
                        'artists',
                        'extraartists',
                        'labels',
                        'genres',
                        'styles',
                        'companies',
                        'tracks',
                        'formats',
                        'videos',
                    ])
                    ->findOrFail($tmdbId);

                $discogs = $tmdbId;

                break;
            default:
                abort(404, 'No Similar Torrents Found');
        }

        $personalFreeleech = PersonalFreeleech::query()->where('user_id', '=', auth()->id())->exists();

        return view('torrent.similar', [
            'meta'               => $meta,
            'personal_freeleech' => $personalFreeleech,
            'category'           => $category,
            'tmdb'               => $tmdb ?? null,
            'igdb'               => $igdb ?? null,
            'discogs_id'         => $discogs ?? null,
        ]);
    }

    public function update(Category $category, int $metaId): \Illuminate\Http\RedirectResponse
    {
        if (!($category->movie_meta || $category->tv_meta || $category->game_meta || $category->music_meta)) {
            return to_route('torrents.similar', ['category_id' => $category->id, 'tmdb' => $metaId])
                ->withErrors('This meta type can not be updated.');
        }

        if (
            $metaId === 0
            || (
                $category->movie_meta
                && Torrent::query()->where('category_id', '=', $category->id)->where('tmdb_movie_id', '=', $metaId)->doesntExist()
                && TorrentRequest::query()->where('category_id', '=', $category->id)->where('tmdb_movie_id', '=', $metaId)->doesntExist()
            )
            || (
                $category->tv_meta
                && Torrent::query()->where('category_id', '=', $category->id)->where('tmdb_tv_id', '=', $metaId)->doesntExist()
                && TorrentRequest::query()->where('category_id', '=', $category->id)->where('tmdb_tv_id', '=', $metaId)->doesntExist()
            )
            || (
                $category->game_meta
                && Torrent::query()->where('category_id', '=', $category->id)->where('igdb', '=', $metaId)->doesntExist()
                && TorrentRequest::query()->where('category_id', '=', $category->id)->where('igdb', '=', $metaId)->doesntExist()
            )
            || (
                $category->music_meta
                && Torrent::query()->where('category_id', '=', $category->id)->where('discogs_id', '=', $metaId)->doesntExist()
                && TorrentRequest::query()->where('category_id', '=', $category->id)->where('discogs_id', '=', $metaId)->doesntExist()
            )
        ) {
            return to_route('torrents.similar', ['category_id' => $category->id, 'tmdb' => $metaId])
                ->withErrors('There exists no torrent with this tmdb.');
        }

        /** @phpstan-ignore match.unhandled (The first line of this method ensures that at least one of these are true) */
        match (true) {
            $category->movie_meta => new TMDBScraper()->movie($metaId),
            $category->tv_meta    => new TMDBScraper()->tv($metaId),
            $category->game_meta  => new IgdbScraper()->game($metaId),
            $category->music_meta => new DiscogsScraper()->album($metaId),
        };

        return back()->with('success', 'Metadata update queued successfully.');
    }
}
