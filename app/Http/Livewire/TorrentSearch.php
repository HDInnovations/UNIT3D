<?php

declare(strict_types=1);

/**
 * NOTICE OF LICENSE.
 *
 * UNIT3D Community Edition is open-sourced software licensed under the GNU Affero General Public License v3.0
 * The details is bundled with this project in the file LICENSE.tx
 *
 * @project    UNIT3D Community Edition
 *
 * @author     HDVinnie <hdinnovations@protonmail.com>
 * @license    https://www.gnu.org/licenses/agpl-3.0.en.html/ GNU Affero General Public License v3.0
 */

namespace App\Http\Livewire;

use App\DTO\TorrentSearchFiltersDTO;
use App\Models\Category;
use App\Models\DiscogsRelease;
use App\Models\Distributor;
use App\Models\IgdbGame;
use App\Models\PersonalFreeleech;
use App\Models\TmdbGenre;
use App\Models\TmdbMovie;
use App\Models\Region;
use App\Models\Resolution;
use App\Models\Scopes\ApprovedScope;
use App\Models\Torrent;
use App\Models\TmdbTv;
use App\Models\Type;
use App\Traits\CastLivewireProperties;
use App\Traits\LivewireSort;
use App\Traits\TorrentMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Meilisearch\Client;

class TorrentSearch extends Component
{
    use CastLivewireProperties;
    use LivewireSort;
    use TorrentMeta;
    use WithPagination;

    #TODO: Update URL attributes once Livewire 3 fixes upstream bug. See: https://github.com/livewire/livewire/discussions/7746

    #[Url(history: true)]
    public string $name = '';

    #[Url(history: true)]
    public string $description = '';

    #[Url(history: true)]
    public string $mediainfo = '';

    #[Url(history: true)]
    public string $uploader = '';

    #[Url(history: true)]
    public string $keywords = '';

    #[Url(history: true)]
    public ?int $startYear = null;

    #[Url(history: true)]
    public ?int $endYear = null;

    #[Url(history: true)]
    public ?int $minSize = null;

    #[Url(history: true)]
    public int $minSizeMultiplier = 1;

    #[Url(history: true)]
    public ?int $maxSize = null;

    #[Url(history: true)]
    public int $maxSizeMultiplier = 1;

    #[Url(history: true)]
    public ?int $episodeNumber = null;

    #[Url(history: true)]
    public ?int $seasonNumber = null;

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $categoryIds = [];

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $typeIds = [];

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $resolutionIds = [];

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $genreIds = [];

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $regionIds = [];

    /**
     * @var array<int>
     */
    #[Url(history: true)]
    public array $distributorIds = [];

    #[Url(history: true)]
    public string $adult = 'any';

    #[Url(history: true)]
    public ?int $tmdbId = null;

    #[Url(history: true)]
    public string $imdbId = '';

    #[Url(history: true)]
    public ?int $tvdbId = null;

    #[Url(history: true)]
    public ?int $malId = null;

    #[Url(history: true)]
    public ?int $playlistId = null;

    #[Url(history: true)]
    public ?int $collectionId = null;

    #[Url(history: true)]
    public ?int $networkId = null;

    #[Url(history: true)]
    public ?int $companyId = null;

    /**
     * @var string[]
     */
    #[Url(history: true)]
    public array $primaryLanguageNames = [];

    /**
     * @var string[]
     */
    #[Url(history: true)]
    public array $free = [];

    #[Url(history: true)]
    public bool $doubleup = false;

    #[Url(history: true)]
    public bool $featured = false;

    #[Url(history: true)]
    public bool $refundable = false;

    #[Url(history: true)]
    public bool $highspeed = false;

    #[Url(history: true)]
    public bool $bookmarked = false;

    #[Url(history: true)]
    public bool $wished = false;

    #[Url(history: true)]
    public bool $internal = false;

    #[Url(history: true)]
    public bool $personalRelease = false;

    #[Url(history: true)]
    public bool $trumpable = false;

    #[Url(history: true)]
    public bool $alive = false;

