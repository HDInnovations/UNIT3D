@props([
    'music',
    'categoryId',
    'discogsId',
])

<article class="torrent-search--poster__result">
    <figure>
        <a
            href="{{ route('torrents.similar', ['category_id' => $categoryId, 'tmdb' => $music?->id ?? $discogsId]) }}"
            class="torrent-search--poster__poster"
        >
            <img
                src="{{ $music->cover_image ?? url('img/poster-placeholder.svg') }}"
                alt="{{ __('torrent.similar') }}"
                loading="lazy"
            />
        </a>
        <figcaption class="torrent-search--poster__caption">
            <h2 class="torrent-search--poster__title">
                {{ $music->title ?? '' }}
            </h2>
            <h3 class="torrent-search--poster__release-date">
                {{ $music->year ?? '' }}
            </h3>
        </figcaption>
    </figure>
</article>
