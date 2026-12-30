@props([
    'torrent',
    'meta',
])

<article class="torrent-card">
    <header class="torrent-card__header">
        <div class="torrent-card__left-header">
            <span class="torrent-card__category">{{ $torrent->category->name }}</span>
            <span class="torrent-card__meta-separator">&bull;</span>
            @if ($torrent->resolution)
                <span class="torrent-card__resolution">
                    {{ $torrent->resolution->name }}
                </span>
                <span class="torrent-card__meta-separator"></span>
            @endif

            <span class="torrent-card__type">{{ $torrent->type->name }}</span>
            <span class="torrent-card__meta-separator">&bull;</span>
            <span class="torrent-card__size">{{ $torrent->getSize() }}</span>
        </div>
        <div class="torrent-card__right-header">
            <a
                class="torrent-card__seeds torrent__seeder-count"
                href="{{ route('peers', ['id' => $torrent->id]) }}"
            >
                <i class="fas fa-arrow-up"></i>
                {{ $torrent->seeders }}
            </a>
            <span class="torrent-card__meta-separator">&bull;</span>
            <a
                class="torrent-card__leeches torrent__leecher-count"
                href="{{ route('peers', ['id' => $torrent->id]) }}"
            >
                <i class="fas fa-arrow-down"></i>
                {{ $torrent->leechers }}
            </a>
            <span class="torrent-card__meta-separator">&bull;</span>
            <a
                class="torrent-card__completed torrent__times-completed-count"
                href="{{ route('history', ['id' => $torrent->id]) }}"
            >
                <i class="fas fa-check"></i>
                {{ $torrent->times_completed }}
            </a>
        </div>
    </header>
    <aside class="torrent-card__aside">
        <a
            class="torrent-card__similar-link"
            href="{{
                match (true) {
                    $torrent->tmdb_movie_id !== null => route('torrents.similar', ['category_id' => $torrent->category_id, 'tmdb' => $torrent->tmdb_movie_id]),
                    $torrent->tmdb_tv_id !== null => route('torrents.similar', ['category_id' => $torrent->category_id, 'tmdb' => $torrent->tmdb_tv_id]),
                    $torrent->discogs_id !== null => route('torrents.similar', ['category_id' => $torrent->category_id, 'tmdb' => $torrent->discogs_id]),
                    default => '#',
                }
            }}"
        >
            <figure class="torrent-card__figure">
                <img
                    class="torrent-card__image"
                                @switch(true)
                        @case($torrent->category->movie_meta || $torrent->category->tv_meta)
                            src="{{ isset($meta->poster) ? tmdb_image('poster_mid', $meta->poster) : url('img/poster-placeholder.svg') }}"
                    
                            @break
                        @case($torrent->category->game_meta && isset($torrent->meta) && $meta->cover_image_id && $meta->name)
                            src="https://images.igdb.com/igdb/image/upload/t_cover_big/{{ $torrent->meta->cover_image_id }}.jpg"
                    
                            @break
                        @case($torrent->category->music_meta)
                            src="{{ $meta->cover_image ?? url('img/poster-placeholder.svg') }}"
                    
                            @break
                        @case($torrent->category->no_meta && Storage::disk('torrent-covers')->exists("torrent-cover_$torrent->id.jpg"))
                            src="{{ route('authenticated_images.torrent_cover', ['id' => $torrent->id]) }}"
                    
                            @break
                    @endswitch

                    alt="{{ __('torrent.similar') }}"
                />
            </figure>
        </a>
    </aside>
    <div class="torrent-card__body">
        <h2 class="torrent-card__title">
            <a
                class="torrent-card__link"
                href="{{ route('torrents.show', ['id' => $torrent->id]) }}"
            >
                {{ $torrent->name }}
            </a>
        </h2>
        <div class="torrent-card__rating-and-genres">
            @if ($torrent->category->music_meta)
                <span
                    class="torrent-card__rating"
                    title="{{ $meta?->community_rating_average ?? 0 }}/5 ({{ $meta?->community_rating_count ?? 0 }} {{ __('torrent.votes') }})"
                >
                    <i class="{{ \config('other.font-awesome') }} fa-star"></i>
                    {{ round($meta?->community_rating_average ?? 0, 2) }}
                </span>
            @elseif ($torrent->category->game_meta)
                <span
                    class="torrent-card__rating"
                    title="{{ round($meta?->rating ?? 0) }}% ({{ $meta?->rating_count ?? 0 }} {{ __('torrent.votes') }})"
                >
                    <i class="{{ \config('other.font-awesome') }} fa-star"></i>
                    {{ round(($meta?->rating ?? 0) / 10, 1) }}
                </span>
            @else
                <span
                    class="torrent-card__rating"
                    title="{{ $meta?->vote_average ?? 0 }}/10 ({{ $meta?->vote_count ?? 0 }} {{ __('torrent.votes') }})"
                >
                    <i class="{{ \config('other.font-awesome') }} fa-star"></i>
                    {{ $meta?->vote_average ?? 0 }}
                </span>
            @endif
            <span class="torrent-card__meta-separator">&bull;</span>
            <ul class="torrent-card__genres">
                @foreach ($meta?->genres ?? [] as $genre)
                    <li class="torrent-card__genre-item">
                        @if ($torrent->category->movie_meta || $torrent->category->tv_meta)
                            <a
                                class="torrent-card__genre"
                                href="{{ route('torrents.index', ['view' => 'group', 'genreIds' => [$genre->id]]) }}"
                            >
                                {{ $genre->name }}
                            </a>
                        @else
                            <span class="torrent-card__genre">{{ $genre->name }}</span>
                        @endif
                    </li>
                @endforeach

                @if ($torrent->category->music_meta)
                    @foreach ($meta?->styles ?? [] as $style)
                        <li class="torrent-card__genre-item">
                            <span class="torrent-card__genre">{{ $style->name }}</span>
                        </li>
                    @endforeach
                @endif
            </ul>
        </div>
        <p class="torrent-card__plot">
            @if ($torrent->category->music_meta && $meta !== null)
                @if ($meta->artists->isNotEmpty())
                    By
                    @foreach ($meta->artists as $artist)
                        <a href="{{ route('mediahub.artists.show', ['id' => $artist->id]) }}">
                            {{ $artist->name }}{{ $loop->last ? '' : ',' }}
                        </a>
                    @endforeach

                    <br />
                @endif

                {{
                    collect([
                        $meta->labels->map(fn ($label) => $label->name . ($label->pivot?->catno ? ' (' . $label->pivot->catno . ')' : ''))->join(', '),
                        $meta->formats->map(fn ($format) => $format->name . ($format->descriptions ? ', ' . $format->descriptions : ''))->join(' + '),
                        $meta->country,
                    ])
                        ->filter()
                        ->join(' · ')
                }}
                <br />
                {{ Str::limit($meta->notes ?? '', 250) }}
            @else
                {{ Str::of($meta?->overview ?: $meta?->summary)->stripTags()->limit(350, '...') }}
            @endif
        </p>
    </div>
    <footer class="torrent-card__footer">
        <div class="torrent-card__left-footer">
            <address class="torrent-card__uploader">
                <x-user-tag :anon="$torrent->anon" :user="$torrent->user" />
            </address>
            <span class="torrent-card__meta-separator">&bull;</span>
            <time title="{{ $torrent->created_at }}" datetime="{{ $torrent->created_at }}">
                {{ $torrent->created_at->diffForHumans() }}
            </time>
        </div>
        <div class="torrent-card__right-footer">
            @if (config('torrent.download_check_page'))
                <a
                    class="form__standard-icon-button"
                    href="{{ route('download_check', ['id' => $torrent->id]) }}"
                >
                    <i class="{{ \config('other.font-awesome') }} fa-download"></i>
                </a>
            @else
                <a
                    class="form__standard-icon-button"
                    href="{{ route('download', ['id' => $torrent->id]) }}"
                >
                    <i class="{{ \config('other.font-awesome') }} fa-download"></i>
                </a>
            @endif
        </div>
    </footer>
</article>
