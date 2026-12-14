@extends('layouts.technician', ['subtitle' => ['ppm' => 'Preventive Maintenance', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'][$type] ?? 'Select unit', 'back' => route('technician.activities.select')])

@section('content')
    @php
        $colorMap = ['ppm' => '#2E9E5B', 'casual_job' => '#8E5BD6', 'repair' => '#E08A00', 'breakdown' => '#D64545'];
        $labelMap = ['ppm' => 'Preventive Maintenance', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'];
        $iconMap = ['ppm' => 'calendar', 'casual_job' => 'briefcase', 'repair' => 'wrench', 'breakdown' => 'alert'];
        $acceptsJobNo = in_array($type, ['breakdown', 'repair'], true);
    @endphp

    <p class="ta-intro">Find the unit to {{ $type === 'ppm' ? 'open its visit' : 'start or continue the job' }}.</p>

    <div class="ta-search">
        <x-ui-icon name="search" />
        <input type="search" id="unitSearchInput" autocomplete="off" inputmode="search" autofocus
            placeholder="{{ $acceptsJobNo ? 'Unit ID, unit no. or job no.' : 'Unit ID or unit no.' }}">
    </div>
    <p class="ta-hint">
        @if ($type === 'ppm')
            Shows this month's visit for each of your units, plus units with no PPM scheduled this month.
        @elseif ($type === 'casual_job')
            Shows casual jobs assigned to you, and open casual jobs you can join.
        @else
            Any unit can be reported, scheduled or not. Type a job number (e.g. BD-2026-00003) to reopen an existing job or a saved draft.
        @endif
    </p>

    <div id="unitResults">
        <div class="ta-state">
            <x-ui-icon name="search" />
            Start typing to search.
        </div>
    </div>

    @push('scripts')
    <script>
        const unitSearchInput = document.getElementById('unitSearchInput');
        const unitResults = document.getElementById('unitResults');
        const icons = {
            existing: `@include('technician.activities._svg', ['name' => 'clipboard'])`,
            unit: `@include('technician.activities._svg', ['name' => 'layers'])`,
            chev: `@include('technician.activities._svg', ['name' => 'chevron-right'])`,
            search: `@include('technician.activities._svg', ['name' => 'search', 'size' => 28])`,
        };
        let searchTimeout, requestId = 0;

        function showState(html) { unitResults.innerHTML = `<div class="ta-state">${html}</div>`; }
        function showError(message) { unitResults.innerHTML = `<div class="ta-alert is-danger"><span>${message}</span></div>`; }

        // Turn a failed response into a message the technician understands (instead of showing nothing)
        async function readJson(response) {
            if (response.status === 401 || response.status === 419) throw new Error('Your session has expired. Please log in again.');
            if (response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) {
                throw new Error('Your session has expired. Please log in again.');
            }
            const data = await response.json();
            if (!response.ok && !data.errors) throw new Error(data.message || 'Something went wrong. Please try again.');
            return data;
        }

        function render(results) {
            if (!results.length) {
                showState(`${icons.search}<strong>No matching units</strong>Check the unit ID. You can type part of it, e.g. the last digits.`);
                return;
            }
            unitResults.innerHTML = '';
            const list = document.createElement('div');
            list.className = 'ta-list';
            unitResults.appendChild(list);
            results.forEach(item => {
                const card = document.createElement('div');
                card.className = 'ta-item' + (item.mode === 'info' ? ' is-static' : '');
                const noteClass = /JOIN/.test(item.note || '') ? '' : (item.mode === 'info' || /SHUT DOWN|contract/.test(item.note || '') ? 'is-warn' : 'is-ok');

                card.innerHTML = `
                    <span class="ta-tl-icon ${item.mode === 'existing' ? 'is-accent' : ''}">${item.mode === 'existing' ? icons.existing : icons.unit}</span>
                    <div class="ta-tl-main">
                        <div class="ta-tl-title"></div>
                        <div class="ta-tl-sub"></div>
                        ${item.note ? '<div class="ta-note ' + noteClass + '"></div>' : ''}
                    </div>
                    ${item.mode === 'info' ? '' : '<span class="ta-item-chev">' + icons.chev + '</span>'}`;
                card.querySelector('.ta-tl-title').textContent = item.unit_id;
                card.querySelector('.ta-tl-sub').textContent = item.project;
                if (item.note) card.querySelector('.ta-note').textContent = item.note;

                if (item.mode === 'info') { card.style.opacity = '.8'; }
                card.addEventListener('click', () => {
                    if (item.mode === 'info') return; // another route's unit: shown for information only
                    item.mode === 'existing' ? (window.location.href = item.url) : createActivity(item.unit_id_pk, card);
                });
                list.appendChild(card);
            });
        }

        unitSearchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const value = this.value.trim();
            if (value === '') { showState(`${icons.search}Start typing to search.`); return; }

            searchTimeout = setTimeout(() => {
                const myRequest = ++requestId;
                showState('<div class="ta-spinner"></div>Searching…');

                fetch(`{{ route('technician.activities.search-unit', $type) }}?unit_search=${encodeURIComponent(value)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(readJson)
                    .then(data => { if (myRequest === requestId) render(data.results || []); })
                    .catch(err => { if (myRequest === requestId) showError(err.message || 'Could not search. Check your connection and try again.'); });
            }, 350);
        });

        function createActivity(unitId, card) {
            card.style.opacity = '.6';
            card.style.pointerEvents = 'none';

            fetch("{{ route('technician.activities.create', $type) }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ elevator_unit_id: unitId })
                })
                .then(readJson)
                .then(data => {
                    if (data.success) { window.location.href = data.redirect; return; }
                    const msg = Object.values(data.errors || {}).flat().join(' ') || 'Could not open the job. Please try again.';
                    // Rev 9: an activity is still open → offer to go straight to it
                    if (data.open_url) {
                        card.style.opacity = ''; card.style.pointerEvents = '';
                        ssDialog.confirm({ type: 'warning', title: 'Another activity is still open', message: msg,
                            confirmText: 'Open that activity', cancelText: 'Stay here' })
                            .then(go => { if (go) window.location.href = data.open_url; });
                        return;
                    }
                    throw new Error(msg);
                })
                .catch(err => {
                    card.style.opacity = '';
                    card.style.pointerEvents = '';
                    ssDialog.errors(err.message);
                });
        }
    </script>
    @endpush
@endsection