    #[Url(history: true)]
    public bool $dying = false;

    #[Url(history: true)]
    public bool $dead = false;

    #[Url(history: true)]
    public bool $graveyard = false;

    #[Url(history: true)]
    public bool $notDownloaded = false;

    #[Url(history: true)]
    public bool $downloaded = false;

    #[Url(history: true)]
    public bool $seeding = false;

    #[Url(history: true)]
    public bool $leeching = false;

    #[Url(history: true)]
    public bool $incomplete = false;

    #[Url(history: true, except: 'meilisearch')]
    public ?string $driver = 'meilisearch';

    #[Url(history: true)]
    public int $perPage = 25;

    #[Url(except: 'bumped_at')]
    public string $sortField = 'bumped_at';

    #[Url(history: true)]
    public string $sortDirection = 'desc';

    #[Url(except: 'list')]
    public string $view = 'list';

    /**
     * Get torrent health statistics.
     */
    final protected object $torrentHealth {
        get => cache()->flexible(
            'torrent-search:health',
            [3600, 3600 * 2],
            fn () => Torrent::query()
                ->withoutGlobalScope(ApprovedScope::class)
                ->selectRaw('COUNT(*) AS total')
                ->selectRaw('SUM(seeders > 0) AS alive')
                ->selectRaw('SUM(seeders = 0) AS dead')
                ->first(),
        );
    }

    final public function mount(Request $request): void
    {
        if ($request->missing('sortField')) {
            $this->sortField = auth()->user()->settings->torrent_sort_field;
        }

        if ($request->missing('view')) {
            $this->view = match (auth()->user()->settings->torrent_layout) {
                1       => 'card',
                2       => 'group',
                3       => 'poster',
                default => 'list',
            };
        }
    }

    final public function updating(string $field, mixed &$value): void
    {
        $this->castLivewireProperties($field, $value);

        $this->resetPage();
    }

    final public function updatedView(): void
    {
        $this->perPage = \in_array($this->view, ['card', 'poster']) ? 24 : 25;
    }

