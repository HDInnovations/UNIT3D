<div class="similar-torrents-list">
    <div
        style="display: flex; flex-direction: column; gap: 16px"
        @if ($user->group->is_modo)
            x-data="bulkSelect($wire.entangle('checked'))"
        @endif
    >
        <search class="compact-search similar-torrents__filters" x-data="toggle">
            <div class="compact-search__visible-default">
                <p class="form__group">
                    <input
                        id="name"
                        wire:model.live="name"
                        class="form__text"
                        type="search"
                        autocomplete="off"
                        placeholder=" "
                        @if (auth()->user()->settings->torrent_search_autofocus)
                            autofocus
                        @endif
                    />
                    <label class="form__label form__label--floating" for="name">
                        {{ __('common.search') }}
                    </label>
                </p>
                <button class="form__button form__standard-icon-button" x-on:click="toggle">
                    <i class="{{ config('other.font-awesome') }} fa-sliders"></i>
                </button>
            </div>
            <form class="form" x-cloak x-show="isToggledOn">
                <div class="form__group--short-horizontal">
                    <p class="form__group">
                        <input
                            id="description"
                            wire:model.live="description"
                            class="form__text"
                            type="search"
                            autocomplete="off"
                            placeholder=" "
                        />
                        <label class="form__label form__label--floating" for="description">
                            {{ __('torrent.description') }}
                        </label>
                    </p>
                    <p class="form__group">
                        <input
                            id="mediainfo"
                            wire:model.live="mediainfo"
                            class="form__text"
                            type="search"
                            autocomplete="off"
                            placeholder=" "
                        />
                        <label class="form__label form__label--floating" for="mediainfo">
                            {{ __('torrent.media-info') }}
                        </label>
                    </p>
                    <p class="form__group">
                        <input
                            id="keywords"
                            wire:model.live="keywords"
                            class="form__text"
                            type="search"
                            autocomplete="off"
                            placeholder=" "
                        />
                        <label class="form__label form__label--floating" for="keywords">
                            {{ __('torrent.keywords') }}
                        </label>
                    </p>
                    <p class="form__group">
                        <input
                            id="uploader"
                            wire:model.live="uploader"
                            class="form__text"
                            type="search"
                            autocomplete="off"
                            placeholder=" "
                        />
                        <label class="form__label form__label--floating" for="uploader">
                            {{ __('torrent.uploader') }}
                        </label>
                    </p>
                </div>
                <div class="form__group--short-horizontal">
                    <div class="form__group--short-horizontal">
                        <p class="form__group">
                            <input
                                id="episodeNumber"
                                wire:model.live="episodeNumber"
                                class="form__text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder=" "
                            />
                            <label class="form__label form__label--floating" for="episodeNumber">
                                {{ __('torrent.episode-number') }}
                            </label>
                        </p>
                        <p class="form__group">
                            <input
                                id="seasonNumber"
                                wire:model.live="seasonNumber"
                                class="form__text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder=" "
                            />
                            <label class="form__label form__label--floating" for="seasonNumber">
                                {{ __('torrent.season-number') }}
                            </label>
                        </p>
                    </div>
                    <div class="form__group--short-horizontal">
                        <p class="form__group">
                            <input
                                id="minSize"
                                wire:model.live="minSize"
                                class="form__text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder=" "
                            />
                            <label class="form__label form__label--floating" for="minSize">
                                Minimum size
                            </label>
                        </p>
                        <p class="form__group">
                            <select
                                id="minSizeMultiplier"
                                wire:model.live="minSizeMultiplier"
                                class="form__select"
                                placeholder=" "
                            >
                                <option value="1" selected>Bytes</option>
                                <option value="1000">KB</option>
                                <option value="1024">KiB</option>
                                <option value="1000000">MB</option>
                                <option value="1048576">MiB</option>
                                <option value="1000000000">GB</option>
                                <option value="1073741824">GiB</option>
                                <option value="1000000000000">TB</option>
                                <option value="1099511627776">TiB</option>
                            </select>
                            <label
                                class="form__label form__label--floating"
                                for="minSizeMultiplier"
                            >
                                Unit
                            </label>
                        </p>
                    </div>
                    <div class="form__group--short-horizontal">
                        <p class="form__group">
                            <input
                                id="maxSize"
                                wire:model.live="maxSize"
                                class="form__text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder=" "
                            />
                            <label class="form__label form__label--floating" for="maxSize">
                                Maximum size
                            </label>
                        </p>
                        <p class="form__group">
                            <select
                                id="maxSizeMultiplier"
                                wire:model.live="maxSizeMultiplier"
                                class="form__select"
                                placeholder=" "
                            >
                                <option value="1" selected>Bytes</option>
                                <option value="1000">KB</option>
                                <option value="1024">KiB</option>
                                <option value="1000000">MB</option>
                                <option value="1048576">MiB</option>
                                <option value="1000000000">GB</option>
                                <option value="1073741824">GiB</option>
                                <option value="1000000000000">TB</option>
                                <option value="1099511627776">TiB</option>
                            </select>
                            <label
                                class="form__label form__label--floating"
                                for="maxSizeMultiplier"
                            >
                                Unit
                            </label>
                        </p>
                    </div>
                </div>
                <div class="form__group--short-horizontal">
                    <p class="form__group">
                        <input
                            id="playlistId"
                            wire:model.live="playlistId"
                            class="form__text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            placeholder=" "
                        />
                        <label class="form__label form__label--floating" for="playlistId">
                            Playlist ID
                        </label>
                    </p>
                </div>
                <div class="form__group--short-horizontal">
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">{{ __('torrent.type') }}</legend>
                            <div class="form__fieldset-checkbox-container">
                                @foreach ($types as $type)
                                    <p class="form__group">
                                        <label class="form__label">
                                            <input
                                                class="form__checkbox"
                                                type="checkbox"
                                                value="{{ $type->id }}"
                                                wire:model.live="typeIds"
                                            />
                                            {{ $type->name }}
                                        </label>
                                    </p>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">
                                {{ __('torrent.resolution') }}
                            </legend>
                            <div class="form__fieldset-checkbox-container">
                                @foreach ($resolutions as $resolution)
                                    <p class="form__group">
                                        <label class="form__label">
                                            <input
                                                class="form__checkbox"
                                                type="checkbox"
                                                value="{{ $resolution->id }}"
                                                wire:model.live="resolutionIds"
                                            />
                                            {{ $resolution->name }}
                                        </label>
                                    </p>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">Buff</legend>
                            <div class="form__fieldset-checkbox-container">
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="0"
                                            wire:model.live="free"
                                        />
                                        0% Freeleech
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="25"
                                            wire:model.live="free"
                                        />
                                        25% Freeleech
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="50"
                                            wire:model.live="free"
                                        />
                                        50% Freeleech
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="75"
                                            wire:model.live="free"
                                        />
                                        75% Freeleech
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="100"
                                            wire:model.live="free"
                                        />
                                        100% Freeleech
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="doubleup"
                                        />
                                        Double upload
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="featured"
                                        />
                                        Featured
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="refundable"
                                        />
                                        Refundable
                                    </label>
                                </p>
                            </div>
                        </fieldset>
                    </div>
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">Tags</legend>
                            <div class="form__fieldset-checkbox-container">
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="internal"
                                        />
                                        {{ __('torrent.internal') }}
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="personalRelease"
                                        />
                                        {{ __('torrent.personal-release') }}
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="trumpable"
                                        />
                                        Trumpable
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="highspeed"
                                        />
                                        {{ __('common.high-speeds') }}
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="bookmarked"
                                        />
                                        {{ __('common.bookmarked') }}
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="wished"
                                        />
                                        {{ __('common.wished') }}
                                    </label>
                                </p>
                            </div>
                        </fieldset>
                    </div>
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">{{ __('torrent.health') }}</legend>
                            <div class="form__fieldset-checkbox-container">
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="alive"
                                        />
                                        {{ __('torrent.alive') }}
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="dying"
                                        />
                                        Dying
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="dead"
                                        />
                                        Dead
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="graveyard"
                                        />
                                        {{ __('graveyard.graveyard') }}
                                    </label>
                                </p>
                            </div>
                        </fieldset>
                    </div>
                    <div class="form__group">
                        <fieldset class="form__fieldset">
                            <legend class="form__legend">{{ __('torrent.history') }}</legend>
                            <div class="form__fieldset-checkbox-container">
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="notDownloaded"
                                        />
                                        Not downloaded
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="downloaded"
                                        />
                                        Downloaded
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="seeding"
                                        />
                                        Seeding
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="leeching"
                                        />
                                        Leeching
                                    </label>
                                </p>
                                <p class="form__group">
                                    <label class="form__label">
                                        <input
                                            class="form__checkbox"
                                            type="checkbox"
                                            value="1"
                                            wire:model.live="incomplete"
                                        />
                                        Incomplete
                                    </label>
                                </p>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </form>
        </search>
        <section class="panelV2" x-data="torrentGroup">
            <header
                class="panel__header panel__header--sticky"
                data-select-header
                x-data="stickyHeader"
            >
                <h2 class="panel__heading">{{ __('torrent.torrents') }}</h2>
                <div class="panel__actions">
                    @if ($user->group->is_modo)
                        <div
                            class="panel__action"
                            x-cloak
                            x-data="torrentDeletion"
                            x-show="selected.length"
                        >
                            <button
                                class="form__button form__button--filled"
                                type="button"
                                x-on:click="confirmDeletion"
                            >
                                <span
                                    x-text="{{ Js::from(__('common.delete')) }} + ' (' + selected.length + ')'"
                                ></span>
                            </button>
                        </div>
                        <div class="panel__action">
                            <label class="form__button form__button--text">
                                {{ __('common.select-all') }}
                                <input
                                    class="form__checkbox"
                                    type="checkbox"
                                    x-bind="selectAll"
                                />
                            </label>
                        </div>
                        <div class="panel__action">
                            <button
                                class="form__button form__button--text"
                                type="button"
                                x-bind="deselectAll"
                            >
                                {{ __('common.deselect-all') }}
                            </button>
                        </div>
                    @endif

                    @if ($category->tv_meta)
                        <div class="panel__action">
                            <button
                                class="form__button form__button--text similar-torrents__expand"
                                x-bind="all"
                                x-text="
                                    expanded
                                        ? {{ Js::from(__('common.collapse-all')) }}
                                        : {{ Js::from(__('common.expand-all')) }}
                                "
                            >
                                {{ __('common.expand-all') }}
                            </button>
                        </div>
                    @endif
                </div>
            </header>
            <div class="data-table-wrapper">
                @if ($category->tv_meta)
                    <section>
                        @if (array_key_exists('Complete Pack', $similarTorrents))
                            <details
                                class="torrent-search--grouped__dropdown"
                                data-select-group
                                open
                                wire:ignore.self
                            >
                                <summary class="bulk-select__heading" x-bind="complete">
                                    @if ($user->group->is_modo)
                                        <x-bulk-select.group />
                                    @endif

                                    Complete pack
                                </summary>
                                <table class="similar-torrents__torrents">
                                    <tbody>
                                        @foreach ($similarTorrents['Complete Pack'] as $type => $torrents)
                                            @foreach ($torrents as $torrent)
                                                <tr wire:key="torrent-{{ $torrent->id }}">
                                                    @if ($loop->first)
                                                        <th
                                                            class="similar-torrents__type"
                                                            scope="rowgroup"
                                                            rowspan="{{ $loop->count }}"
                                                        >
                                                            {{ $type }}
                                                        </th>
                                                    @endif

                                                    @if ($user->group->is_modo)
                                                        <x-bulk-select.item
                                                            class="similar-torrents__checkbox"
                                                            :value="$torrent->id"
                                                            :data-name="$torrent->name"
                                                        />
                                                    @endif

                                                    @include('components.partials._torrent-group-row')
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </details>
                        @endif

                        @if (array_key_exists('Specials', $similarTorrents))
                            <details
                                class="torrent-search--grouped__dropdown"
                                data-select-group
                                @if ($checked || (! array_key_exists('Complete Pack', $similarTorrents) && ! array_key_exists('Seasons', $similarTorrents)))
                                    open
                                @endif
                                wire:ignore.self
                            >
                                <summary class="bulk-select__heading" x-bind="specials">
                                    @if ($user->group->is_modo)
                                        <x-bulk-select.group />
                                    @endif

                                    Specials
                                </summary>
                                @foreach ($similarTorrents['Specials'] as $specialName => $special)
                                    <details
                                        class="torrent-search--grouped__dropdown"
                                        data-select-group
                                        @if ($checked || $loop->first)
                                            open
                                        @endif
                                        wire:ignore.self
                                    >
                                        <summary class="bulk-select__heading" x-bind="special">
                                            @if ($user->group->is_modo)
                                                <x-bulk-select.group />
                                            @endif

                                            {{ $specialName }}
                                        </summary>
                                        <table class="similar-torrents__torrents">
                                            @foreach ($special as $type => $torrents)
                                                <tbody>
                                                    @foreach ($torrents as $torrent)
                                                        <tr wire:key="torrent-{{ $torrent->id }}">
                                                            @if ($loop->first)
                                                                <th
                                                                    class="similar-torrents__type"
                                                                    scope="rowgroup"
                                                                    rowspan="{{ $loop->count }}"
                                                                >
                                                                    {{ $type }}
                                                                </th>
                                                            @endif

                                                            @if ($user->group->is_modo)
                                                                <x-bulk-select.item
                                                                    class="similar-torrents__checkbox"
                                                                    :value="$torrent->id"
                                                                    :data-name="$torrent->name"
                                                                />
                                                            @endif

                                                            @include('components.partials._torrent-group-row')
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            @endforeach
                                        </table>
                                    </details>
                                @endforeach
                            </details>
                        @endif

                        @foreach ($similarTorrents['Seasons'] ?? [] as $seasonName => $season)
                            <details
                                class="torrent-search--grouped__dropdown"
                                data-select-group
                                @if ($checked || $loop->first)
                                    open
                                @endif
                                wire:ignore.self
                            >
                                <summary class="bulk-select__heading" x-bind="season">
                                    @if ($user->group->is_modo)
                                        <x-bulk-select.group />
                                    @endif

                                    {{ $seasonName }}
                                </summary>
                                @if (array_key_exists('Season Pack', $season) && ! array_key_exists('Episodes', $season))
                                    <table class="similar-torrents__torrents">
                                        @foreach ($season['Season Pack'] as $type => $torrents)
                                            <tbody>
                                                @foreach ($torrents as $torrent)
                                                    <tr wire:key="torrent-{{ $torrent->id }}">
                                                        @if ($loop->first)
                                                            <th
                                                                class="similar-torrents__type"
                                                                scope="rowgroup"
                                                                rowspan="{{ $loop->count }}"
                                                            >
                                                                {{ $type }}
                                                            </th>
                                                        @endif

                                                        @if ($user->group->is_modo)
                                                            <x-bulk-select.item
                                                                class="similar-torrents__checkbox"
                                                                :value="$torrent->id"
                                                                :data-name="$torrent->name"
                                                            />
                                                        @endif

                                                        @include('components.partials._torrent-group-row')
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        @endforeach
                                    </table>
                                @elseif (array_key_exists('Season Pack', $season))
                                    <details
                                        open
                                        class="torrent-search--grouped__dropdown"
                                        data-select-group
                                        wire:ignore.self
                                    >
                                        <summary class="bulk-select__heading" x-bind="pack">
                                            @if ($user->group->is_modo)
                                                <x-bulk-select.group />
                                            @endif

                                            Season pack
                                        </summary>
                                        <table class="similar-torrents__torrents">
                                            @foreach ($season['Season Pack'] as $type => $torrents)
                                                <tbody>
                                                    @foreach ($torrents as $torrent)
                                                        <tr wire:key="torrent-{{ $torrent->id }}">
                                                            @if ($loop->first)
                                                                <th
                                                                    class="similar-torrents__type"
                                                                    scope="rowgroup"
                                                                    rowspan="{{ $loop->count }}"
                                                                >
                                                                    {{ $type }}
                                                                </th>
                                                            @endif

                                                            @if ($user->group->is_modo)
                                                                <x-bulk-select.item
                                                                    class="similar-torrents__checkbox"
                                                                    :value="$torrent->id"
                                                                    :data-name="$torrent->name"
                                                                />
                                                            @endif

                                                            @include('components.partials._torrent-group-row')
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            @endforeach
                                        </table>
                                    </details>
                                @endif

                                @foreach ($season['Episodes'] ?? [] as $episodeName => $episode)
                                    <details
                                        class="torrent-search--grouped__dropdown"
                                        data-select-group
                                        @if ($checked || ($loop->first && ! array_key_exists('Season Pack', $season)))
                                            open
                                        @endif
                                        wire:ignore.self
                                    >
                                        <summary class="bulk-select__heading" x-bind="episode">
                                            @if ($user->group->is_modo)
                                                <x-bulk-select.group />
                                            @endif

                                            {{ $episodeName }}
                                        </summary>
                                        <table class="similar-torrents__torrents">
                                            @foreach ($episode as $type => $torrents)
                                                <tbody>
                                                    @foreach ($torrents as $torrent)
                                                        <tr wire:key="torrent-{{ $torrent->id }}">
                                                            @if ($loop->first)
                                                                <th
                                                                    class="similar-torrents__type"
                                                                    scope="rowgroup"
                                                                    rowspan="{{ $loop->count }}"
                                                                >
                                                                    {{ $type }}
                                                                </th>
                                                            @endif

                                                            @if ($user->group->is_modo)
                                                                <x-bulk-select.item
                                                                    class="similar-torrents__checkbox"
                                                                    :value="$torrent->id"
                                                                    :data-name="$torrent->name"
                                                                />
                                                            @endif

                                                            @include('components.partials._torrent-group-row')
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            @endforeach
                                        </table>
                                    </details>
                                @endforeach
                            </details>
                        @endforeach
                    </section>
                @elseif ($category->movie_meta)
                    <table class="similar-torrents__torrents">
                        <thead>
                            <tr class="similar-torrents__headers">
                                <th class="similar-torrents__type-header">
                                    {{ __('torrent.type') }}
                                </th>
                                @if ($user->group->is_modo)
                                    <th
                                        class="similar-torrents__checkbox-header"
                                        title="{{ __('common.select') }}"
                                    >
                                        <input
                                            type="checkbox"
                                            x-bind="selectAll"
                                            style="vertical-align: middle"
                                        />
                                    </th>
                                @endif

                                <th class="similar-torrents__name-header">
                                    {{ __('torrent.name') }}
                                </th>
                                <th class="similar-torrents__actions-header" colspan="3">
                                    {{ __('common.actions') }}
                                </th>
                                <th class="similar-torrents__size-header">
                                    {{ __('torrent.size') }}
                                </th>
                                <th
                                    class="similar-torrents__seeders-header"
                                    title="{{ __('torrent.seeders') }}"
                                >
                                    <i class="fas fa-arrow-alt-circle-up"></i>
                                </th>
                                <th
                                    class="similar-torrents__leechers-header"
                                    title="{{ __('torrent.leechers') }}"
                                >
                                    <i class="fas fa-arrow-alt-circle-down"></i>
                                </th>
                                <th
                                    class="similar-torrents__completed-header"
                                    title="{{ __('torrent.completed') }}"
                                >
                                    <i class="fas fa-check-circle"></i>
                                </th>
                                <th class="similar-torrents__age-header">
                                    {{ __('torrent.age') }}
                                </th>
                            </tr>
                        </thead>
                        @foreach ($similarTorrents as $type => $torrents)
                            <tbody>
                                @foreach ($torrents as $torrent)
                                    <tr wire:key="torrent-{{ $torrent->id }}">
                                        @if ($loop->first)
                                            <th
                                                class="similar-torrents__type"
                                                scope="rowgroup"
                                                rowspan="{{ $loop->count }}"
                                            >
                                                {{ $type }}
                                            </th>
                                        @endif

                                        @if ($user->group->is_modo)
                                            <x-bulk-select.item
                                                class="similar-torrents__checkbox"
                                                :value="$torrent->id"
                                                :data-name="$torrent->name"
                                            />
                                        @endif

                                        @include('components.partials._torrent-group-row')
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                @elseif ($category->game_meta)
                    <table class="similar-torrents__torrents">
                        <thead>
                            <tr class="similar-torrents__headers">
                                <th class="similar-torrents__type-header">
                                    {{ __('torrent.type') }}
                                </th>
                                @if ($user->group->is_modo)
                                    <th
                                        class="similar-torrents__checkbox-header"
                                        title="{{ __('common.select') }}"
                                    >
                                        <input
                                            type="checkbox"
                                            x-bind="selectAll"
                                            style="vertical-align: middle"
                                        />
                                    </th>
                                @endif

                                <th class="similar-torrents__name-header">
                                    {{ __('torrent.name') }}
                                </th>
                                <th class="similar-torrents__actions-header" colspan="3">
                                    {{ __('common.actions') }}
                                </th>
                                <th class="similar-torrents__size-header">
                                    {{ __('torrent.size') }}
                                </th>
                                <th
                                    class="similar-torrents__seeders-header"
                                    title="{{ __('torrent.seeders') }}"
                                >
                                    <i class="fas fa-arrow-alt-circle-up"></i>
                                </th>
                                <th
                                    class="similar-torrents__leechers-header"
                                    title="{{ __('torrent.leechers') }}"
                                >
                                    <i class="fas fa-arrow-alt-circle-down"></i>
                                </th>
                                <th
                                    class="similar-torrents__completed-header"
                                    title="{{ __('torrent.completed') }}"
                                >
                                    <i class="fas fa-check-circle"></i>
                                </th>
                                <th class="similar-torrents__age-header">
                                    {{ __('torrent.age') }}
                                </th>
                            </tr>
                        </thead>
                        @foreach ($similarTorrents as $type => $torrents)
                            <tbody>
                                @foreach ($torrents as $torrent)
                                    <tr wire:key="torrent-{{ $torrent->id }}">
                                        @if ($loop->first)
                                            <th
                                                class="similar-torrents__type"
                                                scope="rowgroup"
                                                rowspan="{{ $loop->count }}"
                                            >
                                                {{ $type }}
                                            </th>
                                        @endif

                                        @if ($user->group->is_modo)
                                            <x-bulk-select.item
                                                class="similar-torrents__checkbox"
                                                :value="$torrent->id"
                                                :data-name="$torrent->name"
                                            />
                                        @endif

                                        @include('components.partials._torrent-group-row')
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                @endif
            </div>
        </section>
        <section class="panelV2">
            <header style="cursor: pointer" class="panel__header">
                <h2 class="panel__heading">
                    {{ __('request.requests') }}
                </h2>
                <div class="panel__actions">
                    <div class="panel__action">
                        <label class="form__button form__button--text">
                            Hide filled requests
                            <input
                                class="form__checkbox"
                                type="checkbox"
                                wire:model.live="hideFilledRequests"
                            />
                        </label>
                    </div>
                    <div class="panel__action">
                        <a
                            href="{{
                                route('requests.create', [
                                    'category_id' => $category->id,
                                    'title' => rawurlencode(
                                        $category->movie_meta
                                            ? ($work?->title ?? '') . ' ' . substr($work->release_date ?? '', 0, 4)
                                            : ($work?->name ?? '') . ' ' . substr($work->first_air_date ?? '', 0, 4)
                                    ),
                                    'imdb' => $work?->imdb_id ?? '',
                                    'tmdb_movie_id' => $category->movie_meta ? $tmdbId ?? '' : '',
                                    'tmdb_tv_id' => $category->tv_meta ? $tmdbId ?? '' : '',
                                    'tvdb' => $work->tvdb_id ?? '',
                                    'igdb' => $igdb ?? '',
                                ])
                            }}"
                            class="form__button form__button--text"
                        >
                            {{ __('request.add-request') }}
                        </a>
                    </div>
                </div>
            </header>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <tbody>
                        @forelse ($torrentRequests as $torrentRequest)
                            <tr>
                                <td>
                                    <a
                                        href="{{ route('requests.show', ['torrentRequest' => $torrentRequest]) }}"
                                    >
                                        {{ $torrentRequest->name }}
                                    </a>
                                </td>
                                <td>{{ $torrentRequest->category->name }}</td>
                                <td>{{ $torrentRequest->type->name ?? 'Any' }}</td>
                                <td>{{ $torrentRequest->resolution->name ?? 'Any' }}</td>
                                <td>
                                    <x-user-tag
                                        :user="$torrentRequest->user"
                                        :anon="$torrentRequest->anon"
                                    />
                                </td>
                                <td>{{ $torrentRequest->votes }}</td>
                                <td>{{ $torrentRequest->comments_count }}</td>
                                <td>{{ number_format($torrentRequest->bounty) }}</td>
                                <td>
                                    <time
                                        datetime="{{ $torrentRequest->created_at }}"
                                        title="{{ $torrentRequest->created_at }}"
                                    >
                                        {{ $torrentRequest->created_at->diffForHumans() }}
                                    </time>
                                </td>
                                <td>
                                    @switch(true)
                                        @case($torrentRequest->claim_exists && $torrentRequest->torrent_id === null)
                                            <i class="fas fa-circle text-blue"></i>
                                            {{ __('request.claimed') }}

                                            @break
                                        @case($torrentRequest->torrent_id !== null && $torrentRequest->approved_when === null)
                                            <i class="fas fa-circle text-purple"></i>
                                            {{ __('request.pending') }}

                                            @break
                                        @case($torrentRequest->torrent_id === null)
                                            <i class="fas fa-circle text-red"></i>
                                            {{ __('request.unfilled') }}

                                            @break
                                        @default
                                            <i class="fas fa-circle text-green"></i>
                                            {{ __('request.filled') }}

                                            @break
                                    @endswitch
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">{{ __('common.no-result') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @if ($collectionMovies?->isNotEmpty())
            <section class="panelV2">
                <header class="panel__header">
                    <h2 class="panel__heading">{{ __('mediahub.collection') }}</h2>
                    <div class="panel__actions" x-data="posterRow">
                        <div class="panel__action">
                            <button class="form__standard-icon-button" x-bind="scrollLeft">
                                <i class="{{ \config('other.font-awesome') }} fa-angle-left"></i>
                            </button>
                        </div>
                        <div class="panel__action">
                            <button class="form__standard-icon-button" x-bind="scrollRight">
                                <i class="{{ \config('other.font-awesome') }} fa-angle-right"></i>
                            </button>
                        </div>
                    </div>
                </header>
                <div class="panel__body collection__posters" x-ref="posters">
                    @foreach ($collectionMovies as $collectionMovie)
                        <x-movie.poster :movie="$collectionMovie" :categoryId="$category->id" />
                    @endforeach
                </div>
            </section>
        @endif

        <livewire:also-downloaded-works :work="$work->withoutRelations()" />

        @if ($playlistCategories->isNotEmpty())
            <section class="panelV2">
                <h2 class="panel__heading">{{ __('playlist.playlists') }}</h2>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead>
                            <th>{{ __('common.category') }}</th>
                            <th>{{ __('common.name') }}</th>
                            <th>{{ __('playlist.titles') }}</th>
                            <th>{{ __('common.author') }}</th>
                        </thead>
                        <tbody>
                            @foreach ($playlistCategories as $playlistCategory)
                                @foreach ($playlistCategory->playlists as $playlist)
                                    <tr>
                                        @if ($loop->first)
                                            <td rowspan="{{ $loop->count }}">
                                                {{ $playlist->playlistCategory->name }}
                                            </td>
                                        @endif

                                        <td>
                                            <a
                                                href="{{ route('playlists.show', ['playlist' => $playlist]) }}"
                                            >
                                                {{ $playlist->name }}
                                            </a>
                                        </td>
                                        <td>{{ $playlist->torrents_count }}</td>
                                        <td>
                                            <x-user-tag :user="$playlist->user" :anon="false" />
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>

