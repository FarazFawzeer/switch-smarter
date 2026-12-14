@extends('layouts.technician', ['subtitle' => 'New activity', 'back' => route('technician.jobs.index')])

@section('content')
    @php
        $options = [
            ['type' => 'ppm',        'label' => 'Preventive Maintenance', 'desc' => 'Planned monthly PPM visit',        'color' => '#2E9E5B', 'icon' => 'calendar'],
            ['type' => 'casual_job', 'label' => 'Casual Job',             'desc' => 'Non-routine or paid service',      'color' => '#8E5BD6', 'icon' => 'briefcase'],
            ['type' => 'repair',     'label' => 'Repair',                 'desc' => 'Warranty or contract repair',      'color' => '#E08A00', 'icon' => 'wrench'],
            ['type' => 'breakdown',  'label' => 'Breakdown',              'desc' => 'Unplanned breakdown or emergency', 'color' => '#D64545', 'icon' => 'alert'],
        ];
    @endphp

    <p class="ta-intro">What kind of work are you starting?</p>

    <div class="ta-list">
        @foreach ($options as $opt)
            <a href="{{ route('technician.activities.search-form', $opt['type']) }}" class="ta-item">
                <span class="ta-option-icon" style="--c: {{ $opt['color'] }};"><x-ui-icon :name="$opt['icon']" /></span>
                <div class="ta-tl-main">
                    <div class="ta-tl-title">{{ $opt['label'] }}</div>
                    <div class="ta-tl-sub">{{ $opt['desc'] }}</div>
                </div>
                <span class="ta-item-chev"><x-ui-icon name="chevron-right" /></span>
            </a>
        @endforeach
    </div>

    <div class="ta-alert mt-3">
        <x-ui-icon name="clock" />
        <span>The date, time and your location are recorded automatically when you start.</span>
    </div>
@endsection