    final protected bool $personalFreeleech {
        get => PersonalFreeleech::query()->where('user_id', '=', auth()->id())->exists();
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    final protected \Illuminate\Database\Eloquent\Collection $categories {
        get => cache()->flexible(
            'categories',
            [3600, 3600 * 2],
            fn () => Category::query()->orderBy('position')->get(),
        );
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Type>
     */
    final protected \Illuminate\Database\Eloquent\Collection $types {
        get => cache()->flexible(
            'types',
            [3600, 3600 * 2],
            fn () => Type::query()->orderBy('position')->get(),
        );
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Resolution>
     */
    final protected \Illuminate\Database\Eloquent\Collection $resolutions {
        get => cache()->flexible(
            'resolutions',
            [3600, 3600 * 2],
            fn () => Resolution::query()->orderBy('position')->get(),
        );
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, TmdbGenre>
     */
    final protected \Illuminate\Database\Eloquent\Collection $genres {
        get => cache()->flexible(
            'genres',
            [3600, 3600 * 2],
            fn () => TmdbGenre::query()->orderBy('name')->get(),
        );
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Region>
     */
    final protected \Illuminate\Database\Eloquent\Collection $regions {
        get => cache()->flexible(
            'regions',
            [3600, 3600 * 2],
            fn () => Region::query()->orderBy('position')->get(),
        );
    }

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Distributor>
     */
    final protected \Illuminate\Database\Eloquent\Collection $distributors {
        get => cache()->flexible(
            'distributors',
            [3600, 3600 * 2],
            fn () => Distributor::query()->orderBy('name')->get(),
        );
    }

    /**
     * @var \Illuminate\Support\Collection<int, string|null>
     */
    final protected \Illuminate\Support\Collection $primaryLanguages {
        get => cache()->flexible(
            'original-languages',
            [3600, 3600 * 2],
            fn () => TmdbMovie::query()
                ->select('original_language')
                ->distinct()
                ->orderBy('original_language')
                ->pluck('original_language'),
        );
    }

    final public function filters(): TorrentSearchFiltersDTO
    {
        return (new TorrentSearchFiltersDTO(
            name: $this->name,
            description: $this->description,
            mediainfo: $this->mediainfo,
            uploader: $this->uploader,
            keywords: $this->keywords ? array_map(trim(...), explode(',', $this->keywords)) : [],
            startYear: $this->startYear,
            endYear: $this->endYear,
            minSize: $this->minSize === null ? null : $this->minSize * $this->minSizeMultiplier,
            maxSize: $this->maxSize === null ? null : $this->maxSize * $this->maxSizeMultiplier,
            episodeNumber: $this->episodeNumber,
            seasonNumber: $this->seasonNumber,
            categoryIds: $this->categoryIds,
            typeIds: $this->typeIds,
            resolutionIds: $this->resolutionIds,
            genreIds: $this->genreIds,
            regionIds: $this->regionIds,
            distributorIds: $this->distributorIds,
            adult: match (true) {
                $this->adult === 'include'                                                       => true,
                $this->adult === 'exclude'                                                       => false,
                $this->adult === 'any' && auth()->user()->settings->show_adult_content === false => false,
                default                                                                          => null,
            },
            tmdbId: $this->tmdbId,
            imdbId: $this->imdbId === '' ? null : ((int) (preg_match('/tt0*(\d{7,})/', $this->imdbId, $matches) ? $matches[1] : $this->imdbId)),
            tvdbId: $this->tvdbId,
            malId: $this->malId,
            playlistId: $this->playlistId,
            collectionId: $this->collectionId,
            networkId: $this->networkId,
            companyId: $this->companyId,
            primaryLanguageNames: $this->primaryLanguageNames,
            free: $this->free,
            doubleup: $this->doubleup,
            featured: $this->featured,
            refundable: $this->refundable,
            highspeed: $this->highspeed,
            internal: $this->internal,
            trumpable: $this->trumpable,
            personalRelease: $this->personalRelease,
            alive: $this->alive,
            dying: $this->dying,
            dead: $this->dead,
            graveyard: $this->graveyard,
            userBookmarked: $this->bookmarked,
            userWished: $this->wished,
            userDownloaded: match (true) {
                $this->downloaded    => true,
                $this->notDownloaded => false,
                default              => null,
            },
            userSeeder: match (true) {
                $this->seeding                     => true,
                $this->leeching, $this->incomplete => false,
                default                            => null,
            },
            userActive: match (true) {
                $this->seeding    => true,
                $this->leeching   => true,
                $this->incomplete => false,
                default           => null,
            },
        ));
    }

    /**
     * @var \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Torrent>
     */
    final protected \Illuminate\Contracts\Pagination\LengthAwarePaginator $torrents {
        get {
            $user = auth()->user()->load('group');

            // Whitelist which columns are allowed to be ordered by
            if (!\in_array($this->sortField, [
                'name',
                'rating',
                'size',
                'seeders',
                'leechers',
                'times_completed',
                'created_at',
                'bumped_at'
            ])) {
                $this->reset('sortField');
            }

            $isSqlAllowed = ($user->group->is_modo || $user->group->is_torrent_modo || $user->group->is_editor) && $this->driver === 'sql';

            $eagerLoads = fn (Builder $query) => $query
                ->with(['user:id,username,group_id', 'user.group', 'category', 'type', 'resolution'])
                ->withCount([
                    'comments',
                ])
                ->when(
                    !config('announce.external_tracker.is_enabled'),
                    fn ($query) => $query->withCount([
                        'seeds'   => fn ($query) => $query->where('active', '=', true)->where('visible', '=', true),
                        'leeches' => fn ($query) => $query->where('active', '=', true)->where('visible', '=', true),
                    ]),
                )
                ->withExists([
                    'featured as featured',
                    'bookmarks'          => fn ($query) => $query->where('user_id', '=', $user->id),
                    'freeleechTokens'    => fn ($query) => $query->where('user_id', '=', $user->id),
                    'history as seeding' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 1)
                        ->where('seeder', '=', 1),
                    'history as leeching' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 1)
                        ->where('seeder', '=', 0),
                    'history as completed' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 0)
                        ->where('seeder', '=', 1),
                    'trump',
                ])
                ->selectRaw(self::META_TYPE_CASE.' AS meta');

            if ($isSqlAllowed) {
                $torrents = Torrent::query()
                    ->where($this->filters()->toSqlQueryBuilder())
                    ->latest('sticky')
                    ->orderBy($this->sortField, $this->sortDirection);

                $eagerLoads($torrents);
                $torrents = $torrents->paginate(min($this->perPage, 100));
            } else {
                $client = new Client(config('scout.meilisearch.host'), config('scout.meilisearch.key'));
                $index = $client->getIndex(config('scout.prefix').'torrents');

                $results = $index->search($this->name, [
                    'sort' => [
                        'sticky:desc',
                        $this->sortField.':'.$this->sortDirection,
                    ],
                    'filter'               => $this->filters()->toMeilisearchFilter(),
                    'matchingStrategy'     => 'all',
                    'page'                 => (int) $this->getPage(),
                    'hitsPerPage'          => min($this->perPage, 100),
                    'attributesToRetrieve' => ['id'],
                ]);

                $ids = array_column($results->getHits(), 'id');

                $torrents = Torrent::query()->whereIntegerInRaw('id', $ids);

                $eagerLoads($torrents);

                $torrents = $torrents->get()->sortBy(fn ($torrent) => array_search($torrent->id, $ids));

                $torrents = new LengthAwarePaginator($torrents, min(1000, $results->getTotalHits()), $this->perPage, $this->getPage());
            }

            // See app/Traits/TorrentMeta.php
            $this->scopeMeta($torrents, withCredits: true);

            return $torrents;
        }
    }

    /**
     * @var LengthAwarePaginator<int, TmdbMovie|TmdbTv|IgdbGame|DiscogsRelease|null>
     */
    final protected $groupedTorrents {
        get {
            $user = auth()->user();

            // Whitelist which columns are allowed to be ordered by
            if (!\in_array($this->sortField, [
                'bumped_at',
                'created_at',
                'times_completed',
            ])) {
                $this->reset('sortField');
            }

            $isSqlAllowed = ($user->group->is_modo || $user->group->is_torrent_modo || $user->group->is_editor) && $this->driver === 'sql';

            $groupQuery = Torrent::query()
                ->select('tmdb_movie_id', 'tmdb_tv_id', 'igdb')
                // Albums are grouped by their Discogs master, and releases without one by themselves
                ->selectRaw('MIN(discogs_id) AS discogs_id')
                ->selectRaw('(SELECT master_id FROM discogs_releases WHERE discogs_releases.id = torrents.discogs_id) AS discogs_master_id')
                ->selectRaw('MAX(sticky) as sticky')
                ->selectRaw('MAX(bumped_at) as bumped_at')
                ->selectRaw('MAX(created_at) as created_at')
                ->selectRaw('SUM(times_completed) as times_completed')
                ->selectRaw('MIN('.self::META_TYPE_CASE_GROUPABLE.') AS meta')
                ->havingNotNull('meta')
                ->where(fn ($query) => $query->whereNotNull('tmdb_movie_id')->orWhereNotNull('tmdb_tv_id')->orWhereNotNull('igdb')->orWhereNotNull('discogs_id'))
                ->groupBy('tmdb_movie_id', 'tmdb_tv_id', 'igdb', 'discogs_master_id')
                ->groupByRaw('IF(discogs_master_id IS NULL, torrents.discogs_id, NULL)')
                ->latest('sticky')
                ->orderBy($this->sortField, $this->sortDirection);

            $eagerLoads = fn (Builder $query) => $query
                ->with([
                    'type:id,name,position',
                    'resolution:id,name,position',
                    'category:id,name,position',
                    'user:id,username,group_id',
                ])
                ->select([
                    'id',
                    'name',
                    'info_hash',
                    'size',
                    'leechers',
                    'seeders',
                    'times_completed',
                    'category_id',
                    'user_id',
                    'season_number',
                    'episode_number',
                    'tmdb_movie_id',
                    'tmdb_tv_id',
                    'igdb',
                    'discogs_id',
                    'free',
                    'doubleup',
                    'highspeed',
                    'sticky',
                    'internal',
                    'created_at',
                    'bumped_at',
                    'type_id',
                    'resolution_id',
                    'personal_release',
                ])
                ->selectRaw(self::META_TYPE_CASE_GROUPABLE.' AS meta')
                ->withCount([
                    'comments',
                ])
                ->when(
                    !config('announce.external_tracker.is_enabled'),
                    fn ($query) => $query->withCount([
                        'seeds'   => fn ($query) => $query->where('active', '=', true)->where('visible', '=', true),
                        'leeches' => fn ($query) => $query->where('active', '=', true)->where('visible', '=', true),
                    ]),
                )
                ->withExists([
                    'featured as featured',
                    'freeleechTokens'    => fn ($query) => $query->where('user_id', '=', $user->id),
                    'bookmarks'          => fn ($query) => $query->where('user_id', '=', $user->id),
                    'history as seeding' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 1)
                        ->where('seeder', '=', 1),
                    'history as leeching' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 1)
                        ->where('seeder', '=', 0),
                    'history as completed' => fn ($query) => $query->where('user_id', '=', $user->id)
                        ->where('active', '=', 0)
                        ->where('seeder', '=', 1),
                    'trump',
                ]);

            if ($isSqlAllowed) {
                $groups = $groupQuery
                    ->where($this->filters()->toSqlQueryBuilder())
                    ->paginate(min($this->perPage, 100));
            } else {
                $results = (new Client(config('scout.meilisearch.host'), config('scout.meilisearch.key')))
                    ->index(config('scout.prefix').'torrents')
                    ->search($this->name, [
                        'sort'                 => ['sticky:desc', $this->sortField.':'.$this->sortDirection,],
                        'filter'               => [...$this->filters()->toMeilisearchFilter(), 'group_key IS NOT NULL'],
                        'matchingStrategy'     => 'all',
                        'page'                 => (int) $this->getPage(),
                        'hitsPerPage'          => min($this->perPage, 100),
                        'attributesToRetrieve' => ['tmdb_movie_id', 'tmdb_tv_id', 'igdb', 'discogs_id', 'group_key'],
                        'distinct'             => 'group_key',
                    ]);

                $ids = array_column($results->getHits(), 'group_key');

                $groups = $groupQuery
                    ->where(
                        fn ($query) => $query
                            ->whereIntegerInRaw('tmdb_movie_id', array_filter(array_column($results->getHits(), 'tmdb_movie_id')))
                            ->orWhereIntegerInRaw('tmdb_tv_id', array_filter(array_column($results->getHits(), 'tmdb_tv_id')))
                            ->orWhereIntegerInRaw('igdb', array_filter(array_column($results->getHits(), 'igdb')))
                            ->orWhereIntegerInRaw('discogs_id', array_filter(array_column($results->getHits(), 'discogs_id')))
                    )
                    ->get()
                    ->sortBy(fn ($group) => array_search(
                        match (true) {
                            $group->tmdb_movie_id !== null     => "tmdb-movie:{$group->tmdb_movie_id}",
                            $group->tmdb_tv_id !== null        => "tmdb-tv:{$group->tmdb_tv_id}",
                            $group->igdb !== null              => "igdb:{$group->igdb}",
                            $group->discogs_master_id !== null => "discogs-master:{$group->discogs_master_id}", /** @phpstan-ignore property.notFound (This property is selected in the query but doesn't exist on the model) */
                            default                            => "discogs:{$group->discogs_id}",
                        },
                        $ids
                    ));

                $groups = new LengthAwarePaginator($groups, min(1000, $results->getTotalHits()), $this->perPage, $this->getPage());
            }

            $movieIds = $groups->getCollection()->where('meta', '=', 'movie')->pluck('tmdb_movie_id');
            $tvIds = $groups->getCollection()->where('meta', '=', 'tv')->pluck('tmdb_tv_id');
            $gameIds = $groups->getCollection()->where('meta', '=', 'game')->pluck('igdb');
            $musicGroups = $groups->getCollection()->where('meta', '=', 'music');

            $movies = TmdbMovie::query()->with('genres', 'directors')->whereIntegerInRaw('id', $movieIds)->get()->keyBy('id');
            $tv = TmdbTv::query()->with('genres', 'creators')->whereIntegerInRaw('id', $tvIds)->get()->keyBy('id');
            $games = IgdbGame::query()->with('genres', 'platforms')->whereIntegerInRaw('id', $gameIds)->get()->keyBy('id');
            $music = DiscogsRelease::query()
                ->with('artists', 'genres', 'styles', 'labels', 'formats')
                ->where(
                    fn ($query) => $query
                        ->whereIntegerInRaw('master_id', $musicGroups->pluck('discogs_master_id')->filter())
                        ->orWhereIntegerInRaw('id', $musicGroups->whereNull('discogs_master_id')->pluck('discogs_id'))
                )
                ->get()
                ->keyBy('id');
            $musicIds = $music->keys();

            if ($isSqlAllowed) {
                $torrents = Torrent::query()
                    ->where(
                        fn ($query) => $query
                            ->where(
                                fn ($query) => $query
                                    ->whereRelation('category', 'movie_meta', '=', true)
                                    ->whereIntegerInRaw('tmdb_movie_id', $movieIds)
                            )
                            ->orWhere(
                                fn ($query) => $query
                                    ->whereRelation('category', 'tv_meta', '=', true)
                                    ->whereIntegerInRaw('tmdb_tv_id', $tvIds)
                            )
                            ->orWhere(
                                fn ($query) => $query
                                    ->whereRelation('category', 'game_meta', '=', true)
                                    ->whereIntegerInRaw('igdb', $gameIds)
                            )
                            ->orWhere(
                                fn ($query) => $query
                                    ->whereRelation('category', 'music_meta', '=', true)
                                    ->whereIntegerInRaw('discogs_id', $musicIds)
                            )
                    )
                    ->where($this->filters()->toSqlQueryBuilder());

                $eagerLoads($torrents);

                $torrents = $torrents->get();
            } else {
                $results = (new Client(config('scout.meilisearch.host'), config('scout.meilisearch.key')))
                    ->index(config('scout.prefix').'torrents')
                    ->search($this->name, [
                        'sort'   => ['sticky:desc', $this->sortField.':'.$this->sortDirection,],
                        'filter' => [
                            ...$this->filters()->toMeilisearchFilter(),
                            [
                                'tmdb_movie_id IN '.json_encode($movieIds->values()),
                                'tmdb_tv_id IN '.json_encode($tvIds->values()),
                                'igdb IN '.json_encode($gameIds->values()),
                                'discogs_id IN '.json_encode($musicIds->values()),
                            ]
                        ],
                        'matchingStrategy'     => 'all',
                        'hitsPerPage'          => 10_000,
                        'attributesToRetrieve' => ['id'],
                    ]);

                $torrentIds = array_column($results->getHits(), 'id');

                $torrents = Torrent::query()->whereIntegerInRaw('id', $torrentIds);

                $eagerLoads($torrents);

                $torrents = $torrents->get();
            }

            $groupedTorrents = self::groupTorrents($torrents);

            $medias = $groups->through(function ($group) use ($groupedTorrents, $movies, $tv, $games, $music) {
                switch ($group->meta) {
                    case 'movie':
                        if ($movies->has($group->tmdb_movie_id)) {
                            $media = $movies[$group->tmdb_movie_id];
                            $media->setAttribute('meta', 'movie');
                            $media->setRelation('torrents', $groupedTorrents['movie'][$group->tmdb_movie_id] ?? []);
                            $media->setAttribute('category_id', $media->torrents['category_id']);
                        } else {
                            $media = null;
                        }

                        break;
                    case 'tv':
                        if ($tv->has($group->tmdb_tv_id)) {
                            $media = $tv[$group->tmdb_tv_id];
                            $media->setAttribute('meta', 'tv');
                            $media->setRelation('torrents', $groupedTorrents['tv'][$group->tmdb_tv_id] ?? []);
                            $media->setAttribute('category_id', $media->torrents['category_id']);
                        } else {
                            $media = null;
                        }

                        break;
                    case 'game':
                        if ($games->has($group->igdb)) {
                            $media = $games[$group->igdb];
                            $media->setAttribute('meta', 'game');
                            $media->setRelation('torrents', $groupedTorrents['game'][$group->igdb] ?? []);
                            $media->setAttribute('category_id', $media->torrents['category_id']);
                        } else {
                            $media = null;
                        }

                        break;
                    case 'music':
                        $musicTorrents = $groupedTorrents['music'] ?? [];

                        // The album's pressings with torrents, oldest first
                        $pressings = $music
                            ->filter(fn ($release) => isset($musicTorrents[$release->id]) && ($group->discogs_master_id === null ? $release->id === $group->discogs_id : $release->master_id === (int) $group->discogs_master_id)) /** @phpstan-ignore property.notFound (This property is selected in the query but doesn't exist on the model) */
                            ->sortBy(fn ($release) => [$release->year ?: PHP_INT_MAX, $release->id])
                            ->each(fn ($release) => $release->setAttribute('meta', 'music')->setRelation('torrents', $musicTorrents[$release->id]['Music']))
                            ->values();

                        if ($pressings->isNotEmpty()) {
                            $media = $pressings->first();
                            $media->setRelation('pressings', $pressings);
                            $media->setAttribute('category_id', $musicTorrents[$media->id]['category_id']);
                        } else {
                            $media = null;
                        }

                        break;
                    default:
                        $media = null;
                }

                return $media;
            });

            return $medias;
        }
    }