@section('javascripts')
    @if ($user->group->is_modo)
        <script nonce="{{ HDVinnie\SecureHeaders\SecureHeaders::nonce('script') }}">
            window.addEventListener('swal:modal', (event) => {
                Swal.fire({
                    title: event.detail.message,
                    text: event.detail.text,
                    icon: event.detail.type,
                });
            });

            document.addEventListener('alpine:init', () => {
                Alpine.data('torrentDeletion', () => ({
                    confirmDeletion() {
                        const torrents = this.$wire.$el.querySelectorAll(
                            '[data-name]:has(:checked)',
                        );
                        const list = document.createElement('ul');
                        const body = document.createElement('div');

                        list.className = 'torrent-deletion__list';
                        body.className = 'torrent-deletion';
                        torrents.forEach((torrent) => {
                            const name = document.createElement('li');

                            name.textContent = torrent.dataset.name;
                            list.append(name);
                        });
                        body.append(
                            `If deleted, you will not be able to recover the following files (${torrents.length})!`,
                            list,
                        );

                        Swal.fire({
                            input: 'textarea',
                            inputLabel: 'Delete reason',
                            inputPlaceholder: 'Type your reason here...',
                            inputAttributes: {
                                'aria-label': 'Type your reason here',
                            },
                            inputValidator: (value) => {
                                if (!value) {
                                    return 'You need to write something!';
                                }
                            },
                            title: 'Are you sure?',
                            width: 'min(640px, 100%)',
                            html: body,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Yes, delete it!',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                this.$wire.deleteRecords(result.value);
                            }
                        });
                    },
                }));
            });
        </script>
    @endif
@endsection
