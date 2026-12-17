@extends('layouts.technician', ['subtitle' => 'New activity', 'back' => route('technician.jobs.index')])

@section('content')
    @php
        $options = [
            ['type' => 'ppm',        'label' => 'Preventive Maintenance', 'desc' => 'Planned monthly PPM visit', 'icon' => 'calendar'],
            ['type' => 'casual_job', 'label' => 'Casual Job',             'desc' => 'Non-routine or paid service', 'icon' => 'briefcase'],
            ['type' => 'repair',     'label' => 'Repair',                 'desc' => 'Warranty or contract repair', 'icon' => 'wrench'],
            ['type' => 'breakdown',  'label' => 'Breakdown',              'desc' => 'Unplanned breakdown or emergency', 'icon' => 'alert'],
        ];
    @endphp

    <p class="ta-intro">What kind of work are you starting?</p>

    {{-- each kind of work has its own colour (see .ta-kind-* in tech-app.css) so it is recognised at a glance --}}
    <div class="ta-list ta-kinds">
        @foreach ($options as $opt)
            <a href="{{ route('technician.activities.search-form', $opt['type']) }}" class="ta-item ta-kind ta-kind-{{ $opt['type'] }}">
                <span class="ta-kind-icon"><x-ui-icon :name="$opt['icon']" stroke="2" /></span>
                <div class="ta-tl-main">
                    <div class="ta-tl-title">{{ $opt['label'] }}</div>
                    <div class="ta-tl-sub">{{ $opt['desc'] }}</div>
                </div>
                <span class="ta-kind-go"><x-ui-icon name="chevron-right" stroke="2.2" /></span>
            </a>
        @endforeach
    </div>

    <div class="ta-alert mt-3">
        <x-ui-icon name="clock" />
        <span>The date, time and your location are recorded automatically when you start.</span>
    </div>
@endsection
