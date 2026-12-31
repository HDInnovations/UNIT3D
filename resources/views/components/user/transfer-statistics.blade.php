@props([
    'title',
    'stats',
])

<section {{ $attributes->class('panelV2') }}>
    <h2 class="panel__heading">{{ $title }}</h2>
    <dl class="key-value">
        <div class="key-value__group">
            <dt>{{ __('torrent.torrents') }}</dt>
            <dd>{{ $stats->torrents ?? 0 }}</dd>
        </div>
        <div class="key-value__group">
            <dt>{{ __('user.total-download') }}</dt>
            <dd>{{ App\Helpers\StringHelper::formatBytes($stats->download ?? 0, 2) }}</dd>
        </div>
        <div class="key-value__group">
            <dt>{{ __('user.total-download') }} ({{ __('user.credited-download') }})</dt>
            <dd>{{ App\Helpers\StringHelper::formatBytes($stats->credited_download ?? 0, 2) }}</dd>
        </div>
        <div class="key-value__group">
            <dt>{{ __('user.total-upload') }}</dt>
            <dd>{{ App\Helpers\StringHelper::formatBytes($stats->upload ?? 0, 2) }}</dd>
        </div>
        <div class="key-value__group">
            <dt>{{ __('user.total-upload') }} ({{ __('user.credited-upload') }})</dt>
            <dd>{{ App\Helpers\StringHelper::formatBytes($stats->credited_upload ?? 0, 2) }}</dd>
        </div>
        <div class="key-value__group">
            <dt>{{ __('user.avg-seedtime') }}</dt>
            <dd>{{ App\Helpers\StringHelper::timeElapsed($stats->avg_seedtime ?? 0) }}</dd>
        </div>
    </dl>
</section>
