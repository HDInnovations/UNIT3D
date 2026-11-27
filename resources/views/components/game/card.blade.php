@props([
    'media',
    'personalFreeleech',
])

<article class="torrent-search--grouped__result">
    <header class="torrent-search--grouped__header">
        @if (auth()->user()->settings->show_poster)
            <a
                href="{{ route('torrents.similar', ['category_id' => $media->category_id, 'tmdb' => $media->id]) }}"
                class="torrent-search--grouped__poster"
            >
                <img
                    src="{{ $media->cover_image_id ? 'https://images.igdb.com/igdb/image/upload/t_cover_small_2x/' . $media->cover_image_id . '.png' : url('img/poster-placeholder.svg') }}"
                    alt="{{ __('torrent.similar') }}"
                    loading="lazy"
                />
            </a>
        @endif

        <h2 class="torrent-search--grouped__title-name">
            <a
                href="{{ route('torrents.similar', ['category_id' => $media->category_id, 'tmdb' => $media->id]) }}"
            >
                {{ $media->name ?? '' }}
                @if ($media->first_release_date)
                    (
                    <time class="torrent-search--grouped__title-year">
                        {{ $media->first_release_date->format('Y') }}
                    </time>
                    )
                @endif
            </a>
        </h2>
        <address class="torrent-search--grouped__directors">
            @if ($media->platforms->isNotEmpty())
                <span class="torrent-search-grouped__directors-by">on</span>
                {{ $media->platforms->pluck('name')->join(', ') }}
            @endif
        </address>
        <div class="torrent-search--grouped__genres">
            @foreach ($media->genres->take(3) as $genre)
                <span class="torrent-search--grouped__genre">
                    {{ $genre->name }}
                </span>
            @endforeach
        </div>
        <p class="torrent-search--grouped__plot">{{ $media->summary }}</p>
    </header>
    <section>
        <table class="torrent-search--grouped__torrents">
            @foreach ($media->torrents['Game'] as $type => $torrents)
                <tbody>
                    @foreach ($torrents as $torrent)
                        <tr>
                            @if ($loop->first)
                                <th
                                    class="torrent-search--grouped__type"
                                    scope="rowgroup"
                                    rowspan="{{ $loop->count }}"
                                >
                                    {{ $type }}
                                </th>
                            @endif

                            @include('components.partials._torrent-group-row')
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </section>
</article>
