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

namespace App\Http\Livewire;

use App\Models\DiscogsArtist;
use App\Models\DiscogsRelease;
use Livewire\Component;
use Livewire\WithPagination;

class DiscogsArtistReleases extends Component
{
    use WithPagination;

    public DiscogsArtist $artist;

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, DiscogsRelease>
     */
    final protected \Illuminate\Pagination\LengthAwarePaginator $releases {
        get => DiscogsRelease::query()
            ->whereRelation('artists', 'discogs_artists.id', '=', $this->artist->id)
            ->with(['artists', 'genres'])
            ->latest('year')
            ->paginate(25);
    }

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, DiscogsRelease>
     */
    final protected \Illuminate\Pagination\LengthAwarePaginator $creditedReleases {
        get => DiscogsRelease::query()
            ->whereRelation('extraartists', 'discogs_artists.id', '=', $this->artist->id)
            ->with(['artists', 'genres'])
            ->latest('year')
            ->paginate(25, pageName: 'credits_page');
    }

    final public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Contracts\Foundation\Application
    {
        return view('livewire.discogs-artist-releases', [
            'releases'         => $this->releases,
            'creditedReleases' => $this->creditedReleases,
        ]);
    }
}
