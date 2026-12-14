@extends('layouts.technician', ['subtitle' => 'Find unit', 'back' => route('technician.jobs.index')])

@section('content')
    <p class="ta-intro">Type the unit ID printed in the lift to jump straight to its job.</p>

    <div class="ta-search">
        <x-ui-icon name="search" />
        <input type="search" id="findUnitInput" autocomplete="off" inputmode="search" placeholder="Unit ID" autofocus>
    </div>

    <div id="findResultsContainer">
        <div class="ta-state">
            <x-ui-icon name="search" />
            Start typing to find your job.
        </div>
    </div>

    @push('scripts')
    <script>
        const findInput = document.getElementById('findUnitInput');
        const resultsContainer = document.getElementById('findResultsContainer');
        let searchTimeout;

        function renderEmptyState(message) {
            resultsContainer.innerHTML = `
                <div class="ta-state">
                    <x-ui-icon name="search" />
                    ${message}
                </div>`;
        }

        function renderResults(results) {
            if (results.length === 0) {
                renderEmptyState('No matching job found for this unit this month.');
                return;
            }

            const statusMap = {
                completed: ['done', 'Done'],
                in_progress: ['ongoing', 'Ongoing'],
                on_hold: ['hold', 'Saved'],
                pending: ['todo', 'To do'],
            };
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            let html = '<div class="ta-list">';
            results.forEach(job => {
                const [cls, label] = statusMap[job.status] || ['hold', job.status];
                html += `
                    <a href="${esc(job.url)}" class="ta-item">
                        <span class="ta-tl-icon"><x-ui-icon name="layers" /></span>
                        <div class="ta-tl-main">
                            <div class="ta-tl-title">${esc(job.unit_id)}</div>
                            <div class="ta-tl-sub">${esc(job.project)}</div>
                        </div>
                        <span class="ta-tag is-${cls}">${esc(label)}</span>
                    </a>`;
            });
            resultsContainer.innerHTML = html + '</div>';

            // If there's exactly one match, jump straight to the job start/complete form automatically
            if (results.length === 1) {
                window.location.href = results[0].url;
            }
        }

        findInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const value = this.value.trim();

            if (value === '') {
                renderEmptyState('Start typing to find your job');
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch(`{{ route('technician.jobs.search-unit') }}?unit_search=${encodeURIComponent(value)}`)
                    .then(response => response.json())
                    .then(data => renderResults(data.results))
                    .catch(() => renderEmptyState('Something went wrong. Please try again.'));
            }, 400);
        });
    </script>
    @endpush
@endsection