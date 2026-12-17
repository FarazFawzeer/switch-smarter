@props(['items'])
{{--
    One strip of figures above a list, used on every screen.
    Each item: label, value, icon, tone (green|red|amber|blue|violet|accent|muted), and optionally
    status (pending|in_progress|on_hold|completed|overdue|none: colours the figure and adds it to the bar on top),
    unit (currency, shown beside the label), note (line below), bar (0-100), url (click = filter / open), active, title.
--}}
@php
    // figures that are job statuses also draw one bar on top: how the work is split at a glance
    $shares = collect($items)->filter(fn ($i) => isset($i['status']))
        ->map(fn ($i) => [\App\Support\JobStatus::of($i['status'])->class, (int) preg_replace('/\D/', '', $i['value']), $i['label']])
        ->filter(fn ($i) => $i[1] > 0);
@endphp
<div class="ss-stats" data-count="{{ count($items) }}">
    @if ($shares->isNotEmpty())
        <div class="st-bar" aria-hidden="true">@foreach ($shares as [$class, $count, $name])<i class="{{ $class }}" style="flex: {{ $count }} 1 0;" title="{{ $name }}: {{ $count }}"></i>@endforeach</div>
    @endif
    <div class="ss-stats-grid">
        @foreach ($items as $item)
            @php
                $url = $item['url'] ?? null;
                $active = ! empty($item['active']);
                $tip = $active ? 'Showing only these. Click to show all' : ($item['title'] ?? 'Show only: ' . $item['label']);
                $tag = $url ? 'a' : 'div';
                $stClass = isset($item['status']) ? \App\Support\JobStatus::of($item['status'])->class . ' is-status' . ((int) $item['value'] ? '' : ' is-zero') : '';
            @endphp
            <{{ $tag }} class="ss-stat tone-{{ $item['tone'] ?? 'muted' }} {{ $stClass }} {{ $active ? 'is-active' : '' }}"
                @if ($url) href="{{ $url }}" title="{{ $tip }}" @endif @if ($active) aria-current="true" @endif>
                <span class="ss-stat-label"><x-ui-icon :name="$item['icon']" size="16" /> <span>{{ $item['label'] }}</span>@if (! empty($item['unit']))<small>{{ $item['unit'] }}</small>@endif</span>
                <span class="ss-stat-value {{ strlen($item['value']) > 11 ? 'is-longer' : (strlen($item['value']) > 8 ? 'is-long' : '') }}">{{ $item['value'] }}</span>
                @if (isset($item['bar']))
                    <span class="ss-stat-bar"><i style="width: {{ max(0, min(100, $item['bar'])) }}%"></i></span>
                @elseif (! empty($item['note']))
                    <span class="ss-stat-note">{{ $item['note'] }}</span>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>
</div>
