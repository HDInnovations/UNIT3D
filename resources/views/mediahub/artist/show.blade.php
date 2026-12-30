@extends('layout.with-main-and-sidebar')

@section('breadcrumbs')
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.index') }}" class="breadcrumb__link">
            {{ __('mediahub.title') }}
        </a>
    </li>
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.artists.index') }}" class="breadcrumb__link">Artists</a>
    </li>
    <li class="breadcrumb--active">
        {{ $artist->name }}
    </li>
@endsection

@section('page', 'page__artist--show')

@section('main')
    @livewire('discogs-artist-releases', ['artist' => $artist])
@endsection

@section('sidebar')
    <section class="panelV2">
        <h2 class="panel__heading">{{ $artist->name }}</h2>

        @if ($artist->image)
            <img src="{{ $artist->image }}" alt="" style="max-width: 100%" />
        @else
            <div
                style="
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 300px;
                    background: #1a1a1a;
                "
            >
                <i
                    class="{{ config('other.font-awesome') }} fa-microphone"
                    style="font-size: 6rem; color: #555"
                ></i>
            </div>
        @endif
        <dl class="key-value">
            @if ($artist->realname)
                <div class="key-value__group">
                    <dt>Real Name</dt>
                    <dd>{{ $artist->realname }}</dd>
                </div>
            @endif

            @if ($artist->url)
                <div class="key-value__group">
                    <dt>Discogs</dt>
                    <dd><a href="{{ $artist->url }}" target="_blank">View on Discogs</a></dd>
                </div>
            @endif
        </dl>
        @if ($artist->profile)
            <div class="panel__body">{{ $artist->profile }}</div>
        @endif
    </section>
@endsection
