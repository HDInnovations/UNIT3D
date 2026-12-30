<div>
    @if ($releases->isNotEmpty())
        <section class="panelV2">
            <h2 class="panel__heading">Releases ({{ $releases->total() }})</h2>
            {{ $releases->links('partials.pagination') }}
            <div class="panel__body">
                <table class="table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Title</th>
                            <th>Artists</th>
                            <th>Year</th>
                            <th>Genres</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($releases as $release)
                            <tr>
                                <td style="width: 60px">
                                    @if ($release->cover_image)
                                        <img
                                            src="{{ $release->cover_image }}"
                                            alt=""
                                            style="width: 50px; height: 50px; object-fit: cover"
                                            loading="lazy"
                                        />
                                    @else
                                        <i
                                            class="{{ config('other.font-awesome') }} fa-music"
                                            style="font-size: 2rem; color: #555"
                                        ></i>
                                    @endif
                                </td>
                                <td>
                                    <a
                                        href="{{ route('torrents.similar', ['category_id' => App\Models\Category::query()->where('music_meta', '=', 1)->value('id'),'tmdb' => $release->id,]) }}"
                                    >
                                        {{ $release->title }}
                                    </a>
                                </td>
                                <td>{{ $release->artists->pluck('name')->join(', ') }}</td>
                                <td>{{ $release->year }}</td>
                                <td>{{ $release->genres->pluck('name')->join(', ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $releases->links('partials.pagination') }}
        </section>
    @endif

    @if ($creditedReleases->isNotEmpty())
        <section class="panelV2">
            <h2 class="panel__heading">Credits ({{ $creditedReleases->total() }})</h2>
            {{ $creditedReleases->links('partials.pagination') }}
            <div class="panel__body">
                <table class="table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Title</th>
                            <th>Artists</th>
                            <th>Role</th>
                            <th>Year</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($creditedReleases as $release)
                            <tr>
                                <td style="width: 60px">
                                    @if ($release->cover_image)
                                        <img
                                            src="{{ $release->cover_image }}"
                                            alt=""
                                            style="width: 50px; height: 50px; object-fit: cover"
                                            loading="lazy"
                                        />
                                    @else
                                        <i
                                            class="{{ config('other.font-awesome') }} fa-music"
                                            style="font-size: 2rem; color: #555"
                                        ></i>
                                    @endif
                                </td>
                                <td>
                                    <a
                                        href="{{ route('torrents.similar', ['category_id' => App\Models\Category::query()->where('music_meta', '=', 1)->value('id'),'tmdb' => $release->id,]) }}"
                                    >
                                        {{ $release->title }}
                                    </a>
                                </td>
                                <td>{{ $release->artists->pluck('name')->join(', ') }}</td>
                                <td>{{ $release->pivot->role ?? '' }}</td>
                                <td>{{ $release->year }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $creditedReleases->links('partials.pagination') }}
        </section>
    @endif

    @if ($releases->isEmpty() && $creditedReleases->isEmpty())
        <section class="panelV2">
            <h2 class="panel__heading">Releases</h2>
            <div class="panel__body">No releases found.</div>
        </section>
    @endif
</div>