    /**
     * @var LengthAwarePaginator<int, Torrent>
     */
    final protected $groupedPosters {
        get {
            // Whitelist which columns are allowed to be ordered by
            if (!\in_array($this->sortField, [
                'bumped_at',
                'times_completed',
            ])) {
                $this->reset('sortField');
            }

            $results = (new Client(config('scout.meilisearch.host'), config('scout.meilisearch.key')))
                ->index(config('scout.prefix').'torrents')
                ->search($this->name, [
                    'sort'                 => ['sticky:desc', $this->sortField.':'.$this->sortDirection,],
                    'filter'               => [...$this->filters()->toMeilisearchFilter(), 'group_key IS NOT NULL'],
                    'matchingStrategy'     => 'all',
                    'page'                 => (int) $this->getPage(),
                    'hitsPerPage'          => min($this->perPage, 100),
                    'attributesToRetrieve' => ['tmdb_movie_id', 'tmdb_tv_id', 'igdb', 'discogs_id', 'group_key'],
                    'distinct'             => 'group_key',
                ]);

            $ids = array_column($results->getHits(), 'group_key');

            $groups = Torrent::query()
                ->select('tmdb_movie_id', 'tmdb_tv_id', 'igdb')
                // Albums are grouped by their Discogs master, and releases without one by themselves
                ->selectRaw('MIN(discogs_id) AS discogs_id')
                ->selectRaw('(SELECT master_id FROM discogs_releases WHERE discogs_releases.id = torrents.discogs_id) AS discogs_master_id')
                ->selectRaw('MAX(sticky) as sticky')
                ->selectRaw('MAX(bumped_at) as bumped_at')
                ->selectRaw('SUM(times_completed) as times_completed')
                ->selectRaw('MIN(category_id) as category_id')
                ->selectRaw('MIN('.self::META_TYPE_CASE_GROUPABLE.') AS meta')
                ->havingNotNull('meta')
                ->where(fn ($query) => $query->whereNotNull('tmdb_movie_id')->orWhereNotNull('tmdb_tv_id')->orWhereNotNull('igdb')->orWhereNotNull('discogs_id'))
                ->where($this->filters()->toSqlQueryBuilder())
                ->groupBy('tmdb_movie_id', 'tmdb_tv_id', 'igdb', 'discogs_master_id')
                ->groupByRaw('IF(discogs_master_id IS NULL, torrents.discogs_id, NULL)')
                ->latest('sticky')
                ->orderBy($this->sortField, $this->sortDirection)
                ->where(
                    fn ($query) => $query
                        ->whereIntegerInRaw('tmdb_movie_id', array_filter(array_column($results->getHits(), 'tmdb_movie_id')))
                        ->orWhereIntegerInRaw('tmdb_tv_id', array_filter(array_column($results->getHits(), 'tmdb_tv_id')))
                        ->orWhereIntegerInRaw('igdb', array_filter(array_column($results->getHits(), 'igdb')))
                        ->orWhereIntegerInRaw('discogs_id', array_filter(array_column($results->getHits(), 'discogs_id')))
                )
                ->get()
                ->sortBy(fn ($group) => array_search(
                    match (true) {
                        $group->tmdb_movie_id !== null     => "tmdb-movie:{$group->tmdb_movie_id}",
                        $group->tmdb_tv_id !== null        => "tmdb-tv:{$group->tmdb_tv_id}",
                        $group->igdb !== null              => "igdb:{$group->igdb}",
                        $group->discogs_master_id !== null => "discogs-master:{$group->discogs_master_id}", /** @phpstan-ignore property.notFound (This property is selected in the query but doesn't exist on the model) */
                        default                            => "discogs:{$group->discogs_id}",
                    },
                    $ids
                ));

            $groups = new LengthAwarePaginator($groups, min(1000, $results->getTotalHits()), $this->perPage, $this->getPage());

            $movieIds = $groups->getCollection()->where('meta', '=', 'movie')->pluck('tmdb_movie_id');
            $tvIds = $groups->getCollection()->where('meta', '=', 'tv')->pluck('tmdb_tv_id');
            $gameIds = $groups->getCollection()->where('meta', '=', 'game')->pluck('igdb');
            $musicIds = $groups->getCollection()->where('meta', '=', 'music')->pluck('discogs_id');

            $movies = TmdbMovie::query()->with('genres', 'directors')->whereIntegerInRaw('id', $movieIds)->get()->keyBy('id');
            $tv = TmdbTv::query()->with('genres', 'creators')->whereIntegerInRaw('id', $tvIds)->get()->keyBy('id');
            $games = IgdbGame::query()->with('genres', 'platforms')->whereIntegerInRaw('id', $gameIds)->get()->keyBy('id');
            $music = DiscogsRelease::query()->with('artists', 'genres', 'styles', 'labels', 'formats')->whereIntegerInRaw('id', $musicIds)->get()->keyBy('id');

            $groups = $groups->through(function ($group) use ($movies, $tv, $games, $music) {
                switch ($group->meta) {
                    case 'movie':
                        $group->setAttribute('movie', $movies[$group->tmdb_movie_id] ?? null);

                        break;
                    case 'tv':
                        $group->setAttribute('tv', $tv[$group->tmdb_tv_id] ?? null);

                        break;
                    case 'game':
                        $group->setAttribute('game', $games[$group->igdb] ?? null);

                        break;
                    case 'music':
                        $group->setAttribute('music', $music[$group->discogs_id] ?? null);

                        break;
                }

                return $group;
            });

            return $groups;
        }
    }

    final public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Contracts\Foundation\Application
    {
        return view('livewire.torrent-search', [
            'categories'        => $this->categories,
            'types'             => $this->types,
            'resolutions'       => $this->resolutions,
            'genres'            => $this->genres,
            'primaryLanguages'  => $this->primaryLanguages,
            'regions'           => $this->regions,
            'distributors'      => $this->distributors,
            'user'              => auth()->user()->load('group'),
            'personalFreeleech' => $this->personalFreeleech,
            'torrents'          => match ($this->view) {
                'group'  => $this->groupedTorrents,
                'poster' => $this->groupedPosters,
                default  => $this->torrents,
            },
            'torrentHealth' => $this->torrentHealth,
        ]);
    }
}
