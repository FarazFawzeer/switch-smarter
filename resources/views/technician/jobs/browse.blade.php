@extends('layouts.technician', ['subtitle' => 'Jobs'])

@section('content')
    @php
        $tabs = [
            ''            => ['All', $statusCounts->sum()],
            'pending'     => ['To do', $statusCounts['pending'] ?? 0],
            'in_progress' => ['Ongoing', $statusCounts['in_progress'] ?? 0],
            'on_hold'     => ['Saved', $statusCounts['on_hold'] ?? 0],
            'completed'   => ['Done', $statusCounts['completed'] ?? 0],
        ];
    @endphp

    <style>
        #jobListContainer { min-height: 200px; transition: opacity .15s ease; }
        #jobListContainer.loading { opacity: .45; pointer-events: none; }
    </style>

    <p class="ta-intro">Your jobs for {{ now()->format('F') }}.</p>

    <div class="ta-chips" id="statusTabs">
        @foreach ($tabs as $value => [$label, $count])
            <button type="button" class="ta-chip {{ $status === $value ? 'active' : '' }}" data-status="{{ $value }}">
                {{ $label }} <b>{{ $count }}</b>
            </button>
        @endforeach
    </div>

    <div class="ta-search">
        <x-ui-icon name="search" />
        <input type="search" id="unitSearchInput" autocomplete="off" placeholder="Unit ID or job no.">
    </div>

    <div id="jobListContainer"></div>

    @push('scripts')
    <script>
        const container = document.getElementById('jobListContainer');
        const searchInput = document.getElementById('unitSearchInput');
        let currentStatus = @json($status);
        let searchTimeout;

        function loadJobs(page = 1) {
            container.classList.add('loading');
            const params = new URLSearchParams({ unit_search: searchInput.value, status: currentStatus, page: page });

            fetch(`{{ route('technician.jobs.list') }}?${params.toString()}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => {
                    if (r.status === 401 || r.status === 419 || r.redirected) throw new Error('Your session has expired. Please log in again.');
                    if (!r.ok) throw new Error('Could not load your jobs. Please try again.');
                    return r.text();
                })
                .then(html => {
                    container.innerHTML = html;
                    container.classList.remove('loading');
                    attachPaginationHandlers();
                })
                .catch(err => {
                    container.classList.remove('loading');
                    container.innerHTML = '<div class="ta-alert is-danger"><span></span></div>';
                    container.querySelector('span').textContent = err instanceof TypeError ? 'No connection. Check your signal and try again.' : err.message;
                });
        }

        function attachPaginationHandlers() {
            container.querySelectorAll('.pagination a').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    loadJobs(url.searchParams.get('page') || 1);
                    window.scrollTo({ top: container.offsetTop - 20, behavior: 'smooth' });
                });
            });
        }

        document.querySelectorAll(".ta-chip").forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll(".ta-chip").forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentStatus = this.dataset.status;

                // keep the selected tab in the address bar, so Back returns to it
                const url = new URL(window.location);
                currentStatus ? url.searchParams.set('status', currentStatus) : url.searchParams.delete('status');
                history.replaceState(null, '', url);

                loadJobs(1);
            });
        });

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => loadJobs(1), 500);
        });

        loadJobs(1);
    </script>
    @endpush
@endsection
