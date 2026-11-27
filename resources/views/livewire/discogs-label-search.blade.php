<article class="sidebar2">
    <div>
        <section class="panelV2">
            <h2 class="panel__heading">Labels</h2>
            {{ $labels->links('partials.pagination') }}
            <div
                class="panel__body"
                style="
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                    gap: 2rem;
                "
            >
                @forelse ($labels as $label)
                    <figure style="display: flex; flex-direction: column; align-items: center">
                        <a href="{{ route('mediahub.labels.show', ['id' => $label->id]) }}">
                            @if ($label->image === null)
                                <div class="person--no-still">
                                    {{ $label->name[0] ?? '' }}{{ str($label->name)->explode(' ')->last()[0] ?? '' }}
                                </div>
                            @else
                                <img
                                    alt="{{ $label->name }}"
                                    src="{{ $label->image }}"
                                    class="person--still"
                                />
                            @endif
                        </a>
                        <figcaption>{{ $label->name }}</figcaption>
                    </figure>
                @empty
                    No labels.
                @endforelse
            </div>
            {{ $labels->links('partials.pagination') }}
        </section>
    </div>
    <aside>
        <section class="panelV2">
            <h2 class="panel__heading">{{ __('torrent.filters') }}</h2>
            <div class="panel__body">
                <form class="form" x-data x-on:submit.prevent>
                    <p class="form__group">
                        <input
                            id="name"
                            class="form__text"
                            placeholder=" "
                            type="search"
                            autocomplete="off"
                            wire:model.live.debounce.250ms="search"
                        />
                        <label class="form__label form__label--floating" for="name">
                            {{ __('torrent.search-by-name') }}
                        </label>
                    </p>
                    <p class="form__group">
                        <select
                            id="firstCharacter"
                            class="form__select"
                            wire:model.live="firstCharacter"
                            x-data="{ firstCharacter: '' }"
                            x-model="firstCharacter"
                            x-bind:class="firstCharacter === '' ? 'form__select--default' : ''"
                        >
                            <option hidden disabled selected value=""></option>
                            @foreach ($firstCharacters as $firstCharacter)
                                <option class="form__option" value="{{ $firstCharacter->alpha }}">
                                    {{ $firstCharacter->alpha }}
                                    ({{ $firstCharacter->count }})
                                </option>
                            @endforeach
                        </select>
                        <label for="firstCharacter" class="form__label form__label--floating">
                            Starts with
                        </label>
                    </p>
                </form>
            </div>
        </section>
    </aside>
</article>
