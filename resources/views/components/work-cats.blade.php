@props(['user', 'empty' => '—'])
{{-- Technician work categories as small pills: PPM · Breakdown · Repair --}}
@php $cats = $user ? $user->workCategories() : []; @endphp
@if ($cats)
    <span class="wc-pills">
        @foreach ($cats as $cat)
            <span class="wc-pill wc-{{ $cat }}">{{ \App\Models\User::WORK_CATEGORIES[$cat] }}</span>
        @endforeach
    </span>
@elseif ($user && $user->type === 'Technician')
    <span class="wc-pill wc-none" title="Edit the technician to set PPM / Breakdown / Repair">Not set</span>
@else
    <span class="text-muted">{{ $empty }}</span>
@endif
