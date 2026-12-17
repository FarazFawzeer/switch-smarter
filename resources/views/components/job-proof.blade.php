@props(['job'])
{{-- Photos & proof for one visit: arrival photo, every completion photo, the customer signature.
     Small copies load in the page; clicking any photo opens a full-screen viewer (← → to browse, Esc to close). --}}
@php
    $arrival = $job->start_photo;
    $completion = $job->completionPhotoList();
    $gallery = collect($arrival ? [['path' => $arrival, 'caption' => 'Arrival photo']] : [])
        ->merge(collect($completion)->map(fn ($p, $i) => ['path' => $p, 'caption' => 'Completion photo ' . ($i + 1) . ' of ' . count($completion)]))
        ->values();
    $gid = 'proof-' . $job->id;
@endphp

<div class="card jp-card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="card-title mb-0">Photos &amp; proof</h6>
        <span class="jp-total">{{ $gallery->count() }} {{ \Illuminate\Support\Str::plural('photo', $gallery->count()) }}</span>
    </div>
    <div class="card-body">
        {{-- Arrival --}}
        <div class="jp-sec">
            <div class="jp-sec-head">
                <span class="jp-sec-title"><span class="jp-dot" style="--c: var(--st-active, #2A6BD1);"></span>Arrival</span>
                @if ($job->check_in_time)<span class="jp-sec-meta">{{ $job->check_in_time->format('h:i A · d M') }}</span>@endif
            </div>
            @if ($arrival)
                <button type="button" class="jp-shot is-wide" data-gallery="{{ $gid }}" data-index="0">
                    <img src="{{ storage_asset($arrival, 800) }}" alt="Arrival photo" loading="lazy" decoding="async">
                </button>
            @else
                <div class="jp-empty">No arrival photo</div>
            @endif
        </div>

        {{-- Completion --}}
        <div class="jp-sec">
            <div class="jp-sec-head">
                <span class="jp-sec-title"><span class="jp-dot" style="--c: var(--st-done, #1F9D63);"></span>Completion
                    @if (count($completion) > 1)<span class="jp-count">{{ count($completion) }}</span>@endif
                </span>
                @if ($job->check_out_time)<span class="jp-sec-meta">{{ $job->check_out_time->format('h:i A · d M') }}</span>@endif
            </div>
            @if (count($completion))
                <div class="jp-grid {{ count($completion) === 1 ? 'is-single' : '' }}">
                    @foreach ($completion as $i => $p)
                        <button type="button" class="jp-shot {{ $i === 0 ? 'is-wide' : '' }}" data-gallery="{{ $gid }}" data-index="{{ ($arrival ? 1 : 0) + $i }}">
                            <img src="{{ storage_asset($p, $i === 0 ? 800 : 400) }}" alt="Completion photo {{ $i + 1 }}" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
            @else
                <div class="jp-empty">{{ $job->status === 'completed' ? 'No completion photo' : 'Added when the job is completed' }}</div>
            @endif
        </div>

        {{-- Signature --}}
        <div class="jp-sec">
            <div class="jp-sec-head">
                <span class="jp-sec-title"><span class="jp-dot" style="--c: var(--ui-muted);"></span>Customer signature</span>
            </div>
            @if ($job->signature_path)
                <div class="jp-sign"><img src="{{ storage_asset($job->signature_path) }}" alt="Customer signature" loading="lazy" decoding="async"></div>
            @else
                <div class="jp-empty">{{ $job->status === 'completed' ? 'No signature' : 'Signed when the job is completed' }}</div>
            @endif
        </div>
    </div>
</div>

<script type="application/json" id="{{ $gid }}">{!! json_encode($gallery->map(fn ($g) => ['src' => storage_asset($g['path']), 'caption' => $g['caption']])) !!}</script>

