@props(['job', 'small' => true])
{{-- Rev 9: move a job recorded on the wrong unit to the correct one (engineer / supervisor of the technician, or an admin). --}}
@php
    $main = $job->parent_job_id ? $job->parent : $job;
    $showBtn = $main && $main->elevator_unit_id && auth()->check()
        && \App\Http\Controllers\Admin\JobCompletionController::canComplete(auth()->user(), $main->technician);
@endphp
@if ($showBtn)
    <button type="button" {{ $attributes->merge(['class' => 'btn ' . ($small ? 'btn-sm ' : '') . 'btn-outline-secondary change-unit-btn']) }}
        data-url="{{ route('admin.jobs.change-unit', $main->id) }}"
        data-search="{{ route('admin.jobs.unit-options', $main->id) }}"
        data-current="{{ optional($main->unit)->identification_no }} — {{ optional($main->contract)->project_name }}"
        title="The technician picked the wrong unit? Move this work to the correct unit">
        <x-ui-icon name="pen" size="13" /> Unit
    </button>
@endif
