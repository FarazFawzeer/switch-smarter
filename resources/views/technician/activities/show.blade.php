@extends('layouts.technician', ['subtitle' => ['ppm' => 'Preventive Maintenance', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'][$job->job_type] ?? 'Activity', 'back' => route('technician.jobs.index')])

@section('content')
    @php
        $labelMap = ['ppm' => 'Preventive Maintenance', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'];
        $iconMap = ['ppm' => 'calendar', 'casual_job' => 'briefcase', 'repair' => 'wrench', 'breakdown' => 'alert'];
        $label = $labelMap[$job->job_type];
        // a teammate's PPM visit I haven't joined yet → I still need my own Start (photo + GPS)
        $joining = $job->isJoinableBy(auth()->id());
        $unitText = (optional($job->unit)->identification_no ?? '—') . (optional($job->unit)->unit_number ? ' · ' . $job->unit->unit_number : '');
        // a visit in hand counts as in progress for this technician, whatever the day
        $st = \App\Support\JobStatus::of($joining ? 'pending' : ($job->status === 'pending' && $job->check_in_time ? 'in_progress' : $job));
    @endphp

    <style>
        /* activity screen — built on the shared technician components (public/css/tech-app.css) */
        .act-start {
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; text-align: center; cursor: pointer;
            padding: 34px 20px; border-radius: var(--ta-r); border: 1.5px dashed var(--ui-border-strong); background: var(--ui-raised); margin: 0;
            transition: transform .14s var(--ta-ease);
        }
        .act-start:active { transform: scale(.985); }
        .act-start-icon { width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            background: var(--ta-graphite); color: #fff; box-shadow: 0 14px 26px -16px rgba(17, 18, 22, .8); }
        .act-start-icon .ui-icon { width: 26px; height: 26px; }
        .act-start strong { font-size: 16px; font-weight: 600; color: var(--ui-text); letter-spacing: -.01em; }
        .act-start small { font-size: 12.5px; color: var(--ui-muted); max-width: 260px; line-height: 1.45; }

        .location-box { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; margin-top: 12px; border-radius: var(--ta-r-sm);
            background: var(--ui-raised); border: 1px solid var(--ui-border); font-size: 12.5px; line-height: 1.45; color: var(--ui-text-2); }
        .location-box .ui-icon { width: 16px; height: 16px; flex: none; margin-top: 1px; color: var(--ui-text); }
        .location-box b { display: block; font-weight: 600; color: var(--ui-text); font-size: 12px; margin-bottom: 1px; }

        .status-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 4px; border-radius: 16px; background: var(--ui-raised); border: 1px solid var(--ui-border); }
        .status-choice label { display: flex; align-items: center; justify-content: center; gap: 7px; height: 44px; margin: 0; border-radius: 12px; cursor: pointer;
            font-size: 14px; font-weight: 600; color: var(--ui-muted); transition: background-color .18s ease, color .18s ease, box-shadow .18s ease; }
        .status-choice input { display: none; }
        .status-choice label:has(input:checked) { background: var(--ui-surface); box-shadow: 0 1px 2px rgba(0,0,0,.08), 0 0 0 1px var(--ui-border); }
        .status-choice label:has(input[value="working"]:checked) { color: var(--ui-green); }
        .status-choice label:has(input[value="shutdown"]:checked) { color: #C23B3B; }

        .parts-row { display: flex; gap: 8px; margin-bottom: 8px; }
        .parts-row .form-control { flex: 1 1 auto; }
        .remove-part-btn { width: 48px; flex: none; border-radius: 14px; border: 1px solid var(--ui-border-strong); background: var(--ui-surface); color: var(--ui-muted);
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .remove-part-btn:active { background: var(--ui-hover); }

        .attach-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .attach-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 7px; height: 84px; margin: 0; cursor: pointer;
            border-radius: var(--ta-r-sm); border: 1px dashed var(--ui-border-strong); background: var(--ui-raised); color: var(--ui-text-2);
            font-size: 12.5px; font-weight: 600; text-align: center; transition: transform .14s var(--ta-ease); }
        .attach-btn:active { transform: scale(.97); }
        .attach-btn .ui-icon { width: 21px; height: 21px; color: var(--ui-text); }
        .attach-btn.is-set { border-style: solid; border-color: var(--ui-green); color: var(--ui-green); }
        .attach-btn.ss-invalid-wrap { border-style: solid; border-color: var(--ui-red, #D64545) !important; color: var(--ui-red, #D64545); }
        .attach-btn.ss-invalid-wrap .ui-icon { color: currentColor; }
        .status-choice.ss-invalid-wrap { border-color: var(--ui-red, #D64545) !important; }
        /* completion photos: a tidy row of thumbnails, each removable, plus an Add tile */
        .ph-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
        .ph-grid:empty { display: none; }
        .ph-thumb { position: relative; aspect-ratio: 1; border-radius: var(--ta-r-sm); overflow: hidden; background: var(--ui-raised); border: 1px solid var(--ui-border); }
        .ph-thumb img { display: block; width: 100%; height: 100%; object-fit: cover; }
        .ph-thumb.is-main::after { content: "Main"; position: absolute; left: 6px; bottom: 6px; padding: 2px 7px; border-radius: 99px; font-size: 10.5px; font-weight: 600;
            background: rgba(20, 20, 24, .6); color: #fff; backdrop-filter: blur(4px); }
        .ph-del { position: absolute; top: 5px; right: 5px; width: 26px; height: 26px; border: 0; border-radius: 50%; padding: 0; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; background: rgba(20, 20, 24, .6); color: #fff; backdrop-filter: blur(4px); }
        .ph-del .ui-icon { width: 14px; height: 14px; }
        .ph-del:active { transform: scale(.9); }
        .ph-add { aspect-ratio: 1; margin: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; cursor: pointer;
            border-radius: var(--ta-r-sm); border: 1px dashed var(--ui-border-strong); background: var(--ui-raised); color: var(--ui-text-2); font-size: 12px; font-weight: 600; }
        .ph-add .ui-icon { width: 20px; height: 20px; color: var(--ui-text); }
        .ph-add:active { transform: scale(.97); }
        .ph-count { font-size: 12px; color: var(--ui-muted); margin: 8px 2px 0; }
        #sigPad { display: block; width: 100%; border-radius: var(--ta-r-sm); border: 1px solid var(--ui-border-strong); background: #fff; touch-action: none; }
        .act-photo { display: block; width: 100%; border-radius: var(--ta-r-sm); margin-top: 6px; }
        .act-fineprint { display: flex; gap: 8px; align-items: flex-start; font-size: 12px; color: var(--ui-muted); line-height: 1.45; margin: 4px 2px 0; }
        .act-fineprint .ui-icon { width: 15px; height: 15px; flex: none; margin-top: 1px; }
    </style>

    {{-- Summary: type · unit · status --}}
    <div class="ta-back-row {{ $st->class }}">
        <span class="ta-tl-icon is-status"><x-ui-icon :name="$iconMap[$job->job_type]" /></span>
        <div class="min-w-0 flex-grow-1">
            <h2 class="text-truncate">{{ $unitText }}</h2>
            <p class="text-truncate">{{ optional($job->contract)->project_name ?? $label }}</p>
        </div>
        <span class="ta-tag is-status">{{ $joining ? 'Join' : $st->short }}</span>
    </div>

    <div id="message"></div>

    @if (optional($job->unit)->isShutdown())
        <div class="ta-alert is-danger">
            <x-ui-icon name="alert" />
            <span><strong>Shut down</strong>{{ $job->unit->shutdown_since ? ' since ' . $job->unit->shutdown_since->format('j M Y') : '' }}{{ $job->unit->shutdown_reason ? ' — ' . $job->unit->shutdown_reason : '' }}</span>
        </div>
    @endif

    @if (isset($team) && $team->count() > 1)
        <div class="ta-alert">
            <x-ui-icon name="users" />
            <span><strong>Team on this job:</strong> {{ $team->implode(', ') }}<br>Counted as one job — each technician's own times go to their own timesheet.</span>
        </div>
    @endif

    {{-- Job details --}}
    <div class="ta-card">
        <div class="ta-card-head"><h3>Job details</h3></div>
        <dl class="ta-kv">
            @if ($job->displayCode())
                <div><dt>Job ID</dt><dd><span class="ta-code">{{ $job->displayCode() }}</span></dd></div>
            @endif
            <div><dt>Unit</dt><dd>{{ $unitText }}</dd></div>
            @if (! $job->displayCode())
                <div><dt>Asset</dt><dd>{{ optional($job->unit)->unit_type ?? '—' }}</dd></div>
            @endif
            <div><dt>Project</dt><dd>{{ optional($job->contract)->project_name ?? '—' }}</dd></div>
            <div><dt>Location</dt><dd>{{ optional($job->contract)->location ?? '—' }}</dd></div>
            @if ($job->job_type === 'casual_job')
                <div><dt>Customer</dt><dd>{{ $job->customer_name ?? '—' }}</dd></div>
                <div><dt>Quoted cost</dt><dd>{{ $job->cost ? number_format($job->cost, 2) : '—' }}</dd></div>
            @endif
            <div><dt>Started</dt><dd>{{ $joining ? 'Not started yet' : ($job->check_in_time?->format('j M Y · g:i A') ?? 'Not started yet') }}</dd></div>
        </dl>

        @if ($job->job_type === 'casual_job')
            <p class="act-fineprint"><x-ui-icon name="lock" /> Customer and cost are set by the office and can't be changed here.</p>
        @endif

        @if (! $joining && $job->check_in_time && $job->check_in_lat)
            <div class="location-box" id="startLocationBox" data-lat="{{ $job->check_in_lat }}" data-lng="{{ $job->check_in_lng }}">
                <x-ui-icon name="map-pin" />
                <span><b>Started from</b><span id="startLocationText">Loading address…</span></span>
            </div>
        @endif
        @if (! $joining && $job->check_out_time && $job->check_out_lat)
            <div class="location-box" id="endLocationBox" data-lat="{{ $job->check_out_lat }}" data-lng="{{ $job->check_out_lng }}">
                <x-ui-icon name="map-pin" />
                <span><b>Completed from</b><span id="endLocationText">Loading address…</span></span>
            </div>
        @endif
    </div>

    @if ($job->status === 'completed' && ! $joining)
        {{-- Read-only completed report --}}
        <div class="ta-card">
            <div class="ta-card-head"><h3>Report</h3></div>
            <dl class="ta-kv is-stacked">
                @if ($job->job_type === 'breakdown')
                    <div><dt>Breakdown cause</dt><dd>{{ $job->breakdown_cause ?? '—' }}</dd></div>
                @endif
                @if ($job->job_type === 'repair')
                    <div><dt>Warranty / contract</dt><dd>{{ $job->warranty_contract ?? '—' }}</dd></div>
                @endif
                <div><dt>{{ $job->job_type === 'ppm' ? 'Remarks' : 'Issue description' }}</dt><dd>{{ $job->description ?? '—' }}</dd></div>
                @if ($job->job_type === 'breakdown')
                    <div><dt>Immediate action taken</dt><dd>{{ $job->immediate_action_taken ?? '—' }}</dd></div>
                @endif
                @if ($job->unit_status_after)
                    <div><dt>Lift status at closure</dt>
                        <dd><span class="ta-tag is-{{ $job->unit_status_after === 'shutdown' ? 'late' : 'done' }}">{{ $job->unit_status_after === 'shutdown' ? 'Shutdown' : 'Working' }}</span>
                            @if ($job->shutdown_reason)<span class="d-block mt-1">{{ $job->shutdown_reason }}</span>@endif</dd></div>
                @endif
                @if ($job->work_notes)
                    {{-- older records only — the field was removed in Rev 9 (it repeated the description) --}}
                    <div><dt>Work performed</dt><dd>{{ $job->work_notes }}</dd></div>
                @endif
                @if (! empty($job->parts_used))
                    <div><dt>Parts used</dt><dd>{{ implode(', ', $job->parts_used) }}</dd></div>
                @endif
            </dl>
        </div>

        @if ($job->start_photo || $job->completion_photo || $job->signature_path)
            <div class="ta-card">
                <div class="ta-card-head"><h3>Photos &amp; signature</h3></div>
                @if ($job->start_photo)
                    <p class="ta-label mb-0">Start photo</p>
                    <a href="{{ storage_asset($job->start_photo) }}" target="_blank" rel="noopener"><img src="{{ storage_asset($job->start_photo, 800) }}" class="act-photo mb-3" alt="Start photo" loading="lazy" decoding="async"></a>
                @endif
                @if ($job->completion_photo)
                    <p class="ta-label mb-0">{{ count($job->completionPhotoList()) > 1 ? 'Completion photos' : 'Completion photo' }}</p>
                    <x-photo-set :photos="$job->completionPhotoList()" alt="Completion photo" class="mt-1 mb-3" />
                @endif
                @if ($job->signature_path)
                    <p class="ta-label mb-0">Signature</p>
                    <img src="{{ storage_asset($job->signature_path) }}" class="act-photo" style="max-height: 110px; object-fit: contain; background: #fff; border: 1px solid var(--ui-border);" alt="Signature">
                @endif
            </div>
        @endif

    @elseif (! $job->check_in_time || $joining)
        {{-- STEP: Not started — a start photo, which then captures location + time automatically --}}
        @if ($joining)
            <div class="ta-alert">
                <x-ui-icon name="users" />
                <span><strong>{{ optional($job->technician)->name ?? 'A teammate' }}</strong> {{ $job->status === 'completed' ? 'completed' : 'started' }} this visit.
                    Start below to join — the unit is counted once, your own times go to your timesheet.</span>
            </div>
        @endif
        <label class="act-start">
            <span class="act-start-icon"><x-ui-icon name="camera" /></span>
            <strong id="startBtnLabel">Take Photo &amp; Start</strong>
            <small>Your location and start time are captured automatically right after the photo.</small>
            <input type="file" accept="image/*" capture="environment" class="d-none" id="startPhotoInput">
        </label>
        <div id="startLocationPreview" class="location-box" style="display:none;">
            <x-ui-icon name="map-pin" />
            <span id="startLocationPreviewText"></span>
        </div>

    @else
        {{-- STEP: In progress — the report form --}}
        <form id="activityForm" class="ta-form" data-ss-own-summary>
            <div class="ta-card">
                <div class="ta-card-head"><h3>Work report</h3></div>

                @if ($job->job_type === 'breakdown')
                    <div class="ta-field">
                        <label class="ta-label">Breakdown cause @if ($job->parent_job_id)<small>optional — follows the main job</small>@else<i>*</i>@endif</label>
                        <select name="breakdown_cause" class="form-select" data-error-message="Select the breakdown cause." {{ $job->parent_job_id ? '' : 'required' }}>
                            <option value="">Select breakdown cause</option>
                            @foreach (\App\Http\Controllers\Technician\TechnicianJobController::BREAKDOWN_CAUSES as $cause)
                                <option value="{{ $cause }}" {{ $job->breakdown_cause === $cause ? 'selected' : '' }}>{{ $cause }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($job->job_type === 'repair')
                    <div class="ta-field">
                        <label class="ta-label">Warranty / contract</label>
                        <select name="warranty_contract" class="form-select">
                            <option value="">Select</option>
                            <option value="Warranty" {{ $job->warranty_contract === 'Warranty' ? 'selected' : '' }}>Warranty</option>
                            <option value="Contract" {{ $job->warranty_contract === 'Contract' ? 'selected' : '' }}>Contract</option>
                            <option value="Chargeable" {{ $job->warranty_contract === 'Chargeable' ? 'selected' : '' }}>Chargeable</option>
                        </select>
                    </div>
                @endif

                @if ($job->job_type === 'casual_job')
                    {{-- Locked back-office fields — still submitted so validation passes, but not editable --}}
                    <input type="hidden" name="customer_name" value="{{ $job->customer_name }}">
                    <input type="hidden" name="cost" value="{{ $job->cost }}">
                @endif

                <div class="ta-field">
                    @if ($job->job_type === 'ppm')
                        <label class="ta-label">Remarks <small>optional</small></label>
                        <textarea name="description" class="form-control" rows="2" maxlength="1000" placeholder="Anything found during the visit">{{ $job->description }}</textarea>
                    @else
                        <label class="ta-label">Issue description <i>*</i></label>
                        <textarea name="description" class="form-control" rows="3" maxlength="1000" placeholder="Describe the issue or requirement" required data-error-message="Describe the issue.">{{ $job->description }}</textarea>
                    @endif
                </div>

                @if ($job->job_type === 'breakdown')
                    <div class="ta-field">
                        <label class="ta-label">Immediate action taken</label>
                        <textarea name="immediate_action_taken" class="form-control" rows="2" placeholder="What did you do right away?">{{ $job->immediate_action_taken }}</textarea>
                    </div>
                @endif

                <div class="ta-field mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="ta-label mb-0">Parts used <small>if any</small></label>
                        <button type="button" id="addPartBtn" class="ta-btn is-secondary is-small"><x-ui-icon name="plus" /> Add part</button>
                    </div>
                    <div id="partsContainer">
                        @foreach ($job->parts_used ?? [] as $part)
                            <div class="parts-row">
                                <input type="text" name="parts_used[]" class="form-control" value="{{ $part }}" placeholder="Part name">
                                <button type="button" class="remove-part-btn" aria-label="Remove part"><x-ui-icon name="x" size="18" /></button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @if (in_array($job->job_type, ['breakdown', 'repair']))
                <div class="ta-card">
                    <div class="ta-card-head">
                        <div>
                            <h3>Lift status after {{ $job->job_type === 'breakdown' ? 'breakdown' : 'repair' }}</h3>
                            <p>{{ $job->job_type === 'breakdown' ? 'Required' : 'Optional' }}</p>
                        </div>
                    </div>
                    <div class="status-choice">
                        <label>
                            <input type="radio" name="unit_status_after" value="working" data-error-message="Choose whether the lift is Working or Shutdown." {{ $job->unit_status_after === 'working' ? 'checked' : '' }}>
                            <x-ui-icon name="check-circle" size="18" stroke="2.2" /> Working
                        </label>
                        <label>
                            <input type="radio" name="unit_status_after" value="shutdown" {{ $job->unit_status_after === 'shutdown' ? 'checked' : '' }}>
                            <x-ui-icon name="power" size="18" stroke="2.2" /> Shutdown
                        </label>
                    </div>
                    <div id="shutdownReasonWrap" class="mt-3" style="{{ $job->unit_status_after === 'shutdown' ? '' : 'display:none;' }}">
                        <label class="ta-label">Reason for shutdown <i>*</i></label>
                        <textarea name="shutdown_reason" class="form-control" rows="2" maxlength="500" data-error-message="Enter the reason for the shutdown."
                            placeholder="e.g. waiting for controller board">{{ $job->shutdown_reason }}</textarea>
                    </div>
                </div>
            @endif

            <div class="ta-card">
                <div class="ta-card-head">
                    <div>
                        <h3>Completion</h3>
                        <p>At least one photo and a signature are needed to complete</p>
                    </div>
                </div>
                <div class="attach-row" id="attachRow">
                    <label class="attach-btn" id="photoTile">
                        <x-ui-icon name="camera" />
                        <span id="photoTileLabel">Photo</span>
                        <input type="file" accept="image/*" capture="environment" class="d-none" id="photoInput">
                    </label>
                    <label class="attach-btn">
                        <x-ui-icon name="paperclip" />
                        File
                        <input type="file" class="d-none" id="fileInput">
                    </label>
                    <div class="attach-btn" id="sigTrigger" role="button" tabindex="0">
                        <x-ui-icon name="pen" />
                        Signature
                    </div>
                </div>
                <div class="ph-grid" id="photoPreview"></div>
                <p class="ph-count" id="photoCount" style="display:none;"></p>

                <div id="sigWrapper" style="display:none;" class="mt-3">
                    <canvas id="sigPad" height="160"></canvas>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="ta-label mb-0"><small>Sign above</small></span>
                        <button type="button" id="clearSigBtn" class="ta-link-btn">Clear</button>
                    </div>
                </div>

                <div class="ta-field mt-3 mb-2">
                    <label class="ta-label" for="completeLocationDisplay">Your current location</label>
                    <input type="text" id="completeLocationDisplay" class="form-control" readonly
                        placeholder="Captured when you tap Complete">
                </div>
                <p class="act-fineprint"><x-ui-icon name="map-pin" /> You need to be within 200 m of where you started to complete this activity.</p>
            </div>
        </form>

        <div class="ta-actionbar">
            <div class="ta-actionbar-inner">
                <button type="button" id="saveDraftBtn" class="ta-btn is-secondary">Save</button>
                <button type="button" id="completeBtn" class="ta-btn">Complete Activity</button>
            </div>
        </div>
        <script>document.body.classList.add('has-actionbar');</script>
    @endif

    @push('scripts')
    <script>
        const messageBox = document.getElementById('message');
        // messages use the system pop-up / toast (public/js/ss-dialog.js)
        function showError(msg) { ssDialog.errors(msg); }
        function showSuccess(msg) { ssDialog.toast(msg); }

        // ===== Inline validation — same look as every other form (public/js/ss-validate.js) =====
        // a "block" is something that isn't a text field: the photo / signature tiles, the Working/Shutdown choice
        function markBlock(block, after, message) {
            if (!block) return;
            block.classList.add('ss-invalid-wrap');
            const anchor = after || block;
            let note = anchor.nextElementSibling;
            if (!note || !note.dataset.blockNote) {
                note = document.createElement('div');
                note.className = 'ss-field-error';
                note.dataset.blockNote = '1';
                note.setAttribute('role', 'alert');
                anchor.insertAdjacentElement('afterend', note);
            }
            note.textContent = message;
        }
        function clearBlock(block) {
            if (!block) return;
            block.classList.remove('ss-invalid-wrap');
            const row = block.closest('#attachRow');
            const anchor = row || block;
            const stillMarked = row && row.querySelector('.ss-invalid-wrap');
            const note = anchor.nextElementSibling;
            if (note && note.dataset.blockNote) {
                if (stillMarked) note.textContent = stillMarked.id === 'photoTile' ? 'Add a completion photo.' : 'Add the customer signature.';
                else note.remove();
            }
        }
        function attachMessage(needPhoto, needSig) {
            return needPhoto && needSig ? 'Add a completion photo and the customer signature.'
                : needPhoto ? 'Add a completion photo.' : 'Add the customer signature.';
        }
        // a short hint at the bottom + a light tap on phones that support it — no pop-up for field problems
        function nudge(n) {
            if (navigator.vibrate && (!navigator.userActivation || navigator.userActivation.hasBeenActive)) { try { navigator.vibrate(18); } catch (e) {} }
            if (n > 1) ssDialog.toast(n + ' items need your attention', 'error');
        }
        function goTo(el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.classList.remove('ss-shake'); void el.offsetWidth; el.classList.add('ss-shake');
        }

        // a draft only needs what the office can't do without (breakdowns: cause + description)
        function validateForDraft() {
            @if($job->job_type === 'breakdown')
                const form = document.getElementById('activityForm');
                const fields = [form.querySelector('[name="breakdown_cause"]'), form.querySelector('[name="description"]')]
                    .filter(f => f && f.required && !f.checkValidity());   // checkValidity marks them inline
                if (fields.length) { nudge(fields.length); return false; }
            @endif
            return true;
        }

        function validateForComplete() {
            const form = document.getElementById('activityForm');
            const blocks = [];

            // text fields + selects: the browser's own checks, shown inline by ss-validate.js
            const fieldsOk = form.checkValidity();

            // lift status (required for breakdowns)
            const choice = document.querySelector('.status-choice');
            @if($job->job_type === 'breakdown')
                if (choice && !document.querySelector('input[name="unit_status_after"]:checked')) {
                    markBlock(choice, null, 'Choose whether the lift is Working or Shutdown.');
                    blocks.push(choice);
                }
            @endif

            // photo + signature
            const photoTile = document.getElementById('photoTile'), sigTile = document.getElementById('sigTrigger');
            const needPhoto = !photos.length, needSig = !hasSignature;
            if (needPhoto) photoTile.classList.add('ss-invalid-wrap');
            if (needSig) sigTile.classList.add('ss-invalid-wrap');
            if (needPhoto || needSig) {
                markBlock(needPhoto ? photoTile : sigTile, document.getElementById('attachRow'), attachMessage(needPhoto, needSig));
                blocks.push(needPhoto ? photoTile : sigTile);
            }

            if (fieldsOk && !blocks.length) return true;

            // ss-validate.js scrolls to the first invalid field itself; otherwise go to the first block
            if (fieldsOk) goTo(blocks[0]);
            const badFields = new Set([...form.querySelectorAll(':invalid')].map(el => el.name || el.id)).size;
            nudge(badFields + blocks.length + (needPhoto && needSig ? 1 : 0));
            return false;
        }

        // server said no: put each message under its field, list them once in the pop-up
        function showServerErrors(err) {
            const form = document.getElementById('activityForm');
            if (!err || !err.errors || !form) { showError(err && err.message ? err.message : err); return; }
            let first = null;
            const loose = [];   // messages with no field to point at (location, session, "already completed"…)
            Object.entries(err.errors).forEach(([key, msgs]) => {
                const msg = Array.isArray(msgs) ? msgs[0] : msgs;
                let target = null;
                if (key === 'completion_photo' || key.startsWith('extra_photos')) { target = document.getElementById('photoTile'); markBlock(target, document.getElementById('attachRow'), msg); }
                else if (key === 'signature') { target = document.getElementById('sigTrigger'); markBlock(target, document.getElementById('attachRow'), msg); }
                else if (key === 'unit_status_after') { target = document.querySelector('.status-choice'); markBlock(target, null, msg); }
                else {
                    const field = form.querySelector('[name="' + key + '"]') || form.querySelector('[name="' + key.split('.')[0] + '[]"]');
                    if (field && field.type !== 'hidden' && window.ssMarkField) { ssMarkField(field, msg); target = field; }
                }
                if (!target) loose.push(msg);
                first = first || target;
            });
            if (loose.length) { ssDialog.errors(loose).then(() => { if (first) goTo(first); }); return; }
            if (first) { goTo(first); nudge(Object.keys(err.errors).length); }
        }

        // ===== Photos: shrink on the phone before upload =====
        // Phone photos are 3-25 MB (50-200 MP cameras) and iPhone gallery photos can be HEIC.
        // Re-draw as a normal JPEG, longest side 1600 px (~200-500 KB) so it uploads fast on any signal.
        // 1st way: createImageBitmap decodes straight to a small size — works even for huge photos on modest phones.
        // 2nd way: the classic <img> decode. Only if both fail is the original sent (the server then checks it).
        const PHOTO_MAX = 1600;
        async function drawToJpeg(source, w, h, name) {
            const scale = Math.min(1, PHOTO_MAX / Math.max(w, h));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(w * scale));
            canvas.height = Math.max(1, Math.round(h * scale));
            canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.82));
            canvas.width = canvas.height = 0;   // free the memory straight away
            return blob ? new File([blob], (name || 'photo').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : null;
        }
        async function compressPhoto(file) {
            if (!file) return file;
            if (file.type && !file.type.startsWith('image/')) return file;   // some cameras give no type at all — still try
            if (window.createImageBitmap) {
                try {
                    const bmp = await createImageBitmap(file, { resizeWidth: PHOTO_MAX, resizeQuality: 'high', imageOrientation: 'from-image' });
                    const out = await drawToJpeg(bmp, bmp.width, bmp.height, file.name);
                    bmp.close && bmp.close();
                    if (out) return out;
                } catch (e) { /* not supported here — try the classic way */ }
            }
            try {
                const url = URL.createObjectURL(file);
                const img = await new Promise((resolve, reject) => {
                    const im = new Image();
                    im.onload = () => resolve(im);
                    im.onerror = reject;
                    im.src = url;
                });
                const out = await drawToJpeg(img, img.naturalWidth, img.naturalHeight, file.name);
                URL.revokeObjectURL(url);
                if (out) return out;
            } catch (e) { /* the browser couldn't read it */ }
            return file;   // send the original and let the server decide
        }

        // ===== Sending: always get a clear message back, even on a weak connection =====
        async function postForm(url, formData) {
            let response;
            try {
                response = await fetch(url, {
                    method: 'POST', body: formData,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
            } catch (e) {
                throw new Error('No internet connection right now. Your entries are kept — move to a better signal and tap again.');
            }
            if (response.status === 401 || response.status === 419) throw new Error('Your session has expired. Please log in again.');
            if (response.status === 413) throw new Error('The photo is too large to upload. Please take the photo again.');
            let data = null;
            try { data = await response.json(); } catch (e) { /* not JSON */ }
            if (!data) throw new Error('The server did not respond properly (error ' + response.status + '). Please try again.');
            if (!data.success) {
                const err = new Error(Object.values(data.errors || {}).flat().join('<br>') || data.message || 'Something went wrong. Please try again.');
                err.openUrl = data.open_url || null;
                err.errors = (data.errors && typeof data.errors === 'object' && !Array.isArray(data.errors)) ? data.errors : null;
                throw err;
            }
            return data;
        }

        // ===== Reverse geocoding (free, no API key) — used for both display and history =====
        async function reverseGeocode(lat, lng) {
            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
                const data = await response.json();
                return data.display_name || `${lat}, ${lng}`;
            } catch (err) {
                return `${lat}, ${lng}`;
            }
        }

        // Show readable address for already-recorded start/end locations
        const startBox = document.getElementById('startLocationBox');
        if (startBox) {
            reverseGeocode(startBox.dataset.lat, startBox.dataset.lng).then(address => {
                document.getElementById('startLocationText').textContent = address;
            });
        }
        const endBox = document.getElementById('endLocationBox');
        if (endBox) {
            reverseGeocode(endBox.dataset.lat, endBox.dataset.lng).then(address => {
                document.getElementById('endLocationText').textContent = address;
            });
        }

        document.getElementById('addPartBtn')?.addEventListener('click', function() {
            const row = document.createElement('div');
            row.className = 'parts-row';
            row.innerHTML = `<input type="text" name="parts_used[]" class="form-control" placeholder="Part name">
                <button type="button" class="remove-part-btn" aria-label="Remove part"><x-ui-icon name="x" size="18" /></button>`;
            document.getElementById('partsContainer').appendChild(row);
            row.querySelector('input').focus();
            row.querySelector('.remove-part-btn').addEventListener('click', () => row.remove());
        });
        document.querySelectorAll('.remove-part-btn').forEach(btn => {
            btn.addEventListener('click', function() { this.closest('.parts-row').remove(); });
        });

        // ===== Completion photos: one is required, up to MAX_PHOTOS; each can be removed before completing =====
        const MAX_PHOTOS = 6;
        const photos = [];   // [{ file, url }]
        const photoInput = document.getElementById('photoInput');
        function renderPhotos() {
            const grid = document.getElementById('photoPreview'), tile = document.getElementById('photoTile');
            if (!grid || !tile) return;
            grid.innerHTML = photos.map((p, i) => `
                <div class="ph-thumb ${i === 0 && photos.length > 1 ? 'is-main' : ''}">
                    <img src="${p.url}" alt="Photo ${i + 1}">
                    <button type="button" class="ph-del" data-i="${i}" aria-label="Remove photo ${i + 1}"><x-ui-icon name="x" stroke="2.4" /></button>
                </div>`).join('')
                + (photos.length && photos.length < MAX_PHOTOS
                    ? `<label class="ph-add" for="photoInput"><x-ui-icon name="plus" />Add photo</label>` : '');
            tile.classList.toggle('is-set', photos.length > 0);
            document.getElementById('photoTileLabel').textContent = photos.length ? (photos.length === 1 ? '1 photo' : photos.length + ' photos') : 'Photo';
            photoInput.disabled = photos.length >= MAX_PHOTOS;
            const count = document.getElementById('photoCount');
            count.style.display = photos.length ? '' : 'none';
            count.textContent = photos.length >= MAX_PHOTOS ? 'Maximum of ' + MAX_PHOTOS + ' photos reached.' : photos.length + ' of ' + MAX_PHOTOS + ' photos · tap Add photo for more';
        }
        photoInput?.addEventListener('change', function() {
            [...(this.files || [])].forEach(file => {
                if (photos.length < MAX_PHOTOS && file.type.startsWith('image/')) photos.push({ file, url: URL.createObjectURL(file) });
            });
            this.value = '';   // so the same camera can be used again for the next photo
            if (photos.length) clearBlock(document.getElementById('photoTile'));
            renderPhotos();
        });
        document.getElementById('photoPreview')?.addEventListener('click', function(e) {
            const del = e.target.closest('.ph-del');
            if (!del) return;
            const [gone] = photos.splice(+del.dataset.i, 1);
            if (gone) URL.revokeObjectURL(gone.url);
            renderPhotos();
        });

        let sigCanvas, sigCtx, drawing = false, hasSignature = false;

        document.getElementById('sigTrigger')?.addEventListener('click', function() {
            const wrapper = document.getElementById('sigWrapper');
            wrapper.style.display = wrapper.style.display === 'none' ? 'block' : 'none';
            if (wrapper.style.display === 'block' && !sigCanvas) initSigPad();
        });

        function initSigPad() {
            sigCanvas = document.getElementById('sigPad');
            sigCanvas.width = sigCanvas.offsetWidth;
            sigCtx = sigCanvas.getContext('2d');
            sigCtx.strokeStyle = '#16161A';
            sigCtx.lineWidth = 2;
            sigCtx.lineCap = 'round';

            const pos = e => {
                const rect = sigCanvas.getBoundingClientRect();
                const point = e.touches ? e.touches[0] : e;
                return { x: point.clientX - rect.left, y: point.clientY - rect.top };
            };

            const start = e => { drawing = true; hasSignature = true; document.getElementById('sigTrigger').classList.add('is-set'); clearBlock(document.getElementById('sigTrigger')); const p = pos(e); sigCtx.beginPath(); sigCtx.moveTo(p.x, p.y); };
            const move = e => { if (!drawing) return; e.preventDefault(); const p = pos(e); sigCtx.lineTo(p.x, p.y); sigCtx.stroke(); };
            const end = () => { drawing = false; };

            sigCanvas.addEventListener('mousedown', start);
            sigCanvas.addEventListener('mousemove', move);
            sigCanvas.addEventListener('mouseup', end);
            sigCanvas.addEventListener('touchstart', start);
            sigCanvas.addEventListener('touchmove', move);
            sigCanvas.addEventListener('touchend', end);
        }

        document.getElementById('clearSigBtn')?.addEventListener('click', function() {
            sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            hasSignature = false;
            document.getElementById('sigTrigger').classList.remove('is-set');
        });

        // ===== Location =====
        // GPS works without internet, but a precise first fix can be slow (more so when mobile data
        // is throttled, as A-GPS helper data downloads slowly). So: start listening as soon as the
        // page opens, keep the best recent fix, use it instantly when the technician taps, and fall
        // back to a quicker network/Wi-Fi fix if a precise one doesn't come in time.
        let bestFix = null, bestFixAt = 0, geoWatchId = null, lastGeoError = null;

        function rememberFix(pos) {
            const fix = { latitude: pos.coords.latitude, longitude: pos.coords.longitude, accuracy: pos.coords.accuracy };
            const stale = Date.now() - bestFixAt > 60000;
            if (!bestFix || stale || fix.accuracy <= bestFix.accuracy) { bestFix = fix; bestFixAt = Date.now(); }
        }

        function startWatchingLocation() {
            if (!navigator.geolocation || geoWatchId !== null) return;
            geoWatchId = navigator.geolocation.watchPosition(rememberFix, err => { lastGeoError = err; },
                { enableHighAccuracy: true, maximumAge: 30000, timeout: 60000 });
        }

        function locationErrorText() {
            if (lastGeoError && lastGeoError.code === 1) return 'Location permission is blocked. Allow location for this site in your browser settings, then try again.';
            return 'Could not get your location. Turn on Location/GPS and try again (outdoors works best).';
        }

        function getLocation() {
            return new Promise((resolve, reject) => {
                if (!navigator.geolocation) { reject('Location is not supported on this device.'); return; }

                // a good fix from the last 2 minutes is used straight away
                if (bestFix && Date.now() - bestFixAt < 120000 && bestFix.accuracy <= 100) { resolve(bestFix); return; }

                startWatchingLocation();
                const startedAt = Date.now();
                const timer = setInterval(() => {
                    const waited = Date.now() - startedAt;
                    if (lastGeoError && lastGeoError.code === 1) { clearInterval(timer); reject(locationErrorText()); return; }
                    if (bestFix && (bestFix.accuracy <= 60 || waited > 12000)) { clearInterval(timer); resolve(bestFix); return; }
                    if (waited > 20000) {
                        clearInterval(timer);
                        // last resort: quick, less precise network/Wi-Fi location (or a cached one up to 10 min old)
                        navigator.geolocation.getCurrentPosition(
                            pos => { rememberFix(pos); resolve(bestFix); },
                            () => reject(locationErrorText()),
                            { enableHighAccuracy: false, maximumAge: 600000, timeout: 15000 }
                        );
                    }
                }, 500);
            });
        }

        @if($job->status !== 'completed')
            startWatchingLocation(); // warm up GPS while the technician fills the form
        @endif

        // ===== Start flow: photo → auto-fetch location → show it → submit → unlock form =====
        const startPhotoInput = document.getElementById('startPhotoInput');
        startPhotoInput?.addEventListener('change', async function() {
            if (!this.files || !this.files[0]) return;

            const label = document.getElementById('startBtnLabel');
            const startPhoto = this.files[0];
            const previewBox = document.getElementById('startLocationPreview');
            const previewText = document.getElementById('startLocationPreviewText');

            label.textContent = 'Getting your location...';

            let loc;
            try {
                loc = await getLocation();
            } catch (err) {
                showError(err);
                label.textContent = 'Take Photo & Start';
                this.value = '';
                return;
            }

            // Show the fetched location immediately, before submitting
            previewBox.style.display = 'flex';
            previewText.textContent = 'Detecting address...';
            reverseGeocode(loc.latitude, loc.longitude).then(address => {
                previewText.textContent = address;
            });

            label.textContent = 'Starting...';

            const formData = new FormData();
            formData.append('start_photo', await compressPhoto(startPhoto));
            formData.append('latitude', loc.latitude);
            formData.append('longitude', loc.longitude);

            try {
                const started = await postForm("{{ route('technician.activities.start', $job->id) }}", formData);
                // joined a teammate's PPM visit → open my own row of it
                ssDialog.done((started && started.message) || 'Activity started.', (started && started.redirect) || 'reload');
            } catch (err) {
                label.textContent = 'Take Photo & Start';
                startPhotoInput.value = '';
                // Rev 9: an activity is still open → offer to go straight to it
                if (err.openUrl) {
                    const go = await ssDialog.confirm({ type: 'warning', title: 'Another activity is still open',
                        message: ssDialog.toList(err.message).join(' '), confirmText: 'Open that activity', cancelText: 'Stay here' });
                    if (go) window.location.href = err.openUrl;
                    return;
                }
                showError(err.message);
            }
        });

        // ===== Save as Draft =====
        document.getElementById('saveDraftBtn')?.addEventListener('click', function() {
            const btn = this;
            if (!validateForDraft()) return;
            btn.disabled = true;
            const formData = new FormData(document.getElementById('activityForm'));
            formData.delete('completion_photo'); // a draft doesn't upload the photo

            postForm("{{ route('technician.activities.save-draft', $job->id) }}", formData)
                .then(data => ssDialog.done(data.message || 'Saved.', "{{ route('technician.jobs.index') }}"))
                .catch(err => showServerErrors(err))
                .finally(() => { btn.disabled = false; });
        });

        // ===== Complete flow: requires photo + signature → auto-fetch location → show it → submit =====
        // ===== Working / Shutdown closure choice =====
        document.querySelectorAll('input[name="unit_status_after"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const isShut = this.value === 'shutdown';
                document.getElementById('shutdownReasonWrap').style.display = isShut ? '' : 'none';
                const reason = document.querySelector('textarea[name="shutdown_reason"]');
                reason.required = isShut;
                if (!isShut && window.ssClearField) ssClearField(reason);
                clearBlock(document.querySelector('.status-choice'));
            });
        });

        document.getElementById('completeBtn')?.addEventListener('click', async function() {
            const btn = this;
            if (!validateForComplete()) return;

            btn.disabled = true;
            btn.innerText = 'Getting location...';

            let loc;
            try {
                loc = await getLocation();
            } catch (err) {
                showError(err);
                btn.disabled = false;
                btn.innerText = 'Complete Activity';
                return;
            }

            // Show the fetched location in the visible field before submitting
            const locationField = document.getElementById('completeLocationDisplay');
            locationField.value = 'Detecting address...';
            reverseGeocode(loc.latitude, loc.longitude).then(address => {
                locationField.value = address;
            });

            btn.innerText = 'Submitting...';

            const formData = new FormData(document.getElementById('activityForm'));
            formData.set('completion_photo', await compressPhoto(photos[0].file));
            for (const p of photos.slice(1)) formData.append('extra_photos[]', await compressPhoto(p.file));
            formData.append('signature', sigCanvas.toDataURL('image/png'));
            formData.append('latitude', loc.latitude);
            formData.append('longitude', loc.longitude);

            try {
                const data = await postForm("{{ route('technician.activities.complete', $job->id) }}", formData);
                ssDialog.done(data.message || 'Activity completed.', data.redirect || "{{ route('technician.jobs.index') }}");
            } catch (err) {
                showServerErrors(err);
                btn.disabled = false;
                btn.innerText = 'Complete Activity';
            }
        });
    </script>
    @endpush
@endsection