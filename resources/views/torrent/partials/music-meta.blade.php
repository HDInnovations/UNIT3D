<section class="meta">
    @if (isset($meta) && $meta->cover_image)
        <img
            class="meta__backdrop"
            src="{{ $meta->cover_image }}"
            alt=""
            style="filter: blur(20px) brightness(0.4); object-fit: cover; aspect-ratio: 16 / 9"
        />
    @endif

    <a
        class="meta__title-link"
        href="{{ $discogs_id ? route('torrents.similar', ['category_id' => $category->id, 'tmdb' => $discogs_id]) : '#' }}"
    >
        <h1 class="meta__title">
            {{ $meta->title ?? 'No meta found' }}
            @if ($meta?->year)
                ({{ $meta->year }})
            @endif
        </h1>
    </a>
    <a
        class="meta__poster-link"
        href="{{ $discogs_id ? route('torrents.similar', ['category_id' => $category->id, 'tmdb' => $discogs_id]) : '#' }}"
    >
        <img
            src="{{ $meta?->cover_image ?? url('img/poster-placeholder.svg') }}"
            class="meta__poster"
        />
    </a>
    <div class="meta__actions">
        <a class="meta__dropdown-button" href="#">
            <i class="{{ config('other.font-awesome') }} fa-ellipsis-v"></i>
        </a>
        <ul class="meta__dropdown">
            <li>
                <a
                    href="{{
                        route('torrents.create', [
                            'category_id' => $category->id,
                            'title' => rawurlencode(($meta?->title ?? '') . ' ' . ($meta?->year ?? '')),
                            'discogs_id' => $torrent->discogs_id ?? '',
                        ])
                    }}"
                >
                    {{ __('common.upload') }}
                </a>
            </li>
            @if ($meta?->id || $torrent?->discogs_id ?? null)
                <li>
                    <form
                        action="{{ route('torrents.similar.update', ['category' => $category, 'metaId' => $meta?->id ?? $torrent->discogs_id]) }}"
                        method="post"
                    >
                        @csrf
                        @method('PATCH')

                        <button
                            @if (cache()->has('discogs-release-scraper:' . ($meta?->id ?? $torrent->discogs_id)))
                                disabled
                                title="This item was recently updated. Try again later."
                            @endif
                            style="cursor: pointer"
                        >
                            Update metadata
                        </button>
                    </form>
                </li>
            @endif
        </ul>
    </div>
    <ul class="work__tags">
        <li class="work__media-type">
            <a
                class="work__media-type-link"
                href="{{ route('torrents.index', ['categoryIds' => [$category->id]]) }}"
            >
                Music
            </a>
        </li>
        @if ($meta?->country)
            <li class="work__language">
                <span class="work__language-link">{{ $meta->country }}</span>
            </li>
        @endif

        @if ($meta?->formats?->isNotEmpty())
            <li class="work__runtime">
                <span class="work__runtime-text">
                    @foreach ($meta->formats as $format)
                            {{ $format->name }}{{ $format->qty > 1 ? ' ×' . $format->qty : '' }}{{ $format->descriptions ? ' (' . $format->descriptions . ')' : '' }}{{ ! $loop->last ? ', ' : '' }}
                    @endforeach
                </span>
            </li>
        @endif

        @if ($meta?->community_rating_count > 0)
            <li class="work__rating">
                <span
                    class="work__rating-text"
                    title="{{ $meta->community_rating_count }} {{ __('torrent.votes') }}"
                >
                    {{ number_format($meta->community_rating_average, 2) }} / 5
                </span>
            </li>
        @endif

        @if ($meta?->videos?->isNotEmpty())
            <li class="work__trailer show-trailer">
                <a class="work__trailer-link" href="#">View Video</a>
            </li>
        @endif
    </ul>
    <ul class="meta__ids">
        @if ($discogs_id > 0 && $meta?->url)
            <li>
                <a
                    class="meta-id-tag"
                    href="{{ $meta->url }}"
                    title="Discogs: {{ $discogs_id }}"
                    target="_blank"
                >
                    <img src="{{ url('/img/meta/discogs.svg') }}" />
                </a>
            </li>
        @endif
    </ul>
    <p class="meta__description">{{ $meta?->notes ?? '' }}</p>
    <div class="meta__chips">
        <section class="meta__chip-container">
            <h2 class="meta__heading">Artists</h2>
            @foreach ($meta?->artists ?? [] as $artist)
                <article class="meta-chip-wrapper">
                    <a
                        href="{{ route('mediahub.artists.show', ['id' => $artist->id]) }}"
                        class="meta-chip"
                    >
                        @if ($artist->image)
                            <img
                                class="meta-chip__image"
                                src="{{ $artist->image }}"
                                alt=""
                                loading="lazy"
                            />
                        @else
                            <i
                                class="{{ config('other.font-awesome') }} fa-microphone meta-chip__icon"
                            ></i>
                        @endif
                        <h2 class="meta-chip__name">Artist</h2>
                        <h3 class="meta-chip__value">
                            {{ $artist->pivot?->anv ?: $artist->name }}
                        </h3>
                    </a>
                </article>
            @endforeach
        </section>
        @if ($meta?->extraartists !== null && $meta?->extraartists->isNotEmpty())
            <section class="meta__chip-container">
                <h2 class="meta__heading">Credits</h2>
                @foreach ($meta->extraartists as $artist)
                    <article class="meta-chip-wrapper">
                        <a
                            href="{{ route('mediahub.artists.show', ['id' => $artist->id]) }}"
                            class="meta-chip"
                        >
                            @if ($artist->image)
                                <img
                                    class="meta-chip__image"
                                    src="{{ $artist->image }}"
                                    alt=""
                                    loading="lazy"
                                />
                            @else
                                <i
                                    class="{{ config('other.font-awesome') }} fa-user meta-chip__icon"
                                ></i>
                            @endif
                            <h2 class="meta-chip__name">
                                {{ $artist->pivot?->role ?? 'Credit' }}
                            </h2>
                            <h3 class="meta-chip__value">
                                {{ $artist->pivot?->anv ?: $artist->name }}
                            </h3>
                        </a>
                    </article>
                @endforeach
            </section>
        @endif

        <section class="meta__chip-container">
            <h2 class="meta__heading">Extra Information</h2>
            @if ($meta?->genres !== null && $meta?->genres->isNotEmpty())
                <article class="meta__genres">
                    <a class="meta-chip" href="#">
                        <i class="{{ config('other.font-awesome') }} fa-music meta-chip__icon"></i>
                        <h2 class="meta-chip__name">Genres</h2>
                        <h3 class="meta-chip__value">
                            {{ $meta->genres->pluck('name')->join(' / ') }}
                        </h3>
                    </a>
                </article>
            @endif

            @if ($meta?->styles !== null && $meta?->styles->isNotEmpty())
                <article class="meta__genres">
                    <a class="meta-chip" href="#">
                        <i
                            class="{{ config('other.font-awesome') }} fa-headphones meta-chip__icon"
                        ></i>
                        <h2 class="meta-chip__name">Styles</h2>
                        <h3 class="meta-chip__value">
                            {{ $meta->styles->pluck('name')->join(' / ') }}
                        </h3>
                    </a>
                </article>
            @endif

            @foreach ($meta?->labels ?? [] as $label)
                <article class="meta__company">
                    <a
                        class="meta-chip"
                        href="{{ route('mediahub.labels.show', ['id' => $label->id]) }}"
                    >
                        @if ($label->image)
                            <img
                                class="meta-chip__image"
                                src="{{ $label->image }}"
                                alt=""
                                loading="lazy"
                            />
                        @else
                            <i
                                class="{{ config('other.font-awesome') }} fa-compact-disc meta-chip__icon"
                            ></i>
                        @endif
                        <h2 class="meta-chip__name">Label</h2>
                        <h3 class="meta-chip__value">
                            {{ $label->name }}
                            @if ($label->pivot?->catno)
                                ({{ $label->pivot->catno }})
                            @endif
                        </h3>
                    </a>
                </article>
            @endforeach

            @foreach ($meta?->companies ?? [] as $company)
                <article class="meta__company">
                    <a class="meta-chip" href="{{ $company->url }}" target="_blank">
                        <i
                            class="{{ config('other.font-awesome') }} fa-building meta-chip__icon"
                        ></i>
                        <h2 class="meta-chip__name">
                            {{ $company->pivot?->entity_type_name ?? 'Company' }}
                        </h2>
                        <h3 class="meta-chip__value">{{ $company->name }}</h3>
                    </a>
                </article>
            @endforeach

            @if ($meta?->community_have > 0 || $meta?->community_want > 0)
                <article class="meta__company">
                    <span class="meta-chip">
                        <i class="{{ config('other.font-awesome') }} fa-users meta-chip__icon"></i>
                        <h2 class="meta-chip__name">Community</h2>
                        <h3 class="meta-chip__value">
                            {{ $meta->community_have ?? 0 }} have /
                            {{ $meta->community_want ?? 0 }} want
                        </h3>
                    </span>
                </article>
            @endif
        </section>
        @if ($meta?->tracks !== null && $meta?->tracks->isNotEmpty())
            <section class="meta__chip-container">
                <h2 class="meta__heading">Tracklist</h2>
                @foreach ($meta->tracks as $track)
                    <article class="meta-chip-wrapper">
                        <span class="meta-chip">
                            <i
                                class="{{ config('other.font-awesome') }} fa-music meta-chip__icon"
                            ></i>
                            <h2 class="meta-chip__name">{{ $track->position }}</h2>
                            <h3 class="meta-chip__value">
                                {{ $track->title }}
                                @if ($track->duration)
                                    ({{ $track->duration }})
                                @endif
                            </h3>
                        </span>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
</section>

@if ($meta?->videos !== null && $meta?->videos->isNotEmpty())
    @php
        $youtubeVideo = $meta->videos->first(fn ($v) => str_contains($v->uri ?? '', 'youtube.com'));
        $youtubeId = $youtubeVideo ? last(explode('=', parse_url($youtubeVideo->uri, PHP_URL_QUERY) ?? '')) : null;
    @endphp

    @if ($youtubeId)
        <script nonce="{{ HDVinnie\SecureHeaders\SecureHeaders::nonce() }}">
            document.getElementsByClassName('show-trailer')[0].addEventListener('click', (e) => {
                e.preventDefault();
                Swal.fire({
                    showConfirmButton: false,
                    showCloseButton: true,
                    background: 'rgb(35,35,35)',
                    width: 970,
                    html: '<iframe width="930" height="523" src="https://www.youtube-nocookie.com/embed/{{ $youtubeId }}" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>',
                    title: '<i style="color: #a5a5a5;">{{ $meta->title }} video</i>',
                    text: '',
                });
            });
        </script>
    @endif
@endif
