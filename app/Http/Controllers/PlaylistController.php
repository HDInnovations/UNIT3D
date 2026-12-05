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

use App\Http\Requests\StorePlaylistRequest;
use App\Http\Requests\UpdatePlaylistRequest;
use App\Models\TmdbMovie;
use App\Models\Playlist;
use App\Models\PlaylistCategory;
use App\Models\TmdbTv;
use App\Models\User;
use App\Repositories\ChatRepository;
use App\Traits\TorrentMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Image;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * @see \Tests\Todo\Feature\Http\Controllers\PlaylistControllerTest
 */
class PlaylistController extends Controller
{
    use TorrentMeta;

    /**
     * PlaylistController Constructor.
     */
    public function __construct(private readonly ChatRepository $chatRepository)
    {
    }

    /**
     * Display All Playlists.
     */
    public function index(): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('playlist.index');
    }

    /**
     * Show Playlist Create Form.
     */
    public function create(): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('playlist.create', [
            'playlistCategories' => PlaylistCategory::query()->orderBy('position')->get(),
        ]);
    }

    /**
     * Store A New Playlist.
     */
    public function store(StorePlaylistRequest $request, #[CurrentUser] User $currentUser): \Illuminate\Http\RedirectResponse
    {
        if ($request->coverImage !== null) {
            $filename = 'playlist-cover_'.uniqid('', true).'.'.$request->coverImage->getClientOriginalExtension();
            $path = Storage::disk('playlist-images')->path($filename);
            $image = Image::fromPath($request->coverImage->getRealPath())
                ->cover(400, 225)
                ->toPng()
                ->quality(100);

            file_put_contents($path, $image->toBytes());
        }

        $playlist = Playlist::query()->create([
            ...$request->toArray(),
            'cover_image' => $filename ?? null
        ]);

        // Announce To Shoutbox
        if (!$playlist->is_private) {
            $this->chatRepository->systemMessage(
                'User [url='.href_profile($currentUser).']'.$currentUser->username.'[/url] has created a new playlist [url='.href_playlist($playlist).']'.$playlist->name.'[/url] check it out now!'
            );
        }

        return to_route('playlists.show', ['playlist' => $playlist])
            ->with('success', trans('playlist.published-success'));
    }

    /**
     * Show A Playlist.
     */
    public function show(Request $request, Playlist $playlist): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        abort_if($playlist->is_private && $playlist->user_id !== $request->user()->id && !$request->user()->group->is_modo, 403, trans('playlist.private-error'));

        $randomTorrent = $playlist->torrents()->inRandomOrder()->with('category')->first();

        $torrents = $playlist->torrents()
            ->select('*')
            ->selectRaw(self::META_TYPE_CASE.' as meta')
            ->when($request->has('search'), fn ($query) => $query->where('name', 'LIKE', '%'.str_replace(' ', '%', $request->string('search')->toString()).'%'))
            ->with(['category', 'resolution', 'type', 'user.group'])
            ->orderBy('name')
            ->paginate(26);

        // See app/Traits/TorrentMeta.php
        $this->scopeMeta($torrents);

        return view('playlist.show', [
            'playlist' => $playlist->load(['user.group', 'suggestions' => ['user.group', 'torrent']]),
            'meta'     => match (true) {
                $randomTorrent?->category?->tv_meta    => TmdbTv::query()->find($randomTorrent->tmdb_tv_id),
                $randomTorrent?->category?->movie_meta => TmdbMovie::query()->find($randomTorrent->tmdb_movie_id),
                default                                => null,
            },
            'latestPlaylistTorrent' => $playlist->torrents()->orderByPivot('created_at', 'desc')->first(),
            'torrents'              => $torrents,
            'search'                => $request->string('search')->toString(),
        ]);
    }

    /**
     * Show Playlist Update Form.
     */
    public function edit(Request $request, Playlist $playlist): \Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        abort_unless($request->user()->id === $playlist->user_id || $request->user()->group->is_modo, 403);

        return view('playlist.edit', [
            'playlist'           => $playlist,
            'playlistCategories' => PlaylistCategory::query()->orderBy('position')->get(),
        ]);
    }

    /**
     * Update A Playlist.
     */
    public function update(UpdatePlaylistRequest $request, Playlist $playlist, #[CurrentUser] User $currentUser): \Illuminate\Http\RedirectResponse
    {
        abort_unless($currentUser->id == $playlist->user_id || $currentUser->group->is_modo, 403);

        if ($request->coverImage) {
            $filename = 'playlist-cover_'.uniqid('', true).'.'.$request->coverImage->getClientOriginalExtension();
            $path = Storage::disk('playlist-images')->path($filename);

            $image = Image::fromPath($request->coverImage->getRealPath())
                ->cover(400, 225)
                ->toPng()
                ->quality(100);

            file_put_contents($path, $image->toBytes());

            if ($playlist->cover_image !== null) {
                Storage::disk('playlist-images')->delete($playlist->cover_image);
            }

            $playlist->update([...$request->toArray(), 'cover_image' => $filename]);
        } else {
            $playlist->update($request->toArray());
        }

        return to_route('playlists.show', ['playlist' => $playlist])
            ->with('success', trans('playlist.update-success'));
    }

    /**
     * Delete A Playlist.
     *
     * @throws Exception
     */
    public function destroy(Request $request, Playlist $playlist): \Illuminate\Http\RedirectResponse
    {
        abort_unless($request->user()->id == $playlist->user_id || $request->user()->group->is_modo, 403);

        $playlist->torrents()->detach();
        $playlist->comments()->delete();
        $playlist->delete();

        return to_route('playlists.index')
            ->with('success', trans('playlist.deleted'));
    }
}
