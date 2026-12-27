<div class="panelV2" x-data="toggle">
    <h2 class="panel__heading" style="cursor: pointer" x-on:click="toggle">
        <i class="{{ config('other.font-awesome') }} fa-clipboard-list"></i>
        Reports
        <i
            class="{{ config('other.font-awesome') }} fa-plus-circle fa-pull-right"
            x-show="isToggledOff"
        ></i>
        <i
            class="{{ config('other.font-awesome') }} fa-minus-circle fa-pull-right"
            x-show="isToggledOn"
            x-cloak
        ></i>
    </h2>
    <div class="data-table-wrapper" x-show="isToggledOn" x-cloak>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('common.title') }}</th>
                    <th>Reported</th>
                    <th>
                        {{ __('common.reporter') }}
                    </th>
                    <th>
                        {{ __('ticket.assigned-staff') }}
                    </th>
                    <th>
                        {{ __('common.created_at') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($torrent->reports as $report)
                    <tr>
                        <td>
                            <a href="{{ route('reports.show', ['report' => $report]) }}">
                                {{ $report->title }}
                            </a>
                        </td>
                        <td>
                            @if ($report->reported !== null)
                                <x-user-tag :anon="false" :user="$report->reported" />
                            @endif
                        </td>
                        <td>
                            <x-user-tag :anon="false" :user="$report->reporter" />
                        </td>
                        <td>
                            @if ($report->staff)
                                <x-user-tag :anon="false" :user="$report->staff" />
                            @else
                                Unassigned
                            @endif
                        </td>
                        <td>
                            <time
                                datetime="{{ $report->created_at }}"
                                title="{{ $report->created_at }}"
                            >
                                {{ $report->created_at->toDayDateTimeString() }}
                            </time>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">No reports</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
