<div x-cloak x-show="metaPopup" class="meta__poster-popup">
    <div class="meta__poster-popup-card">
        <div class="meta__poster-popup-backdrop">
            <img
                src="{{
                    match (true) {
                        $meta instanceof \App\Models\DiscogsRelease && $meta->cover_image !== null => $meta->cover_image,
                        $meta instanceof \App\Models\IgdbGame && $meta->first_artwork_image_id !== null => 'https://images.igdb.com/igdb/image/upload/t_screenshot_big/' . $meta->first_artwork_image_id . '.jpg',
                        isset($meta->backdrop) => tmdb_image('back_mid', $meta->backdrop),
                        isset($meta->poster) => tmdb_image('poster_mid', $meta->poster),
                        default => url('img/backdrop-placeholder.svg'),
                    }
                }}"
                alt="{{ $meta->title ?? ($meta->name ?? 'No title') }}"
            />
            <div class="meta__poster-popup-backdrop-overlay"></div>
        </div>
        <div class="meta__poster-popup-content">
            <div class="meta__poster-popup-header">
                <h3 class="meta__poster-popup-title">
                    {{ $meta->title ?? ($meta->name ?? 'No meta found') }}
                    <span class="meta__poster-popup-year">
                        ({{
                            match (true) {
                                $meta instanceof \App\Models\DiscogsRelease => $meta->year,
                                $meta instanceof \App\Models\IgdbGame => $meta->first_release_date?->format('Y'),
                                default => substr($meta->release_date ?? ($meta->first_air_date ?? ''), 0, 4),
                            } ?:
                            'Unknown'
                        }})
                    </span>
                </h3>
            </div>
            <p class="meta__poster-popup-overview">
                {{ Str::limit($meta?->overview ?? ($meta?->summary ?? ($meta?->notes ?? 'No overview available.')), 400) }}
            </p>

            <div class="meta__poster-popup-details">
                @if ($meta?->vote_average)
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Rating</span>
                        <span class="detail-value">
                            {{ round($meta?->vote_average ?? 0, 1) }}/10
                            ({{ $meta?->vote_count ?? 0 }} votes)
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\IgdbGame && $meta->rating_count > 0)
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Rating</span>
                        <span class="detail-value">
                            {{ round(($meta->rating ?? 0) / 10, 1) }}/10
                            ({{ $meta->rating_count }} votes)
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\DiscogsRelease && $meta->community_rating_count > 0)
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Rating</span>
                        <span class="detail-value">
                            {{ round($meta->community_rating_average ?? 0, 2) }}/5
                            ({{ $meta->community_rating_count }} votes)
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\DiscogsRelease && $meta->artists->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Artists</span>
                        <span class="detail-value">
                            {{ $meta->artists->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta?->runtime || $meta?->episode_run_time)
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Runtime</span>
                        <span class="detail-value">
                            {{ \Carbon\CarbonInterval::minutes($meta->runtime ?? ($meta->episode_run_time ?? 0))->cascade()->forHumans(null, true) }}
                        </span>
                    </div>
                @endif

                @if ($meta?->genres?->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Genres</span>
                        <span class="detail-value">
                            {{ $meta->genres->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\IgdbGame && $meta->platforms->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Platforms</span>
                        <span class="detail-value">
                            {{ $meta->platforms->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\IgdbGame && $meta->companies->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Companies</span>
                        <span class="detail-value">
                            {{ $meta->companies->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\TmdbMovie && $meta->directors->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Directors</span>
                        <span class="detail-value">
                            {{ $meta->directors->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta instanceof \App\Models\TmdbTv && $meta->creators->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Creators</span>
                        <span class="detail-value">
                            {{ $meta->creators->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif

                @if ($meta?->actors?->isNotEmpty())
                    <div class="meta__poster-popup-detail">
                        <span class="detail-label">Actors</span>
                        <span class="detail-value">
                            {{ $meta->actors->pluck('name')->join(', ') }}
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
