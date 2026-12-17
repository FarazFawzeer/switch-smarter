@props([
    'title',            // the page name
    'parent' => null,   // section it belongs to, shown small above the name
    'sub' => null,      // one line under the name
    'export' => false,  // true = the list as on screen (same filters), or a link of its own
])
{{-- Page header: where you are + the page's tools (the slot) on the right. The same on every screen. --}}
<div class="page-title-box">
    <div class="ss-head-main">
        @if ($parent && trim($parent) !== trim($title))
            <div class="ss-crumb">{{ $parent }}</div>
        @endif
        <h4 class="mb-0">{{ $title }}</h4>
        @if ($sub)<p class="ss-head-sub">{{ $sub }}</p>@endif
    </div>
    <div class="ss-head-tools">
        {{ $slot }}
        @if ($export)
            <a href="{{ $export === true ? request()->fullUrlWithQuery(['export' => 'xlsx', 'page' => null]) : $export }}" class="btn btn-sm ss-export-btn"
                title="Download this list (with the current filters) as an Excel file">
                <x-ui-icon name="download" size="15" stroke="2.2" /> Export
            </a>
        @endif
        {{ $action ?? '' }}
    </div>
</div>
