@extends('layout.with-main-and-sidebar')

@section('breadcrumbs')
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.index') }}" class="breadcrumb__link">
            {{ __('mediahub.title') }}
        </a>
    </li>
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.labels.index') }}" class="breadcrumb__link">Labels</a>
    </li>
    <li class="breadcrumb--active">
        {{ $label->name }}
    </li>
@endsection

@section('page', 'page__label--show')

@section('main')
    @livewire('discogs-label-releases', ['label' => $label])
@endsection

@section('sidebar')
    <section class="panelV2">
        <h2 class="panel__heading">{{ $label->name }}</h2>

        @if ($label->image)
            <img src="{{ $label->image }}" alt="" style="max-width: 100%" />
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
                    class="{{ config('other.font-awesome') }} fa-compact-disc"
                    style="font-size: 6rem; color: #555"
                ></i>
            </div>
        @endif
        <dl class="key-value">
            @if ($label->contact_info)
                <div class="key-value__group">
                    <dt>Contact</dt>
                    <dd>{{ $label->contact_info }}</dd>
                </div>
            @endif

            @if ($label->url)
                <div class="key-value__group">
                    <dt>Discogs</dt>
                    <dd><a href="{{ $label->url }}" target="_blank">View on Discogs</a></dd>
                </div>
            @endif
        </dl>
        @if ($label->profile)
            <div class="panel__body">{{ $label->profile }}</div>
        @endif
    </section>
@endsection
