@props(['job'])
{{-- Status of a job as a coloured pill (office screens). Name and colour come from App\Support\JobStatus. --}}
@php $st = \App\Support\JobStatus::of($job); @endphp
<span {{ $attributes->merge(['class' => 'ui-tint st-pill ' . $st->class]) }}>{{ $st->label }}</span>
