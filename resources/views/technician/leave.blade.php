@extends('layouts.technician', ['subtitle' => 'Leave requests', 'back' => route('technician.profile')])

@section('content')
    @php
        $statusStyle = [
            'pending'   => ['Awaiting approval', 'todo'],
            'approved'  => ['Approved', 'done'],
            'rejected'  => ['Rejected', 'late'],
            'cancelled' => ['Cancelled', 'hold'],
        ];
    @endphp

    <p class="ta-intro">Requests go to {{ $supervisor ? $supervisor->name : 'your supervisor' }} for approval.</p>

    <div class="ta-card">
        <div class="ta-card-head"><h3>New request</h3></div>
        <div id="leaveMessage"></div>
        <form id="leaveForm" class="ta-form">
            <div class="ta-field">
                <label class="ta-label" for="lvType">Leave type</label>
                <select name="leave_type" id="lvType" class="form-select" required>
                    @foreach (\App\Models\LeaveRequest::TYPES as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ta-row2 ta-field">
                <div>
                    <label class="ta-label" for="lvFrom">From</label>
                    <input type="date" name="start_date" id="lvFrom" class="form-control" required value="{{ now()->toDateString() }}" min="{{ now()->subDays(30)->toDateString() }}" max="{{ now()->addYear()->toDateString() }}">
                </div>
                <div>
                    <label class="ta-label" for="lvTo">To</label>
                    <input type="date" name="end_date" id="lvTo" class="form-control" required value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" max="{{ now()->addYear()->toDateString() }}">
                </div>
            </div>
            <div class="ta-field">
                <label class="ta-label" for="lvReason">Reason</label>
                <textarea name="reason" id="lvReason" class="form-control" rows="3" maxlength="1000" required placeholder="Why do you need leave?" data-error-message="Tell your supervisor why you need leave."></textarea>
            </div>
            <button type="submit" class="ta-btn" id="lvSubmit">Send request</button>
        </form>
    </div>

    <div class="ta-section mt-4"><h2>My requests</h2></div>
    @if ($requests->isEmpty())
        <div class="ta-empty">
            <div class="ta-empty-icon"><x-ui-icon name="file-text" /></div>
            <strong>No requests yet</strong>
            <p>Requests you send will appear here.</p>
        </div>
    @else
        <div class="ta-list">
            @foreach ($requests as $leave)
                @php [$label, $tag] = $statusStyle[$leave->status] ?? [ucfirst($leave->status), 'hold']; @endphp
                <div class="ta-item is-static" style="align-items: flex-start;">
                    <div class="ta-tl-main">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="ta-tl-title">{{ $leave->leave_type }}</div>
                            <span class="ta-tag is-{{ $tag }}">{{ $label }}</span>
                        </div>
                        <div class="ta-tl-sub">
                            {{ $leave->start_date->format('j M') }}{{ $leave->days > 1 ? ' – ' . $leave->end_date->format('j M Y') : ' ' . $leave->start_date->format('Y') }}
                            · {{ $leave->days }} day{{ $leave->days > 1 ? 's' : '' }}
                        </div>
                        <p class="mb-0 mt-2" style="font-size: 13.5px; color: var(--ui-text-2); line-height: 1.5;">{{ $leave->reason }}</p>
                        @if ($leave->review_note || $leave->reviewer)
                            <div class="ta-alert mt-2 mb-0" style="padding: 9px 12px;">
                                <span><strong>{{ $leave->reviewer ? $leave->reviewer->name : 'Supervisor' }}:</strong> {{ $leave->review_note ?: ucfirst($leave->status) }}</span>
                            </div>
                        @endif
                        @if ($leave->status === 'pending')
                            <button type="button" class="ta-link-btn is-danger mt-2 cancel-leave-btn"
                                data-url="{{ route('technician.leave.cancel', $leave->id) }}">Cancel request</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @push('scripts')
    <script>
        const lvForm = document.getElementById('leaveForm');
        const lvFrom = document.getElementById('lvFrom'), lvTo = document.getElementById('lvTo');
        // "To" can't be before "From": the calendar greys those days out, and a typed one is caught inline
        lvFrom.addEventListener('change', () => {
            lvTo.min = lvFrom.value;
            if (lvTo.value && lvFrom.value && lvTo.value < lvFrom.value) lvTo.value = lvFrom.value;
        });
        lvTo.dataset.errorMessage = 'Must be on or after the start date.';

        // fetch → always a clear message, even when the session expired or the server sent no JSON
        async function sendJson(url, body) {
            let r;
            try {
                r = await fetch(url, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            } catch (e) { throw { message: 'No internet connection right now. Check your signal and try again.' }; }
            if (r.status === 401 || r.status === 419) throw { message: 'Your session has expired. Please log in again.' };
            let data = null;
            try { data = await r.json(); } catch (e) { /* not JSON */ }
            if (!data) throw { message: 'The server did not respond properly (error ' + r.status + '). Please try again.' };
            if (!r.ok || data.success === false) throw { message: data.message || 'Something went wrong. Please try again.', errors: data.errors || null };
            return data;
        }

        lvForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('lvSubmit');
            if (btn.disabled) return;
            btn.disabled = true; btn.textContent = 'Sending...';
            try {
                const data = await sendJson("{{ route('technician.leave.store') }}", new FormData(this));
                ssDialog.done(data.message || 'Leave request sent.', 'reload');
            } catch (err) {
                btn.disabled = false; btn.textContent = 'Send request';
                // problems with a field are shown on that field; a pop-up only for anything else
                if (err.errors && typeof err.errors === 'object' && !Array.isArray(err.errors)) {
                    const loose = []; let first = null;
                    Object.entries(err.errors).forEach(([key, msgs]) => {
                        const msg = Array.isArray(msgs) ? msgs[0] : msgs;
                        const field = this.querySelector('[name="' + key + '"]');
                        if (field && window.ssMarkField) { ssMarkField(field, msg); first = first || field; } else loose.push(msg);
                    });
                    if (first) {
                        first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        first.classList.remove('ss-shake'); void first.offsetWidth; first.classList.add('ss-shake');
                        if (navigator.vibrate && (!navigator.userActivation || navigator.userActivation.hasBeenActive)) { try { navigator.vibrate(18); } catch (x) {} }
                    }
                    if (loose.length) ssDialog.errors(loose);
                } else ssDialog.errors(err.message);
            }
        });

        document.querySelectorAll('.cancel-leave-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                if (!await ssDialog.confirm({ title: 'Cancel this leave request?', message: 'Your supervisor will no longer see it.', confirmText: 'Cancel request', cancelText: 'Keep it', danger: true })) return;
                this.disabled = true;
                try {
                    const data = await sendJson(this.dataset.url, null);
                    ssDialog.done(data.message || 'Leave request cancelled.', 'reload');
                } catch (err) {
                    this.disabled = false;
                    ssDialog.errors(err.errors || err.message);
                }
            });
        });
    </script>
    @endpush
@endsection