@once
    <style>
        .jp-card .card-body { padding-top: 6px; }
        .jp-total { font-size: 12px; font-weight: 500; color: var(--ui-muted); }
        .jp-sec { padding: 14px 0; }
        .jp-sec + .jp-sec { border-top: 1px dashed var(--ui-border); }
        .jp-sec-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
        .jp-sec-title { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--ui-text); }
        .jp-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 16%, transparent); }
        .jp-count { min-width: 20px; height: 20px; padding: 0 6px; border-radius: 99px; display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 600; background: var(--ui-hover); color: var(--ui-text); }
        .jp-sec-meta { font-size: 12px; color: var(--ui-muted); font-variant-numeric: tabular-nums; white-space: nowrap; }
        .jp-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
        .jp-shot { position: relative; display: block; width: 100%; padding: 0; border: 1px solid var(--ui-border); border-radius: 10px; overflow: hidden;
            background: var(--ui-raised); aspect-ratio: 1; cursor: zoom-in; }
        .jp-shot.is-wide { grid-column: 1 / -1; aspect-ratio: 16 / 10; }
        .jp-shot img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .35s cubic-bezier(.2, .7, .2, 1); }
        .jp-shot:hover img { transform: scale(1.04); }
        .jp-shot::after { content: ""; position: absolute; inset: 0; border-radius: inherit; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .04); pointer-events: none; }
        .jp-shot:focus-visible { outline: 2px solid var(--ui-accent); outline-offset: 2px; }
        .jp-sign { border: 1px solid var(--ui-border); border-radius: 10px; background: #fff; padding: 8px; display: flex; justify-content: center; }
        .jp-sign img { max-height: 110px; max-width: 100%; object-fit: contain; }
        .jp-empty { font-size: 12.5px; color: var(--ui-muted); padding: 14px; border-radius: 10px; text-align: center;
            background: repeating-linear-gradient(135deg, transparent 0 8px, color-mix(in srgb, var(--ui-border) 45%, transparent) 8px 9px); border: 1px dashed var(--ui-border); }

        /* full-screen viewer */
        .jp-viewer { position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; background: rgba(12, 12, 15, .9); backdrop-filter: blur(6px); }
        .jp-viewer.is-open { display: flex; animation: jpFade .18s ease; }
        @keyframes jpFade { from { opacity: 0; } }
        .jp-viewer img { max-width: min(92vw, 1400px); max-height: 82vh; border-radius: 10px; box-shadow: 0 20px 60px rgba(0, 0, 0, .5); background: #222; }
        .jp-viewer-bar { position: absolute; left: 0; right: 0; bottom: 18px; display: flex; justify-content: center; gap: 14px; align-items: center; color: #fff; font-size: 13px; }
        .jp-viewer-bar a { color: #fff; opacity: .8; text-decoration: underline; text-underline-offset: 3px; }
        .jp-vbtn { position: absolute; width: 44px; height: 44px; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .12); color: #fff;
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 20px; line-height: 1; }
        .jp-vbtn:hover { background: rgba(255, 255, 255, .22); }
        .jp-vprev { left: 18px; } .jp-vnext { right: 18px; } .jp-vclose { top: 18px; right: 18px; }
        .jp-vbtn[hidden] { display: none; }
        .jp-vnum { position: absolute; top: 26px; left: 50%; transform: translateX(-50%); color: rgba(255, 255, 255, .75); font-size: 13px; font-variant-numeric: tabular-nums; }
        .jp-viewer-bar .jp-vcap { font-weight: 500; }
    </style>
    <div class="jp-viewer" id="jpViewer" role="dialog" aria-modal="true" aria-label="Photo viewer">
        <img alt="">
        <button type="button" class="jp-vbtn jp-vclose" aria-label="Close">&times;</button>
        <button type="button" class="jp-vbtn jp-vprev" aria-label="Previous photo">&#8249;</button>
        <button type="button" class="jp-vbtn jp-vnext" aria-label="Next photo">&#8250;</button>
        <div class="jp-vnum"></div>
        <div class="jp-viewer-bar"><span class="jp-vcap"></span><a href="#" target="_blank" rel="noopener" class="jp-vfull">Open original</a></div>
    </div>
    <script>
        (function () {
            const v = document.getElementById('jpViewer'), img = v.querySelector('img');
            document.body.appendChild(v);   // cover the whole window, side menu included
            let list = [], at = 0;
            function show(i) {
                at = (i + list.length) % list.length;
                img.src = list[at].src;
                v.querySelector('.jp-vcap').textContent = list[at].caption;
                v.querySelector('.jp-vnum').textContent = list.length > 1 ? (at + 1) + ' / ' + list.length : '';
                v.querySelector('.jp-vfull').href = list[at].src;
                v.querySelector('.jp-vprev').hidden = v.querySelector('.jp-vnext').hidden = list.length < 2;
            }
            function close() { v.classList.remove('is-open'); img.removeAttribute('src'); document.body.style.overflow = ''; }
            document.addEventListener('click', function (e) {
                const shot = e.target.closest('[data-gallery]');
                if (!shot) return;
                list = JSON.parse(document.getElementById(shot.dataset.gallery).textContent || '[]');
                if (!list.length) return;
                show(+shot.dataset.index || 0);
                v.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            });
            v.addEventListener('click', e => { if (e.target === v) close(); });
            v.querySelector('.jp-vclose').onclick = close;
            v.querySelector('.jp-vprev').onclick = () => show(at - 1);
            v.querySelector('.jp-vnext').onclick = () => show(at + 1);
            document.addEventListener('keydown', e => {
                if (!v.classList.contains('is-open')) return;
                if (e.key === 'Escape') close();
                if (e.key === 'ArrowLeft') show(at - 1);
                if (e.key === 'ArrowRight') show(at + 1);
            });
        })();
    </script>
@endonce
