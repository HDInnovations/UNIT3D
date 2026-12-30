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

use App\Models\DiscogsLabel;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DiscogsLabelSearch extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $firstCharacter = '';

    final public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, DiscogsLabel>
     */
    final protected \Illuminate\Pagination\LengthAwarePaginator $labels {
        get => DiscogsLabel::query()
            ->select(['id', 'name', 'image'])
            ->when($this->search !== '', fn ($query) => $query->where('name', 'LIKE', '%'.$this->search.'%'))
            ->when($this->firstCharacter !== '', fn ($query) => $query->where('name', 'LIKE', $this->firstCharacter.'%'))
            ->oldest('name')
            ->paginate(36);
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, DiscogsLabel>
     */
    final protected \Illuminate\Database\Eloquent\Collection $firstCharacters {
        get => DiscogsLabel::query()
            ->selectRaw('substr(name, 1, 1) as alpha, count(*) as count')
            ->when($this->search !== '', fn ($query) => $query->where('name', 'LIKE', '%'.$this->search.'%'))
            ->groupBy('alpha')
            ->orderBy('alpha')
            ->get();
    }

    final public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Contracts\Foundation\Application
    {
        return view('livewire.discogs-label-search', [
            'labels'          => $this->labels,
            'firstCharacters' => $this->firstCharacters,
        ]);
    }
}
