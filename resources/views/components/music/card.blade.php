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
                    src="{{ $media->cover_image ?? url('img/poster-placeholder.svg') }}"
                    alt="{{ __('torrent.similar') }}"
                    loading="lazy"
                />
            </a>
        @endif

        <h2 class="torrent-search--grouped__title-name">
            <a
                href="{{ route('torrents.similar', ['category_id' => $media->category_id, 'tmdb' => $media->id]) }}"
            >
                {{ $media->title ?? '' }}
                @if ($media->year)
                    (
                    <time class="torrent-search--grouped__title-year">
                        {{ $media->year }}
                    </time>
                    )
                @endif
            </a>
        </h2>
        <address class="torrent-search--grouped__directors">
            @if ($media->artists->isNotEmpty())
                <span class="torrent-search-grouped__directors-by">by</span>
                @foreach ($media->artists as $artist)
                    <a
                        href="{{ route('mediahub.artists.show', ['id' => $artist->id]) }}"
                        class="torrent-search--grouped__director"
                    >
                        {{ $artist->name }}
                    </a>
                    @if (! $loop->last)
                        ,
                    @endif
                @endforeach
            @endif
        </address>
        <div class="torrent-search--grouped__genres">
            @foreach ($media->genres->take(3) as $genre)
                <span class="torrent-search--grouped__genre">
                    {{ $genre->name }}
                </span>
            @endforeach

            @foreach ($media->styles->take(2) as $style)
                <span class="torrent-search--grouped__genre">
                    {{ $style->name }}
                </span>
            @endforeach
        </div>
        <p class="torrent-search--grouped__plot">{{ Str::limit($media->notes ?? '', 300) }}</p>
    </header>
    <section>
        @foreach ($media->pressings as $pressing)
            <details class="torrent-search--grouped__dropdown" open>
                <summary>
                    {{
                        collect([
                            $pressing->year,
                            $pressing->labels->map(fn ($label) => $label->name . ($label->pivot?->catno ? ' (' . $label->pivot->catno . ')' : ''))->join(', '),
                            $pressing->formats->map(fn ($format) => $format->name . ($format->descriptions ? ', ' . $format->descriptions : ''))->join(' + '),
                            $pressing->country,
                        ])
                            ->filter()
                            ->join(' · ')
                    }}
                </summary>
                <table class="torrent-search--grouped__torrents">
                    @foreach ($pressing->torrents as $type => $torrents)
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

                                    @include('components.partials._torrent-group-row', ['media' => $pressing])
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </details>
        @endforeach
    </section>
</article>
