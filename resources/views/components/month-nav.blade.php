@props(['route', 'month', 'year', 'months', 'years'])
{{-- Month picker for list pages: step back / forward, or choose the month and year. --}}
@php
    $current = \Illuminate\Support\Carbon::create((int) $year, (int) $month, 1);
    $yearList = collect($years);
    $link = fn ($date) => $yearList->contains($date->year) ? route($route, ['month' => $date->month, 'year' => $date->year]) : null;
    $prev = $link($current->copy()->subMonth());
    $next = $link($current->copy()->addMonth());
@endphp
<form method="GET" action="{{ route($route) }}" id="monthForm" class="ss-month">
    <a class="ss-month-step {{ $prev ? '' : 'disabled' }}" @if ($prev) href="{{ $prev }}" @endif aria-label="Previous month" title="Previous month"><x-ui-icon name="chevron-left" size="16" stroke="2.2" /></a>
    <select name="month" class="filter-auto" aria-label="Month">
        @foreach ($months as $num => $name)
            <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
        @endforeach
    </select>
    <select name="year" class="filter-auto" aria-label="Year">
        @foreach ($yearList as $y)
            <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
        @endforeach
    </select>
    <a class="ss-month-step {{ $next ? '' : 'disabled' }}" @if ($next) href="{{ $next }}" @endif aria-label="Next month" title="Next month"><x-ui-icon name="chevron-right" size="16" stroke="2.2" /></a>
</form>
