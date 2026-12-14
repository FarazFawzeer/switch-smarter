{{--
    Team member form — shared by Add and Edit.
    $member: the User being edited (null when adding).
--}}
@php
    $isEdit = (bool) $member;
    $type = old('type', $member->type ?? '');
    $memberRouteIds = $isEdit ? $member->routes->pluck('id')->all() : [];
    $memberCats = $isEdit ? $member->workCategories() : [];
    $wcHelp = [
        'ppm' => 'Preventive maintenance on a fixed route',
        'breakdown' => 'Call-outs, no fixed route',
        'repair' => 'Repair jobs, no fixed route',
    ];
@endphp

<style>
    .tf-section { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--ss-muted, #8792a2); margin: 6px 0 12px; }
    .tf-req { color: #D64545; }
    .tf-cats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 575.98px) { .tf-cats { grid-template-columns: 1fr; } }
    .tf-cat { position: relative; border: 1px solid var(--ss-border, var(--ui-border)); border-radius: 12px; padding: 12px 14px 12px 42px; cursor: pointer; transition: border-color .15s, background-color .15s; margin: 0; }
    .tf-cat input { position: absolute; left: 14px; top: 14px; width: 18px; height: 18px; }
    .tf-cat strong { display: block; color: var(--ss-text, #16233b); font-size: 14px; }
    .tf-cat span { font-size: 12px; color: var(--ss-muted, #8792a2); }
    .tf-cat:has(input:checked) { border-color: var(--ss-primary); background: color-mix(in srgb, var(--ss-primary) 6%, transparent); }
    .tf-routes { border: 1px solid var(--ss-border, var(--ui-border)); border-radius: 12px; padding: 10px 14px; max-height: 240px; overflow: auto; }
    .tf-invalid-box { border-color: #D64545 !important; box-shadow: 0 0 0 3px rgba(214, 69, 69, .12); }
</style>

<form id="teamForm" action="{{ $isEdit ? route('admin.team.update', $member->id) : route('admin.team.store') }}" method="POST" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="tf-section">Personal details</div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="name" class="form-label">Full Name <span class="tf-req">*</span></label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $member->name ?? '') }}" placeholder="Ex: Kasun Perera" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="email" class="form-label">Email Address <span class="tf-req">*</span></label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $member->email ?? '') }}" placeholder="Ex: kasun@company.com" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="employee_id" class="form-label">Employee ID <span class="tf-req">*</span></label>
            <input type="text" id="employee_id" name="employee_id" class="form-control" value="{{ old('employee_id', $member->employee_id ?? '') }}" placeholder="Ex: EMP-0042" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="contact_no" class="form-label">Contact No <span class="text-muted">(optional)</span></label>
            <input type="text" id="contact_no" name="contact_no" class="form-control" value="{{ old('contact_no', $member->contact_no ?? '') }}" placeholder="Ex: 5512 3456">
        </div>
        @unless ($isEdit)
            <div class="col-md-6 mb-3">
                <label for="password" class="form-label">Password <span class="tf-req">*</span></label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Min 8, with upper, lower and a number" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="password_confirmation" class="form-label">Re-enter Password <span class="tf-req">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Re-enter password" required>
            </div>
        @endunless
        <div class="col-md-6 mb-3">
            <label for="image_path" class="form-label">Profile Image <span class="text-muted">({{ $isEdit ? 'leave blank to keep current' : 'optional' }})</span></label>
            <input type="file" id="image_path" name="image_path" class="form-control" accept="image/*">
            @if ($isEdit && $member->image_path)
                <div class="form-text">Current: <a href="{{ storage_asset($member->image_path) }}" target="_blank" rel="noopener">View photo</a></div>
            @endif
        </div>
    </div>

    <div class="tf-section mt-2">Role &amp; team</div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="type" class="form-label">Role <span class="tf-req">*</span></label>
            <select id="type" name="type" class="form-select" required>
                <option value="">Select role</option>
                @foreach (['Manager', 'Engineer', 'Supervisor', 'Technician'] as $role)
                    <option value="{{ $role }}" {{ $type === $role ? 'selected' : '' }}>{{ $role }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3" data-show="Supervisor">
            <label for="engineer_id" class="form-label">Reports to (Engineer) <span class="tf-req">*</span></label>
            <select id="engineer_id" name="engineer_id" class="form-select">
                <option value="">Select engineer</option>
                @foreach ($engineers as $engineer)
                    <option value="{{ $engineer->id }}" {{ (string) old('engineer_id', $member->engineer_id ?? '') === (string) $engineer->id ? 'selected' : '' }}>{{ $engineer->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3" data-show="Technician">
            <label for="supervisor_id" class="form-label">Reports to (Supervisor) <span class="tf-req">*</span></label>
            <select id="supervisor_id" name="supervisor_id" class="form-select">
                <option value="">Select supervisor</option>
                @foreach ($supervisors as $supervisor)
                    <option value="{{ $supervisor->id }}" {{ (string) old('supervisor_id', $member->supervisor_id ?? '') === (string) $supervisor->id ? 'selected' : '' }}>{{ $supervisor->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3" data-show="Technician">
            <label for="shift_id" class="form-label">Shift <span class="tf-req">*</span></label>
            <select id="shift_id" name="shift_id" class="form-select">
                <option value="">Select shift</option>
                @foreach ($shifts as $shift)
                    <option value="{{ $shift->id }}" {{ (string) old('shift_id', $member->shift_id ?? '') === (string) $shift->id ? 'selected' : '' }}>
                        {{ $shift->name }} ({{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }})
                    </option>
                @endforeach
            </select>
            <div class="form-text">Used to calculate overtime from the check-out time.</div>
        </div>
    </div>

    {{-- Technician work category (Rev 9): PPM needs a route, Breakdown / Repair do not --}}
    <div class="mb-3" data-show="Technician">
        <label class="form-label">Work Category <span class="tf-req">*</span> <span class="text-muted small">(tick one or more)</span></label>
        <div class="tf-cats" id="workCategoryBox">
            @foreach (\App\Models\User::WORK_CATEGORIES as $wcValue => $wcLabel)
                <label class="tf-cat">
                    <input class="form-check-input wc-check" type="checkbox" name="work_category[]" value="{{ $wcValue }}"
                        {{ in_array($wcValue, (array) old('work_category', $memberCats), true) ? 'checked' : '' }}>
                    <strong>{{ $wcLabel }}</strong>
                    <span>{{ $wcHelp[$wcValue] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Routes --}}
    <div class="mb-3" id="routesSection" data-show="Engineer,Supervisor,Technician">
        <label class="form-label mb-1">
            <span id="routesLabel">Routes</span> <span class="tf-req d-none" id="routeReq">*</span>
        </label>
        <div class="form-text mb-2" id="routesHelp"></div>
        @if ($routes->isNotEmpty())
            <div class="tf-routes mb-2" id="routesBox">
                @foreach ($routes as $route)
                    <div class="form-check">
                        <input class="form-check-input route-checkbox" type="checkbox" name="routes[]" value="{{ $route->id }}" id="route-{{ $route->id }}"
                            {{ in_array($route->id, (array) old('routes', $memberRouteIds)) ? 'checked' : '' }}>
                        <label class="form-check-label" for="route-{{ $route->id }}">
                            <strong>{{ $route->route_no }}</strong>
                            @if ($route->description)<span class="text-muted"> — {{ $route->description }}</span>@endif
                        </label>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="new_route_no" id="new_route_no" class="form-control" style="max-width: 220px;" placeholder="New route, e.g. R06">
            <span class="small text-muted">Only if the route is not in the list</span>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4">
        <a href="{{ $isEdit ? route('admin.team.show', $member->id) : route('admin.team.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" id="teamSubmit">{{ $isEdit ? 'Save changes' : 'Create team member' }}</button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('teamForm');
        const typeSelect = document.getElementById('type');
        const routeChecks = () => Array.from(document.querySelectorAll('.route-checkbox'));
        const wcChecks = () => Array.from(document.querySelectorAll('.wc-check'));
        const routesHelp = document.getElementById('routesHelp');
        const routeReq = document.getElementById('routeReq');
        const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

        function refresh(resetValues) {
            const type = typeSelect.value;
            document.querySelectorAll('[data-show]').forEach(el => {
                el.style.display = el.dataset.show.split(',').includes(type) ? '' : 'none';
            });
            if (resetValues) {
                if (type !== 'Supervisor') document.getElementById('engineer_id').value = '';
                if (type !== 'Technician') document.getElementById('supervisor_id').value = '';
            }

            const isTech = type === 'Technician';
            routeChecks().forEach(cb => {
                cb.type = isTech ? 'radio' : 'checkbox';
                if (resetValues) cb.checked = false;
            });

            const ppm = isTech && wcChecks().some(c => c.checked && c.value === 'ppm');
            routeReq.classList.toggle('d-none', !ppm);
            document.getElementById('routesLabel').textContent = isTech ? 'Route' : 'Routes';
            routesHelp.textContent = !isTech
                ? 'Select the routes this ' + type.toLowerCase() + ' covers.'
                : (ppm ? 'Required for PPM: the technician sees and works the PPM visits of this route.'
                       : 'Not needed for Breakdown / Repair only (no fixed route). Tick PPM to assign a route.');
        }

        typeSelect.addEventListener('change', () => refresh(true));
        wcChecks().forEach(c => c.addEventListener('change', () => refresh(false)));
        refresh(false);

        // ----- validation errors: highlight the fields and show a pop-up (not hidden at the top) -----
        const fieldBox = {
            routes: () => document.getElementById('routesBox') || document.getElementById('new_route_no'),
            work_category: () => document.getElementById('workCategoryBox'),
        };
        function clearErrors() {
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('.tf-invalid-box').forEach(el => el.classList.remove('tf-invalid-box'));
            form.querySelectorAll('.tf-err').forEach(el => el.remove());
        }
        function showErrors(errors) {
            let first = null, marked = 0;
            const loose = [];
            Object.entries(errors).forEach(([key, messages]) => {
                const base = key.split('.')[0];
                const el = fieldBox[base] ? fieldBox[base]() : form.querySelector(`[name="${base}"]`);
                if (!el || !el.getClientRects().length) { loose.push(messages[0]); return; }
                marked++;
                if (fieldBox[base]) el.classList.add('tf-invalid-box'); else el.classList.add('is-invalid');
                const note = document.createElement('div');
                note.className = 'invalid-feedback d-block tf-err';
                note.textContent = messages[0];
                el.insertAdjacentElement('afterend', note);
                first = first || el;
            });
            // marked fields speak for themselves; a pop-up only for anything without a field
            const go = () => { if (!first) return; first.scrollIntoView({ behavior: 'smooth', block: 'center' }); first.classList.remove('ss-shake'); void first.offsetWidth; first.classList.add('ss-shake'); };
            if (loose.length) { ssDialog.errors(loose).then(go); return; }
            go();
            if (marked > 1) ssDialog.toast('Please fix the ' + marked + ' highlighted fields.', 'error');
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            clearErrors();
            const btn = document.getElementById('teamSubmit');
            btn.disabled = true;

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value, 'Accept': 'application/json' }
            })
            .then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }))
            .then(({ data }) => {
                btn.disabled = false;
                if (data.success) {
                    ssDialog.done(data.message, data.redirect || @json(route('admin.team.index')));
                } else if (data.errors) {
                    showErrors(data.errors);
                } else {
                    ssDialog.alert({ type: 'error', title: 'Not saved', message: data.message || 'Something went wrong. Please try again.' });
                }
            })
            .catch(() => {
                btn.disabled = false;
                Swal.fire('No connection', 'Could not reach the server — please try again.', 'error');
            });
        });
    });
</script>
