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
use App\Http\Requests\StoreTorrentRequestRequest;
use App\Http\Requests\UpdateTorrentRequestRequest;
use App\Models\Category;
use App\Models\Chatroom;
use App\Models\Resolution;
use App\Models\TorrentRequest;
use App\Models\TorrentRequestBounty;
use App\Models\Type;
use App\Models\User;
use App\Notifications\Chatbox\RequestCreate;
use App\Services\Discogs\DiscogsScraper;
use App\Services\Igdb\IgdbScraper;
use App\Services\Tmdb\TMDBScraper;
use Illuminate\Http\Request;
use Illuminate\Container\Attributes\CurrentUser;
use Exception;

/**
 * @see \Tests\Todo\Feature\Http\Controllers\RequestControllerTest
 */
class RequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('requests.index');
    }

    /**
     * Display The Torrent Request.
     */
    public function show(Request $request, TorrentRequest $torrentRequest): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('requests.show', [
            'torrentRequest' => $torrentRequest->load([
                'bounties.user.group',
                'category',
                'claim.user.group',
                'game' => [
                    'genres',
                    'companies',
                    'platforms',
                ],
                'movie' => [
                    'genres',
                    'credits' => fn ($query) => $query
                        ->where('occupation_id', '!=', Occupation::ACTOR)
                        ->with(['person:id,still,name', 'occupation']),
                    'companies',
                    'collections.movies'
                ],
                'music' => [
                    'artists',
                    'extraartists',
                    'labels',
                    'genres',
                    'styles',
                    'companies',
                    'tracks',
                    'formats',
                    'videos',
                ],
                'resolution',
                'torrent',
                'tv' => [
                    'genres',
                    'credits' => fn ($query) => $query
                        ->where('occupation_id', '!=', Occupation::ACTOR)
                        ->with(['person:id,still,name', 'occupation']),
                    'companies',
                    'networks',
                ],
                'type',
                'user.group',
            ]),
            'user'    => $request->user()->load('group'),
            'canEdit' => $request->user()->group->is_modo || TorrentRequest::query()
                ->whereDoesntHave('bounties', fn ($query) => $query->where('user_id', '!=', $request->user()->id))
                ->whereDoesntHave('claim')
                ->whereNull('filled_by')
                ->whereKey($torrentRequest)
                ->exists(),
        ]);
    }

    /**
     * Torrent Request Add Form.
     */
    public function create(Request $request): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('requests.create', [
            'categories' => Category::query()->orderBy('position')
                ->get()
                ->mapWithKeys(fn ($category) => [$category->id => [
                    'name' => $category->name,
                    'type' => match (true) {
                        $category->movie_meta => 'movie',
                        $category->tv_meta    => 'tv',
                        $category->game_meta  => 'game',
                        $category->music_meta => 'music',
                        $category->no_meta    => 'no',
                        default               => 'no',
                    },
                ]])
                ->toArray(),
            'types'       => Type::query()->orderBy('position')->get(),
            'resolutions' => Resolution::query()->orderBy('position')->get(),
            'user'        => $request->user(),
            'category_id' => $request->integer('category_id') ?: Category::query()->first('id')->id,
            'title'       => urldecode($request->string('title')->toString()),
            'imdb'        => $request->integer('imdb') ?: null,
            'movieId'     => $request->integer('tmdb_movie_id') ?: null,
            'tvId'        => $request->integer('tmdb_tv_id') ?: null,
            'mal'         => $request->integer('mal') ?: null,
            'tvdb'        => $request->integer('tvdb') ?: null,
            'igdb'        => $request->integer('igdb') ?: null,
            'discogs_id'  => $request->integer('discogs_id') ?: null,
        ]);
    }

    /**
     * Store A New Torrent Request.
     */
    public function store(StoreTorrentRequestRequest $request, #[CurrentUser] User $user): \Illuminate\Http\RedirectResponse
    {
        $user->decrement('seedbonus', $request->bounty);

        $torrentRequest = TorrentRequest::query()->create([
            ...$request->toArray(),
            'bumped_at' => now(),
        ]);

        TorrentRequestBounty::query()->create([
            'user_id'    => $user->id,
            'seedbonus'  => $request->bounty,
            'request_id' => $torrentRequest->id,
            'anon'       => $request->anon,
        ]);

        // Auto Shout
        Chatroom::systemChatroom()->notify(new RequestCreate($torrentRequest));

        match (true) {
            $torrentRequest->tmdb_tv_id !== null    => new TMDBScraper()->tv($torrentRequest->tmdb_tv_id),
            $torrentRequest->tmdb_movie_id !== null => new TMDBScraper()->movie($torrentRequest->tmdb_movie_id),
            $torrentRequest->igdb !== null          => new IgdbScraper()->game($torrentRequest->igdb),
            $torrentRequest->discogs_id !== null    => new DiscogsScraper()->album($torrentRequest->discogs_id),
            default                                 => null,
        };

        return to_route('requests.index')
            ->with('success', trans('request.added-request'));
    }

    /**
     * Torrent Request Edit Form.
     */
    public function edit(Request $request, TorrentRequest $torrentRequest): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('requests.edit', [
            'categories' => Category::query()
                ->orderBy('position')
                ->get()
                ->mapWithKeys(fn ($cat) => [
                    $cat['id'] => [
                        'name' => $cat['name'],
                        'type' => match (true) {
                            $cat->movie_meta => 'movie',
                            $cat->tv_meta    => 'tv',
                            $cat->game_meta  => 'game',
                            $cat->music_meta => 'music',
                            $cat->no_meta    => 'no',
                            default          => 'no',
                        },
                    ]
                ]),
            'types'          => Type::query()->orderBy('position')->get(),
            'resolutions'    => Resolution::query()->orderBy('position')->get(),
            'user'           => $request->user(),
            'torrentRequest' => $torrentRequest,
        ]);
    }

    /**
     * Edit A Torrent Request.
     */
    public function update(UpdateTorrentRequestRequest $request, TorrentRequest $torrentRequest, #[CurrentUser] User $currentUser): \Illuminate\Http\RedirectResponse
    {
        abort_unless(
            (
                $currentUser->group->is_modo
                || (
                    $currentUser->id === $torrentRequest->user_id
                    && TorrentRequest::query()
                        ->whereDoesntHave('bounties', fn ($query) => $query->where('user_id', '!=', $currentUser->id))
                        ->whereDoesntHave('claim')
                        ->whereNull('filled_by')
                        ->whereKey($torrentRequest)
                        ->exists()
                )
            ),
            403
        );

        $torrentRequest->update($request->toArray());

        match (true) {
            $torrentRequest->tmdb_tv_id !== null    => new TMDBScraper()->tv($torrentRequest->tmdb_tv_id),
            $torrentRequest->tmdb_movie_id !== null => new TMDBScraper()->movie($torrentRequest->tmdb_movie_id),
            $torrentRequest->igdb !== null          => new IgdbScraper()->game($torrentRequest->igdb),
            $torrentRequest->discogs_id !== null    => new DiscogsScraper()->album($torrentRequest->discogs_id),
            default                                 => null,
        };

        return to_route('requests.show', ['torrentRequest' => $torrentRequest])
            ->with('success', trans('request.edited-request'));
    }

    /**
     * Delete A Torrent Request.
     *
     * @throws Exception
     */
    public function destroy(Request $request, TorrentRequest $torrentRequest): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user->group->is_modo
            || (
                $torrentRequest->user_id === $user->id
                && TorrentRequest::query()
                    ->whereDoesntHave('bounties', fn ($query) => $query->where('user_id', '!=', $request->user()->id))
                    ->whereDoesntHave('claim')
                    ->whereNull('filled_by')
                    ->whereKey($torrentRequest)
                    ->exists()
            ),
            403
        );

        $torrentRequest->bounties()->delete();
        $torrentRequest->delete();

        return to_route('requests.index')
            ->with('success', \sprintf(trans('request.deleted'), $torrentRequest->name));
    }
}
