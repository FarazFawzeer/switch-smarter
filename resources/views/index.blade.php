@extends('layouts.vertical', ['subtitle' => 'Dashboard'])

@section('content')
    @php
        // Style of the highlighted "Total Units" card: 'orange' (brand orange) or 'graphite' (matches the sidebar).
        $heroStyle = 'graphite';
    @endphp
    @php
        $pct = function (int $now, int $prev): ?int {
            if ($prev === 0) return $now > 0 ? 100 : null;
            return (int) round((($now - $prev) / $prev) * 100);
        };
        $breakdownTrend = $pct($kpi['breakdowns'], $kpi['breakdowns_prev']);

        // Chart colours are CSS variables (defined below) so they flip with light / dark mode.
        // Neutral first, one warm accent — the dashboard should read calm, not colourful.
        $palette = ['var(--db-c6)', 'var(--db-c2)', 'var(--db-c3)', 'var(--db-c4)', 'var(--db-c5)', 'var(--db-c1)', 'var(--db-c7)', 'var(--db-c8)'];

        // ---- units by type: half-circle gauge (path uses pathLength=100, so shares are percentages) ----
        $typeColors = $palette;
        $donutTotal = max(1, (int) $unitTypes->sum());
        $working = max(0, $kpi['units'] - $kpi['shutdown']);
        // never show 100% while a unit is down: keep one decimal (401 of 402 = 99.8%)
        $workingPct = $kpi['units'] ? ($kpi['shutdown'] ? floor($working / $kpi['units'] * 1000) / 10 : 100) : 0;
        $gauge = [];
        $run = 0;
        foreach ($unitTypes->values() as $i => $value) {
            $share = $value / $donutTotal * 100;
            $gauge[] = ['len' => max(0, $share - 0.9), 'offset' => -$run, 'color' => $typeColors[$i % count($typeColors)]];
            $run += $share;
        }

        // ---- units by engineer: workload table ----
        $engTotal = max(1, (int) $unitsByEngineer->sum('total'));
        $engMax = max(1, (int) $unitsByEngineer->max('total'));
        $assignedUnits = (int) $unitsByEngineer->whereNotNull('id')->sum('total');
        $engineerCount = $unitsByEngineer->whereNotNull('id')->count();
        $engAvg = $engineerCount ? $assignedUnits / $engineerCount : 0;
        $loadOf = function ($engineer) use ($engAvg) {
            if (! $engineer->id) return ['Unassigned', 'flat'];
            if ($engAvg && $engineer->total >= $engAvg * 1.25) return ['High', 'warn'];
            if ($engAvg && $engineer->total <= $engAvg * 0.75) return ['Light', 'flat'];
            return ['Balanced', 'good'];
        };

        // ---- breakdown chart (pure HTML bars, stacked by cause) ----
        $causeColors = $palette;
        $series = collect($breakdownSummary['series'])->values();
        $dayTotals = collect($breakdownSummary['dates'])->keys()->map(fn ($i) => $series->sum(fn ($s) => $s['data'][$i]));
        $chartMax = max(4, (int) ceil($dayTotals->max() / 2) * 2);

        // ---- calendar navigation ----
        $prevMonth = $monthStart->copy()->subMonthNoOverflow()->format('Y-m');
        $nextMonth = $monthStart->copy()->addMonthNoOverflow();
        $canGoNext = $nextMonth->lte(now()->startOfMonth());

        // ---- work progress (month): [label, icon, list page] ----
        $monthQuery = ['month' => $monthStart->month, 'year' => $monthStart->year];
        $progressMeta = [
            'ppm'        => ['PPM', 'clipboard', route('admin.monthly-maintenance.index', $monthQuery)],
            'breakdown'  => ['Breakdowns', 'alert', route('admin.job-types.breakdown', $monthQuery)],
            'repair'     => ['Repairs', 'settings', route('admin.job-types.repair', $monthQuery)],
            'casual_job' => ['Casual Jobs', 'wrench', route('admin.job-types.casual-job', $monthQuery)],
        ];
        // small line under each block: what still needs attention, with its own link
        $progressNote = fn (string $key): array => $key === 'ppm'
            ? [$progress[$key]['unscheduled'], \Illuminate\Support\Str::plural('unit', $progress[$key]['unscheduled']) . ' not scheduled', route('admin.scheduling.index')]
            : [$progress[$key]['open'], 'still open (all months)', route('admin.job-types.' . str_replace('_', '-', $key), ['status' => 'open'])];
        $progressSegments = ['done' => 'Completed', 'active' => 'In progress', 'waiting' => 'Pending', 'overdue' => 'Overdue'];
        $progressDone = array_sum(array_column($progress, 'done'));
        $progressTotal = array_sum(array_column($progress, 'total'));
        $inMonth = $monthStart->isSameMonth(now()) ? 'this month' : 'in ' . $monthStart->format('F');

        // trend line under each number: [text before, bold part, text after, good|bad|muted]
        $kpiCards = [
            [
                'label' => 'Total Units', 'value' => number_format($kpi['units']), 'icon' => 'layers', 'color' => '#139A7B', 'hero' => true,
                'url' => route('admin.contracts.index'),
                'trend' => ['', '+' . $kpi['units_new'], $inMonth, $kpi['units_new'] ? 'good' : 'muted'],
            ],
            [
                'label' => 'Total Projects', 'value' => number_format($kpi['projects']), 'icon' => 'building', 'color' => '#2E5AAC',
                'url' => route('admin.contracts.index', ['view' => 'grid']),
                'trend' => ['', number_format($kpi['locations']), \Illuminate\Support\Str::plural('location', $kpi['locations']), 'muted'],
            ],
            [
                'label' => 'Shutdown Units', 'value' => $kpi['shutdown'], 'icon' => 'power', 'color' => '#D9484A',
                'url' => route('admin.shutdown-units.index'),
                'trend' => $kpi['shutdown'] > 0 ? ['', 'Action needed', '', 'bad'] : ['', '', 'all units running', 'muted'],
            ],
        ];
    @endphp

    <style>
        /* ================= Dashboard v4 — calm, neutral, one highlight ================= */
        .db {
            --db-c1: #1D1E26;  --db-c2: #E8601C;  --db-c3: #9EA2B3;  --db-c4: #F2B38C;
            --db-c5: #D3D6DF;  --db-c6: #4A4E5C;  --db-c7: #C9A227;  --db-c8: #8FB8A8;
            --db-panel: #F6F6F3;
            --db-track: #ECECE8;
            --db-radius: 16px;
            font-variant-numeric: tabular-nums;
        }
        html[data-bs-theme="dark"] .db {
            --db-c1: #E8E8EA;  --db-c3: #6E6E76;  --db-c4: #9A5A36;  --db-c5: #3A3A40;  --db-c6: #6F6F77;
            --db-panel: #222224;
            --db-track: #2A2A2D;
        }

        /* ---------- header ---------- */
        .db-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px 24px; flex-wrap: wrap; margin: 4px 0 22px; }
        .db-greet { font-size: 26px; font-weight: 600; letter-spacing: -0.02em; color: var(--ui-text); margin: 0 0 4px; line-height: 1.2; }
        .db-greet-sub { color: var(--ui-muted); font-size: 13.5px; margin: 0; }
        .db-tools { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .db-month .form-select { height: 38px; min-width: 170px; border-radius: 10px; font-size: 13px; font-weight: 500; background-color: var(--ui-surface); }
        .db-clock { display: inline-flex; align-items: center; gap: 10px; height: 38px; padding: 0 14px 0 12px; border-radius: 10px;
            background: var(--ui-surface); border: 1px solid var(--ui-border); font-size: 13px; color: var(--ui-text-2); white-space: nowrap; }
        .db-clock .ui-icon { color: var(--ui-muted); }
        .db-clock b { color: var(--ui-text); font-weight: 600; }
        .db-clock-sep { width: 1px; height: 14px; background: var(--ui-border-strong); }
        .db-eyebrow { display: none; }
        /* phones: date as a small label above the greeting; month + live time in one even row */
        @media (max-width: 575.98px) {
            .db-head { display: block; margin: 8px 0 18px; }
            .db-eyebrow { display: block; font-size: 11.5px; font-weight: 600; letter-spacing: .07em; text-transform: uppercase; color: var(--ui-muted); margin-bottom: 6px; }
            .db-greet { font-size: 24px; margin-bottom: 6px; }
            .db-greet-sub { font-size: 13.5px; line-height: 1.5; max-width: 34ch; }
            .db-tools { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; margin-top: 16px; }
            .db-month .form-select { width: 100%; min-width: 0; height: 44px; border-radius: 12px; font-weight: 600; }
            .db-clock { height: 44px; border-radius: 12px; padding: 0 16px; gap: 8px; font-size: 15px; }
            .db-clock > .ui-icon, .db-clock-date, .db-clock-sep { display: none; }
        }
        .db-pulse { width: 7px; height: 7px; border-radius: 50%; background: var(--ui-green); display: inline-block; flex: none;
            box-shadow: 0 0 0 0 color-mix(in srgb, var(--ui-green) 45%, transparent); animation: db-pulse 2.4s ease-out infinite; }
        @keyframes db-pulse { 70% { box-shadow: 0 0 0 6px transparent; } 100% { box-shadow: 0 0 0 0 transparent; } }

        /* ---------- card shell ---------- */
        .db-card { background: var(--ui-surface); border: 1px solid var(--ui-border); border-radius: var(--db-radius); box-shadow: var(--ui-shadow-sm);
            padding: 20px; height: 100%; display: flex; flex-direction: column; min-width: 0; }
        .db-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; min-height: 32px; }
        .db-card-title { display: flex; align-items: center; gap: 10px; margin: 0; white-space: nowrap; font-size: 15px; font-weight: 600; color: var(--ui-text); letter-spacing: -0.01em; }
        .db-card-sub { color: var(--ui-muted); font-size: 12.5px; margin-top: 1px; }
        .db-chip { width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; flex: none;
            background: var(--db-panel); border: 1px solid var(--ui-border); color: var(--ui-text-2); }
        .db-link { display: inline-flex; align-items: center; gap: 2px; font-size: 12.5px; font-weight: 600; color: var(--ui-text-2) !important; text-decoration: none;
            padding: 6px 8px 6px 10px; border-radius: 8px; white-space: nowrap; transition: background-color .15s ease, color .15s ease; }
        .db-link:hover { background: var(--ui-hover); color: var(--ui-text) !important; }
        .db-fill { flex: 1 1 auto; min-height: 0; }
        .db-sub { color: var(--ui-muted); font-size: 12px; }
        .db-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; flex: none; }

        /* ---------- KPI cards: big figure, mono meta line, tilted 3D card art ---------- */
        .db { --db-mono: "Geist Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
              --db-card-bg: linear-gradient(180deg, #FFFFFF 0%, #FBFBFD 100%); --db-art-a: #FFFFFF; --db-art-b: #F1F1F6; --db-art-shadow: rgba(14,15,44,.16); }
        html[data-bs-theme="dark"] .db { --db-card-bg: linear-gradient(160deg, #222224 0%, #1C1C1E 55%, #1A1A1C 100%);
              --db-art-a: #2B2B2E; --db-art-b: #1E1E20; --db-art-shadow: rgba(0,0,0,.6); }
        .db-kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
        .db-kpi { position: relative; overflow: hidden; isolation: isolate; display: block; padding: 18px 20px 16px; min-height: 150px;
            background: var(--db-card-bg); border: 1px solid var(--ui-border); border-radius: var(--db-radius); box-shadow: var(--ui-shadow-sm);
            color: var(--ui-text); text-decoration: none !important; transition: border-color .2s ease, box-shadow .2s ease; }
        .db-kpi:hover { border-color: var(--ui-border-strong); box-shadow: var(--ui-shadow); color: var(--ui-text); }
        .db-kpi-label { position: relative; z-index: 2; font-size: 14px; font-weight: 400; color: var(--ui-text-2); padding-right: 64px; }
        .db-kpi-num { position: relative; z-index: 2; font-size: 36px; font-weight: 500; letter-spacing: -.04em; line-height: 1.1; margin: 10px 0 12px; color: var(--ui-text); }
        .db-kpi-trend { position: relative; z-index: 2; font-family: var(--db-mono); font-size: 12px; letter-spacing: .01em; color: var(--ui-muted);
            padding-right: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-kpi-trend b { font-weight: 500; margin-right: 4px; color: var(--ui-muted); }
        .db-kpi-trend.good b { color: var(--ui-green); }
        .db-kpi-trend.bad b { color: var(--ui-red); }
        /* the art: two tilted back cards + the front tile carrying the icon */
        .db-kpi-icon { position: absolute; right: 34px; bottom: -20px; width: 76px; height: 90px; z-index: 1; border-radius: 14px;
            transform: rotate(-14deg); background: linear-gradient(160deg, var(--db-art-a) 0%, var(--db-art-b) 100%);
            border: 1px solid var(--ui-border-strong); color: color-mix(in srgb, var(--kpi) 75%, var(--ui-text-2));
            box-shadow: -10px 12px 22px -12px var(--db-art-shadow), inset 0 1px 0 rgba(255,255,255,.10);
            display: flex; align-items: center; justify-content: center; transition: transform .35s cubic-bezier(.34,1.36,.64,1); }
        .db-kpi-icon svg { width: 26px; height: 26px; }
        .db-kpi::before, .db-kpi::after { content: ""; position: absolute; z-index: 0; border-radius: 14px; width: 76px; height: 90px; bottom: -30px; right: 2px;
            background: linear-gradient(160deg, var(--db-art-a) 0%, var(--db-art-b) 100%); border: 1px solid var(--ui-border);
            transform: rotate(10deg); opacity: .85; transition: transform .35s cubic-bezier(.34,1.36,.64,1); }
        .db-kpi::before { background-image: linear-gradient(160deg, var(--db-art-a) 0%, var(--db-art-b) 100%), repeating-linear-gradient(0deg, transparent 0 9px, var(--ui-border) 9px 10px); }
        .db-kpi::after { right: 66px; bottom: -50px; transform: rotate(-28deg); opacity: .5; }
        /* the one highlighted card: sidebar graphite, white type, a touch of brand orange */
        .db-kpi.hero { border-color: transparent; color: #fff;
            background: radial-gradient(90% 120% at 100% 100%, rgba(255, 122, 51, .22) 0%, transparent 60%),
                        radial-gradient(120% 140% at 0% 0%, #2A2C36 0%, transparent 55%),
                        linear-gradient(160deg, #1D1F27 0%, #15161C 60%, #101116 100%);
            box-shadow: 0 1px 2px rgba(10, 11, 16, .25), 0 14px 30px -16px rgba(10, 11, 16, .55), inset 0 1px 0 rgba(255,255,255,.06); }
        .db-kpi.hero:hover { border-color: transparent; color: #fff; box-shadow: 0 1px 2px rgba(10, 11, 16, .25), 0 18px 34px -16px rgba(10, 11, 16, .65), inset 0 1px 0 rgba(255,255,255,.06); }
        .db-kpi.hero .db-kpi-label { color: rgba(255,255,255,.72); }
        .db-kpi.hero .db-kpi-num { color: #fff; }
        .db-kpi.hero .db-kpi-trend { color: rgba(255,255,255,.62); }
        .db-kpi.hero .db-kpi-trend b { display: inline-block; padding: 1px 6px; border-radius: 6px; background: rgba(255, 122, 51, .18); color: #FF9A5C; }
        .db-kpi.hero .db-kpi-icon { background: linear-gradient(160deg, rgba(255, 138, 69, .30), rgba(255, 122, 51, .10)); border-color: rgba(255, 138, 69, .45);
            color: #FF9A5C; box-shadow: -10px 12px 22px -12px rgba(0, 0, 0, .7), inset 0 1px 0 rgba(255,255,255,.12); backdrop-filter: blur(2px); }
        .db-kpi.hero::before, .db-kpi.hero::after { background: linear-gradient(160deg, rgba(255,255,255,.08), rgba(255,255,255,.02)); border-color: rgba(255,255,255,.10); }
        /* dark mode: same charcoal as its neighbours, a shade richer; the orange icon marks it out (no glow) */
        html[data-bs-theme="dark"] .db-kpi.hero {
            background: linear-gradient(160deg, #262628 0%, #1E1E20 55%, #1A1A1C 100%);
            box-shadow: 0 0 0 1px var(--ui-border); }
        html[data-bs-theme="dark"] .db-kpi.hero:hover { box-shadow: 0 0 0 1px var(--ui-border-strong); }
        html[data-bs-theme="dark"] .db-kpi.hero::before, html[data-bs-theme="dark"] .db-kpi.hero::after { background: linear-gradient(160deg, rgba(255,255,255,.05), rgba(255,255,255,.015)); border-color: rgba(255,255,255,.07); }
        html[data-bs-theme="dark"] .db-kpi.hero .db-kpi-icon { box-shadow: -10px 12px 22px -12px rgba(0, 0, 0, .7); }
        /* 'orange' variant: full brand orange in both themes (switch with $heroStyle) */
        .db-kpi.hero.hero-orange, html[data-bs-theme="dark"] .db-kpi.hero.hero-orange {
            background: radial-gradient(120% 140% at 0% 0%, #FF9454 0%, transparent 55%), linear-gradient(150deg, #F2722E 0%, #E35B16 60%, #D24E0C 100%);
            box-shadow: 0 1px 2px rgba(150, 50, 0, .2), 0 14px 30px -16px rgba(226, 88, 22, .55); }
        .db-kpi.hero.hero-orange:hover, html[data-bs-theme="dark"] .db-kpi.hero.hero-orange:hover { box-shadow: 0 1px 2px rgba(150, 50, 0, .2), 0 18px 34px -16px rgba(226, 88, 22, .65); }
        .db-kpi.hero.hero-orange .db-kpi-label { color: rgba(255,255,255,.88); }
        .db-kpi.hero.hero-orange .db-kpi-trend { color: rgba(255,255,255,.9); }
        .db-kpi.hero.hero-orange .db-kpi-trend b { background: rgba(255,255,255,.2); color: #fff; }
        .db-kpi.hero.hero-orange .db-kpi-icon, html[data-bs-theme="dark"] .db-kpi.hero.hero-orange .db-kpi-icon {
            background: linear-gradient(160deg, rgba(255,255,255,.34), rgba(255,255,255,.12)); border-color: rgba(255,255,255,.42); color: #fff;
            box-shadow: -10px 12px 22px -12px rgba(120, 35, 0, .55), inset 0 1px 0 rgba(255,255,255,.35); }
        .db-kpi.hero.hero-orange::before, .db-kpi.hero.hero-orange::after,
        html[data-bs-theme="dark"] .db-kpi.hero.hero-orange::before, html[data-bs-theme="dark"] .db-kpi.hero.hero-orange::after {
            background: linear-gradient(160deg, rgba(255,255,255,.22), rgba(255,255,255,.06)); border-color: rgba(255,255,255,.25); }
        .db-kpi:hover .db-kpi-icon { transform: rotate(-8deg) translateY(-4px); }
        .db-kpi:hover::before { transform: rotate(14deg) translateY(-2px); }
        /* narrow cards: drop the art so the label and trend keep their room */
        @media (max-width: 1279.98px) {
            .db-kpi-icon, .db-kpi::before, .db-kpi::after { display: none; }
            .db-kpi-label, .db-kpi-trend { padding-right: 0; }
            .db-kpi { min-height: 0; }
        }
        /* phones: the same three, side by side */
        @media (max-width: 575.98px) {
            .db-kpis { gap: 8px; margin-bottom: 12px; }
            .db-kpi { padding: 12px 10px; border-radius: 14px; }
            .db-kpi-label { font-size: clamp(10px, 3vw, 12.5px); white-space: nowrap; letter-spacing: -.02em; }
            .db-kpi-num { font-size: 26px; margin: 6px 0; }
            .db-kpi-trend { font-family: inherit; font-size: clamp(10px, 2.9vw, 12px); letter-spacing: -.01em; line-height: 1.4; white-space: normal; }
            .db-kpi-trend b, .db-kpi.hero .db-kpi-trend b { margin-right: 3px; padding: 0; background: none; }
        }

        /* ---------- work progress: four equal columns, one per job type ---------- */
        .db-prog { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 0 -20px -20px; border-top: 1px solid var(--ui-border); }
        .db-prog-item { position: relative; display: flex; flex-direction: column; min-width: 0; padding: 20px 20px 0; transition: background-color .15s ease; }
        .db-prog-item + .db-prog-item { border-left: 1px solid var(--ui-border); }
        .db-prog-item:hover { background: color-mix(in srgb, var(--ui-text) 2%, transparent); }
        .db-prog-item:first-child { border-bottom-left-radius: var(--db-radius); }
        .db-prog-item:last-child { border-bottom-right-radius: var(--db-radius); }
        .db-prog-name { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; line-height: 20px; color: var(--ui-text) !important; text-decoration: none !important; }
        .db-prog-name::after { content: ""; position: absolute; inset: 0; } /* the whole column is the link */
        .db-prog-name .ui-icon { color: var(--ui-muted); flex: none; }
        .db-prog-name .ui-icon:last-child { margin-left: auto; }
        .db-prog-fig { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin: 12px 0; white-space: nowrap; }
        .db-prog-fig strong { font-size: 34px; font-weight: 500; letter-spacing: -.04em; line-height: 1; color: var(--ui-text); }
        .db-prog-fig span { font-size: 13px; color: var(--ui-muted); }
        .db-prog-fig span b { font-weight: 600; color: var(--ui-text); }
        .db-prog-bar { display: flex; gap: 2px; height: 6px; border-radius: 99px; background: var(--db-track); overflow: hidden; }
        .db-prog-bar i { display: block; min-width: 4px; }
        .db-prog .s-done { background: var(--st-done); }
        .db-prog .s-active { background: var(--st-active); }
        .db-prog .s-waiting { background: var(--st-todo); }
        .db-prog .s-overdue { background: var(--st-late); }
        .db-prog-rows { display: grid; row-gap: 10px; margin: 16px 0 18px; }
        .db-prog-rows div { display: flex; align-items: center; gap: 10px; font-size: 13px; line-height: 20px; color: var(--ui-text-2); white-space: nowrap; }
        .db-prog-rows i { width: 8px; height: 8px; border-radius: 50%; flex: none; }
        .db-prog-rows b { margin-left: auto; font-weight: 600; color: var(--ui-text); }
        .db-prog-rows .zero, .db-prog-rows .zero b { color: var(--ui-muted); font-weight: 400; }
        .db-prog-rows .zero i { opacity: .45; }
        /* footer line: same height and edge in every column */
        .db-prog-note { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: auto; height: 44px;
            border-top: 1px solid var(--ui-border); font-size: 12.5px; color: var(--ui-muted) !important; text-decoration: none !important; white-space: nowrap; }
        .db-prog-note b { font-weight: 600; color: var(--ui-text); }
        a.db-prog-note:hover { color: var(--ui-text) !important; }
        @media (max-width: 1199.98px) {
            .db-prog { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .db-prog-item:nth-child(3) { border-left: 0; border-bottom-left-radius: var(--db-radius); }
            .db-prog-item:nth-child(n+3) { border-top: 1px solid var(--ui-border); }
            .db-prog-item:first-child { border-bottom-left-radius: 0; }
        }
        @media (max-width: 575.98px) {
            .db-prog { grid-template-columns: minmax(0, 1fr); }
            .db-prog-item { padding-top: 16px; }
            .db-prog-item + .db-prog-item { border-left: 0; border-top: 1px solid var(--ui-border); }
            .db-prog-item:nth-child(3) { border-bottom-left-radius: 0; }
            .db-prog-item:last-child { border-bottom-left-radius: var(--db-radius); }
            .db-prog-fig strong { font-size: 30px; }
            /* two by two keeps four job types short enough to scan */
            .db-prog-rows { grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 28px; margin: 14px 0; }
        }

        /* ---------- units by type: gauge ---------- */
        .db-gauge { position: relative; width: min(100%, 224px); margin: 0 auto 6px; }
        .db-gauge svg { display: block; width: 100%; height: auto; overflow: visible; }
        .db-gauge-mid { position: absolute; left: 0; right: 0; bottom: 2px; text-align: center; }
        .db-gauge-mid strong { display: block; font-size: 32px; font-weight: 600; letter-spacing: -0.03em; line-height: 1; color: var(--ui-text); }
        .db-gauge-mid span { display: block; font-size: 12px; color: var(--ui-muted); margin-top: 6px; }
        .db-avail { display: flex; justify-content: center; margin-bottom: 14px; }
        .db-avail span { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 99px; }
        .db-avail .good { color: var(--ui-green); background: var(--ui-green-soft); }
        .db-avail .bad { color: var(--ui-red); background: var(--ui-red-soft); }
        .db-legend-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
        .db-legend-tbl td { padding: 7px 0; border-top: 1px solid var(--ui-border); color: var(--ui-text-2); }
        .db-legend-tbl td:first-child { display: flex; align-items: center; gap: 9px; }
        .db-legend-tbl td.num { text-align: right; color: var(--ui-text); font-weight: 600; width: 50px; }
        .db-legend-tbl td.pct { text-align: right; color: var(--ui-muted); width: 52px; font-size: 12px; }
        .db-sq { width: 10px; height: 10px; border-radius: 3px; flex: none; }

        /* ---------- units by engineer: workload rows (stack cleanly at any card width) ---------- */
        .db-wl-head { display: flex; justify-content: space-between; padding: 8px 12px; border-radius: 10px; background: var(--db-panel);
            border: 1px solid var(--ui-border); color: var(--ui-muted); font-size: 11.5px; font-weight: 500; margin-bottom: 2px; }
        .db-wl-row { display: grid; grid-template-columns: 32px minmax(0, 1fr) auto; column-gap: 12px; row-gap: 9px; align-items: center;
            padding: 12px 2px; border-bottom: 1px solid var(--ui-border); }
        .db-wl-row:last-child { border-bottom: 0; }
        .db-wl-row img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
        .db-wl-who { min-width: 0; }
        .db-wl-who span, .db-wl-who small { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-wl-who span { font-size: 13px; font-weight: 600; color: var(--ui-text); }
        .db-wl-who small { font-size: 12px; color: var(--ui-muted); margin-top: 1px; }
        .db-wl-bar { grid-column: 2 / -1; height: 6px; border-radius: 99px; background: var(--db-track); overflow: hidden; }
        .db-wl-bar i { display: block; height: 100%; border-radius: 99px; background: var(--db-c6); }
        .db-load { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 600; padding: 2px 8px; border-radius: 99px; white-space: nowrap; }
        .db-load::before { content: ""; width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
        .db-load.good { color: var(--ui-green); background: var(--ui-green-soft); }
        .db-load.warn { color: var(--ui-amber); background: var(--ui-amber-soft); }
        .db-load.flat { color: var(--ui-text-2); background: var(--ui-hover); }
        .db-wl-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 12px; margin-top: 14px; padding-top: 12px;
            border-top: 1px dashed var(--ui-border-strong); font-size: 12px; color: var(--ui-muted); }
        .db-wl-foot span { white-space: nowrap; }
        .db-wl-foot b { color: var(--ui-text); font-weight: 600; }

        /* ---------- calendar ---------- */
        .db-cal-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
        .db-cal-month { font-size: 13.5px; font-weight: 600; color: var(--ui-text); }
        .db-cal-arrows { display: flex; gap: 4px; }
        .db-cal-arrows a, .db-cal-arrows span { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
            color: var(--ui-text-2); border: 1px solid var(--ui-border); transition: background-color .15s ease; }
        .db-cal-arrows a:hover { background: var(--ui-hover); color: var(--ui-text); }
        .db-cal-arrows span { opacity: .4; }
        .db-cal { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .db-cal th { font-size: 11px; font-weight: 500; color: var(--ui-muted); text-align: center; padding: 6px 0 8px; }
        .db-cal td { text-align: center; padding: 2px 0; }
        .db-cal-day { position: relative; width: 32px; height: 32px; margin: 0 auto; border-radius: 9px; display: flex; align-items: center; justify-content: center;
            font-size: 12.5px; font-weight: 500; color: var(--ui-text-2); }
        .db-cal-day.out { opacity: .35; }
        .db-cal-day.today { background: var(--db-c2); color: #fff; font-weight: 600; box-shadow: 0 6px 14px -6px rgba(226, 88, 22, .6); }
        .db-cal-day.has-bd { cursor: pointer; color: var(--ui-text); font-weight: 600; transition: background-color .15s ease; }
        .db-cal-day.today.has-bd { color: #fff; }
        .db-cal-day.today.has-bd::after { background: #fff; }
        .db-cal-day.has-bd::after { content: ""; position: absolute; bottom: 3px; left: 50%; width: 4px; height: 4px; margin-left: -2px; border-radius: 50%; background: var(--ui-red); }
        .db-cal-day.has-bd:not(.today):hover { background: var(--ui-hover); }
        .db-cal-key { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--ui-muted); white-space: nowrap; }

        /* ---------- breakdown chart ---------- */
        .db-bd-tools { display: flex; gap: 8px; margin-bottom: 16px; }
        .db-bd-tools .form-select { height: 36px; border-radius: 10px; font-size: 13px; }
        .db-btn-ghost { height: 36px; padding: 0 14px; border-radius: 10px; font-size: 13px; font-weight: 600; white-space: nowrap;
            background: var(--ui-surface); color: var(--ui-text); border: 1px solid var(--ui-border-strong); transition: background-color .15s ease; }
        .db-btn-ghost:hover { background: var(--ui-hover); }
        .db-total { display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 99px; font-size: 12px; font-weight: 600; white-space: nowrap;
            background: var(--db-panel); border: 1px solid var(--ui-border); color: var(--ui-text-2); }
        .db-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-bottom: 14px; font-size: 12px; color: var(--ui-text-2); }
        .db-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .db-legend i { width: 8px; height: 8px; border-radius: 2px; }
        .db-chart { display: grid; grid-template-columns: 24px minmax(0, 1fr); gap: 8px; height: 220px; }
        /* side by side with Live Activity: the chart grows to fill its card, so both cards end level with no empty gap */
        @media (min-width: 1200px) { .db-chart { flex: 1 1 auto; height: auto; min-height: 220px; } }
        .db-chart-y { display: flex; flex-direction: column; justify-content: space-between; font-size: 11px; color: var(--ui-muted); text-align: right; padding-bottom: 20px; }
        .db-chart-y span { line-height: 1; }
        .db-chart-plot { position: relative; display: flex; align-items: flex-end; gap: 3px; padding-bottom: 20px;
            background: repeating-linear-gradient(to bottom, var(--ui-border) 0 1px, transparent 1px 25%) 0 0 / 100% calc(100% - 20px) no-repeat; }
        .db-bar { position: relative; flex: 1 1 0; height: 100%; display: flex; flex-direction: column-reverse; gap: 1px; border-radius: 4px; }
        .db-bar i { display: block; width: 100%; border-radius: 3px; min-height: 3px; }
        .db-bar.has { cursor: pointer; }
        .db-bar.has:hover { background: color-mix(in srgb, var(--ui-text) 4%, transparent); }
        .db-bar-x { position: absolute; bottom: -20px; left: 50%; transform: translateX(-50%); font-size: 10.5px; color: var(--ui-muted); }
        .db-bar.today .db-bar-x { color: var(--ui-text); font-weight: 600; }
        .db-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 10px; padding: 40px 0; color: var(--ui-muted); font-size: 13px; }
        .db-empty .db-chip { width: 44px; height: 44px; border-radius: 12px; color: var(--ui-green); }

        /* ---------- live activity ---------- */
        .db-live-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); background: var(--db-panel); border: 1px solid var(--ui-border);
            border-radius: 12px; margin-bottom: 16px; }
        .db-live-stats > div { padding: 12px 14px; min-width: 0; }
        .db-live-stats > div + div { border-left: 1px solid var(--ui-border); }
        @media (max-width: 1599.98px) {
            .db-live-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .db-live-stats > div:nth-child(4) { border-left: 0; }
            .db-live-stats > div:nth-child(n+4) { border-top: 1px solid var(--ui-border); }
        }
        @media (max-width: 575.98px) {
            .db-live-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .db-live-stats > div:nth-child(n) { border-left: 1px solid var(--ui-border); border-top: 0; }
            .db-live-stats > div:nth-child(odd) { border-left: 0; }
            .db-live-stats > div:nth-child(n+3) { border-top: 1px solid var(--ui-border); }
            /* card headers: "View all" becomes a compact arrow button so long titles keep their room */
            .db-link { font-size: 0; width: 32px; height: 32px; padding: 0; justify-content: center; border: 1px solid var(--ui-border); flex: none; }
            .db-card-title { white-space: normal; }
        }
        .db-live-label { display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: var(--ui-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-live-num { display: flex; align-items: center; gap: 8px; font-size: 19px; font-weight: 600; color: var(--ui-text); margin-top: 3px; letter-spacing: -0.01em; }
        .db-leave-note { font-size: 11px; font-weight: 600; color: var(--ui-text-2); background: var(--ui-hover); border-radius: 6px; padding: 2px 6px; letter-spacing: 0; }

        .db-live-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
        .db-live-table thead th { background: var(--db-panel); color: var(--ui-muted); font-size: 11.5px; font-weight: 500; padding: 9px 12px; white-space: nowrap;
            border-top: 1px solid var(--ui-border); border-bottom: 1px solid var(--ui-border); }
        .db-live-table thead th:first-child { border-left: 1px solid var(--ui-border); border-radius: 10px 0 0 10px; }
        .db-live-table thead th:last-child { border-right: 1px solid var(--ui-border); border-radius: 0 10px 10px 0; }
        .db-live-table tbody td { padding: 11px 12px; color: var(--ui-text-2); border-bottom: 1px solid var(--ui-border); vertical-align: middle; }
        .db-live-table tbody tr:last-child td { border-bottom: 0; }
        .db-live-table tbody tr:hover td { background: color-mix(in srgb, var(--ui-text) 2.5%, transparent); }
        .db-row-done td { opacity: .7; }
        .db-row-leave td { opacity: .6; }
        .db-unit-ic { width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; flex: none;
            background: var(--db-panel); border: 1px solid var(--ui-border); }
        .db-unit-name { font-weight: 600; color: var(--ui-text); }
        .db-type-pill { display: inline-flex; align-items: center; height: 22px; padding: 0 9px; font-size: 11.5px; font-weight: 600 !important; line-height: 1; white-space: nowrap; }
        .db-avatar { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; flex: none; }
        .db-status { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: var(--ui-text-2); white-space: nowrap; }
        .db-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .db-st-progress { color: var(--st-active); }
        .db-st-pending { color: var(--ui-muted); }
        .db-st-leave::before { background: var(--ui-violet); }
        .db-row-link { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ui-muted); }
        .db-row-link:hover { background: var(--ui-hover); color: var(--ui-text); }
        .db-idle-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin: 22px 0 12px; padding-top: 18px; border-top: 1px solid var(--ui-border); }
        .db-idle-title { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; color: var(--ui-text); margin-bottom: 2px; }
        .db-idle-title .ui-icon { color: var(--ui-muted); }
        .db-idle-side { text-align: right; white-space: nowrap; flex: none; }
        .db-idle-side a { color: var(--ui-text-2); }
        @media (max-width: 575.98px) {
            .db-idle-head { flex-direction: column; align-items: stretch; }
            .db-idle-side { display: flex; align-items: baseline; justify-content: space-between; text-align: left; }
        }
        .db-idle-total { font-size: 20px; font-weight: 600; color: var(--ui-text); letter-spacing: -0.01em; }
        .db-gap { display: inline-block; font-size: 11.5px; color: var(--ui-text-2); background: var(--db-panel); border: 1px solid var(--ui-border);
            border-radius: 6px; padding: 1px 7px; margin: 1px 4px 1px 0; white-space: nowrap; }

        /* ---------- breakdown modal ---------- */
        .bd-modal-table { width: 100%; font-size: 13px; }
        .bd-modal-table th { color: var(--ui-muted); font-weight: 500; font-size: 12px; padding: 8px; border-bottom: 1px solid var(--ui-border); }
        .bd-modal-table td { padding: 10px 8px; border-bottom: 1px solid var(--ui-border); vertical-align: top; color: var(--ui-text-2); }
        .bd-modal-table tr:last-child td { border-bottom: 0; }
    </style>

    <div class="db">
        {{-- Header --}}
        <div class="db-head">
            <div>
                <div class="db-eyebrow">{{ now()->format('l, j F') }}</div>
                <h3 class="db-greet">{{ $greeting }}, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</h3>
                <p class="db-greet-sub">Here's what's happening across your {{ number_format($kpi['projects']) }} live {{ \Illuminate\Support\Str::plural('project', $kpi['projects']) }} today.</p>
            </div>
            <div class="db-tools">
                <form method="GET" action="{{ route('dashboard') }}" class="db-month m-0">
                    <select name="month" class="form-select" onchange="this.form.submit()" aria-label="Month">
                        @foreach ($monthOptions as $value => $label)
                            <option value="{{ $value }}" {{ $monthStart->format('Y-m') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="db-clock">
                    <x-ui-icon name="calendar" size="16" />
                    <span class="db-clock-date">{{ now()->format('D, d M Y') }}</span>
                    <span class="db-clock-sep"></span>
                    <b id="dbClock">{{ now()->format('h:i A') }}</b>
                    <span class="db-pulse" title="Live"></span>
                </div>
            </div>
        </div>

        {{-- KPI cards --}}
        <div class="db-kpis">
            @foreach ($kpiCards as $card)
                @php [$pre, $bold, $post, $tone] = $card['trend']; @endphp
                <a href="{{ $card['url'] }}" class="db-kpi {{ ! empty($card['hero']) ? 'hero hero-' . $heroStyle : '' }}" style="--kpi: {{ $card['color'] }};">
                    <div class="db-kpi-icon"><x-ui-icon :name="$card['icon']" size="26" /></div>
                    <div class="db-kpi-label">{{ $card['label'] }}</div>
                    <div class="db-kpi-num">{{ $card['value'] }}</div>
                    <div class="db-kpi-trend {{ $tone }}">@if ($bold !== '')<b>{{ $bold }}</b>@endif{{ $post }}</div>
                </a>
            @endforeach
        </div>

        {{-- Work progress --}}
        <div class="db-card mb-3" style="height: auto;">
            <div class="db-card-head">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="db-chip"><x-ui-icon name="check-circle" size="16" /></span>
                    <div class="min-w-0">
                        <p class="db-card-title">Work Progress</p>
                        <div class="db-card-sub"><span class="d-none d-sm-inline">Work scheduled in</span> {{ $monthStart->format('F Y') }}</div>
                    </div>
                </div>
                <span class="db-total">{{ number_format($progressTotal) }} total<span class="d-none d-sm-inline">&nbsp;· {{ number_format($progressDone) }} done</span></span>
            </div>
            <div class="db-prog">
                @foreach ($progressMeta as $key => [$label, $icon, $url])
                    @php
                        $p = $progress[$key];
                        [$noteCount, $noteText, $noteUrl] = $progressNote($key);
                    @endphp
                    <div class="db-prog-item">
                        <a href="{{ $url }}" class="db-prog-name"><x-ui-icon :name="$icon" size="16" /> {{ $label }} <x-ui-icon name="chevron-right" size="14" /></a>
                        <div class="db-prog-fig">
                            <strong>{{ number_format($p['total']) }}</strong>
                            <span>@if ($p['total'])<b>{{ floor($p['done'] / $p['total'] * 100) }}%</b> done @else None {{ $inMonth }} @endif</span>
                        </div>
                        <div class="db-prog-bar">
                            @foreach ($progressSegments as $segment => $segmentLabel)
                                @if ($p[$segment])<i class="s-{{ $segment }}" style="flex: {{ $p[$segment] }} 1 0;"></i>@endif
                            @endforeach
                        </div>
                        <div class="db-prog-rows">
                            @foreach ($progressSegments as $segment => $segmentLabel)
                                <div class="{{ $p[$segment] ? '' : 'zero' }}"><i class="s-{{ $segment }}"></i>{{ $segmentLabel }}<b>{{ number_format($p[$segment]) }}</b></div>
                            @endforeach
                        </div>
                        @if ($noteCount)
                            <a href="{{ $noteUrl }}" class="db-prog-note"><span><b>{{ number_format($noteCount) }}</b> {{ $noteText }}</span><x-ui-icon name="chevron-right" size="14" /></a>
                        @else
                            <span class="db-prog-note">{{ $key === 'ppm' ? 'All units scheduled' : 'Nothing left open' }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Units by type · Units by engineer · Calendar --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-4 col-md-6">
                <div class="db-card">
                    <div class="db-card-head">
                        <p class="db-card-title"><span class="db-chip"><x-ui-icon name="pie" size="16" /></span> Units by Type</p>
                        <a href="{{ route('admin.contracts.index') }}" class="db-link">View all <x-ui-icon name="chevron-right" size="14" /></a>
                    </div>
                    @if ($unitTypes->isEmpty())
                        <div class="db-fill db-empty"><span>No units yet.</span></div>
                    @else
                        <div class="db-fill d-flex flex-column justify-content-center">
                            <div class="db-gauge">
                                <svg viewBox="0 0 200 108" aria-hidden="true">
                                    <path d="M14 100 A86 86 0 0 1 186 100" pathLength="100" fill="none" stroke="var(--db-track)" stroke-width="18"></path>
                                    @foreach ($gauge as $seg)
                                        <path d="M14 100 A86 86 0 0 1 186 100" pathLength="100" fill="none" stroke="{{ $seg['color'] }}" stroke-width="18"
                                            stroke-dasharray="{{ $seg['len'] }} 200" stroke-dashoffset="{{ $seg['offset'] }}"></path>
                                    @endforeach
                                </svg>
                                <div class="db-gauge-mid">
                                    <strong>{{ number_format($kpi['units']) }}</strong>
                                    <span>total units</span>
                                </div>
                            </div>
                            <div class="db-avail">
                                @if ($kpi['shutdown'])
                                    <span class="bad"><span class="db-dot" style="background: currentColor;"></span>{{ $kpi['shutdown'] }} shut down · {{ $workingPct }}% available</span>
                                @else
                                    <span class="good"><span class="db-dot" style="background: currentColor;"></span>All {{ number_format($working) }} working · {{ $workingPct }}% available</span>
                                @endif
                            </div>
                            <table class="db-legend-tbl">
                                @foreach ($unitTypes as $type => $total)
                                    <tr>
                                        <td><span class="db-sq" style="background: {{ $typeColors[$loop->index % count($typeColors)] }};"></span>{{ $type }}</td>
                                        <td class="num">{{ $total }}</td>
                                        <td class="pct">{{ round($total / $donutTotal * 100) }}%</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-xl-4 col-md-6">
                <div class="db-card">
                    <div class="db-card-head">
                        <p class="db-card-title"><span class="db-chip"><x-ui-icon name="users" size="16" /></span> Engineer Workload</p>
                        <a href="{{ route('admin.team.index') }}" class="db-link">View all <x-ui-icon name="chevron-right" size="14" /></a>
                    </div>
                    @if ($unitsByEngineer->isEmpty())
                        <div class="db-fill db-empty"><span>No units assigned to engineers yet.</span></div>
                    @else
                        <div class="db-fill">
                            <div class="db-wl-head"><span>Engineer</span><span>Load</span></div>
                            @foreach ($unitsByEngineer as $engineer)
                                @php [$loadLabel, $loadClass] = $loadOf($engineer); @endphp
                                <div class="db-wl-row">
                                    <img src="{{ user_avatar($engineer->image_path, $engineer->name) }}" alt="">
                                    <div class="db-wl-who">
                                        <span>{{ $engineer->name }}</span>
                                        <small>{{ number_format($engineer->total) }} {{ \Illuminate\Support\Str::plural('unit', $engineer->total) }} · {{ round($engineer->total / $engTotal * 100) }}%</small>
                                    </div>
                                    <span class="db-load {{ $loadClass }}">{{ $loadLabel }}</span>
                                    <div class="db-wl-bar" title="{{ round($engineer->total / $engTotal * 100) }}% of units"><i style="width: {{ round($engineer->total / $engMax * 100) }}%;{{ $loop->first ? ' background: var(--db-c2);' : '' }}"></i></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="db-wl-foot">
                            <span><b>{{ $engineerCount }}</b> {{ \Illuminate\Support\Str::plural('engineer', $engineerCount) }} · <b>{{ number_format($assignedUnits) }}</b> units</span>
                            <span>Avg <b>{{ round($engAvg) }}</b> per engineer</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-xl-4 col-md-12">
                <div class="db-card">
                    <div class="db-card-head">
                        <p class="db-card-title"><span class="db-chip"><x-ui-icon name="calendar" size="16" /></span> Calendar</p>
                        <span class="db-cal-key"><span class="db-dot" style="background: var(--ui-red);"></span> Breakdown day</span>
                    </div>
                    <div class="db-cal-nav">
                        <span class="db-cal-month">{{ $monthStart->format('F Y') }}</span>
                        <div class="db-cal-arrows">
                            <a href="{{ route('dashboard', ['month' => $prevMonth]) }}" aria-label="Previous month"><x-ui-icon name="chevron-left" size="16" /></a>
                            @if ($canGoNext)
                                <a href="{{ route('dashboard', ['month' => $nextMonth->format('Y-m')]) }}" aria-label="Next month"><x-ui-icon name="chevron-right" size="16" /></a>
                            @else
                                <span><x-ui-icon name="chevron-right" size="16" /></span>
                            @endif
                        </div>
                    </div>
                    <table class="db-cal">
                        <thead><tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<th>{{ $d }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($calendar as $week)
                                <tr>
                                    @foreach ($week as $day)
                                        <td>
                                            <div class="db-cal-day {{ $day['inMonth'] ? '' : 'out' }} {{ $day['isToday'] ? 'today' : '' }} {{ $day['breakdowns'] ? 'has-bd' : '' }}"
                                                @if ($day['breakdowns']) data-date="{{ $day['date']->toDateString() }}" title="{{ $day['breakdowns'] }} breakdown(s) — click for causes" @endif>
                                                {{ $day['date']->day }}
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Live activity · Breakdown summary --}}
        <div class="row g-3">
            <div class="col-xl-7">
                <div class="db-card">
                    <div class="db-card-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="db-chip"><x-ui-icon name="activity" size="16" /></span>
                            <div class="min-w-0">
                                <p class="db-card-title">Live Maintenance Activity <span class="db-pulse"></span></p>
                                <div class="db-card-sub">Today's work across all units</div>
                            </div>
                        </div>
                        <a href="{{ route('admin.tracking.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}" class="db-link">View all <x-ui-icon name="chevron-right" size="14" /></a>
                    </div>
                    <div id="liveActivity">
                        @include('dashboard._live', ['live' => $live])
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="db-card">
                    <div class="db-card-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="db-chip"><x-ui-icon name="bar-chart" size="16" /></span>
                            <div class="min-w-0">
                                <p class="db-card-title">Breakdown Summary</p>
                                <div class="db-card-sub">Breakdowns per day in {{ $monthStart->format('F') }}@unless (is_null($breakdownTrend)) · {{ $breakdownTrend > 0 ? '+' : '' }}{{ $breakdownTrend }}% vs previous month @endunless</div>
                            </div>
                        </div>
                        <span class="db-total">Total {{ $breakdownSummary['total'] }}</span>
                    </div>
                    <div class="db-bd-tools">
                        <select id="bdDaySelect" class="form-select" aria-label="Day">
                            <option value="">Pick a day…</option>
                            @foreach ($breakdownSummary['dates'] as $i => $date)
                                @if ($dayTotals[$i] > 0)
                                    <option value="{{ $date }}">{{ $breakdownSummary['labels'][$i] }} — {{ $dayTotals[$i] }} breakdown{{ $dayTotals[$i] > 1 ? 's' : '' }}</option>
                                @endif
                            @endforeach
                        </select>
                        <button type="button" id="bdDayBtn" class="db-btn-ghost">View causes</button>
                    </div>

                    @if ($breakdownSummary['total'] > 0)
                        <div class="db-legend">
                            @foreach ($series as $s)
                                <span><i style="background: {{ $causeColors[$loop->index % count($causeColors)] }};"></i>{{ $s['name'] }}</span>
                            @endforeach
                        </div>
                        <div class="db-chart">
                            <div class="db-chart-y">
                                @foreach ([$chartMax, $chartMax * 0.75, $chartMax * 0.5, $chartMax * 0.25, 0] as $tick)
                                    <span>{{ rtrim(rtrim(number_format($tick, 1), '0'), '.') }}</span>
                                @endforeach
                            </div>
                            <div class="db-chart-plot">
                                @foreach ($breakdownSummary['dates'] as $i => $date)
                                    @php
                                        $tip = $series->filter(fn ($s) => $s['data'][$i] > 0)->map(fn ($s) => $s['name'] . ': ' . $s['data'][$i])->implode("\n");
                                        $dayNum = $i + 1;
                                    @endphp
                                    <div class="db-bar {{ $dayTotals[$i] ? 'has' : '' }} {{ $date === now()->toDateString() ? 'today' : '' }}"
                                        @if ($dayTotals[$i]) data-date="{{ $date }}" title="{{ $breakdownSummary['labels'][$i] }} — {{ $dayTotals[$i] }} breakdown(s)&#10;{{ $tip }}" @endif>
                                        @foreach ($series as $s)
                                            @if ($s['data'][$i] > 0)
                                                <i style="height: {{ $s['data'][$i] / $chartMax * 100 }}%; background: {{ $causeColors[$loop->index % count($causeColors)] }};"></i>
                                            @endif
                                        @endforeach
                                        @if ($dayNum === 1 || $dayNum % 5 === 0)
                                            <span class="db-bar-x">{{ $dayNum }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="db-sub mt-3">Coloured by cause — click a bar to see that day's details.</div>
                    @else
                        <div class="db-fill db-empty">
                            <span class="db-chip"><x-ui-icon name="check-circle" size="22" /></span>
                            <span>No breakdowns recorded in {{ $monthStart->format('F Y') }}.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Daily Breakdown Details modal --}}
    <div class="modal fade" id="bdDayModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Breakdown Details</h5>
                        <div class="db-sub" id="bdDayTitle"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="bdDayBody"></div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ----- clock (Qatar time) -----
            const clock = document.getElementById('dbClock');
            const tick = () => clock.textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Qatar' });
            setInterval(tick, 15000);

            // ----- daily breakdown details -----
            const modalEl = document.getElementById('bdDayModal');
            const modal = window.bootstrap ? new bootstrap.Modal(modalEl) : null;
            const esc = v => { const d = document.createElement('div'); d.textContent = v ?? ''; return d.innerHTML; };

            window.openBreakdownDay = function(date) {
                if (!date || !modal) return;
                document.getElementById('bdDayTitle').textContent = 'Loading…';
                document.getElementById('bdDayBody').innerHTML = '<p class="text-muted mb-0">Loading…</p>';
                modal.show();

                fetch(`{{ route('admin.dashboard.breakdowns') }}?date=${date}`, { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(data => {
                        document.getElementById('bdDayTitle').textContent = `${data.date} — ${data.count} breakdown${data.count === 1 ? '' : 's'}`;
                        if (!data.count) {
                            document.getElementById('bdDayBody').innerHTML = '<p class="text-muted mb-0">No breakdowns on this day.</p>';
                            return;
                        }
                        document.getElementById('bdDayBody').innerHTML = `
                            <table class="bd-modal-table">
                                <thead><tr><th>Job</th><th>Unit / Project</th><th>Cause of Breakdown</th><th>Technician(s)</th><th>Status</th></tr></thead>
                                <tbody>${data.rows.map(r => `
                                    <tr>
                                        <td><a href="${r.url}" class="fw-semibold">${esc(r.code)}</a></td>
                                        <td><div class="db-unit-name">${esc(r.unit)}</div><div class="db-sub">${esc(r.project)}${r.location ? ' — ' + esc(r.location) : ''}</div></td>
                                        <td class="db-unit-name">${esc(r.cause)}</td>
                                        <td>${esc(r.technicians) || '—'}</td>
                                        <td>${esc(r.status)}${r.unit_status ? `<div class="db-sub" style="color:${r.unit_status === 'Shutdown' ? 'var(--ss-red)' : 'var(--ss-green)'}; font-weight:700;">${esc(r.unit_status)}</div>` : ''}</td>
                                    </tr>`).join('')}
                                </tbody>
                            </table>`;
                    });
            };

            document.getElementById('bdDayBtn').addEventListener('click', () => openBreakdownDay(document.getElementById('bdDaySelect').value));
            document.querySelectorAll('.db-cal-day.has-bd, .db-bar.has').forEach(el => el.addEventListener('click', () => openBreakdownDay(el.dataset.date)));

            // ----- live activity: refresh every minute -----
            setInterval(() => {
                if (document.hidden) return;
                fetch("{{ route('admin.dashboard.live') }}", { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.ok ? r.text() : null)
                    .then(html => { if (html) document.getElementById('liveActivity').innerHTML = html; });
            }, 60000);
        });
    </script>
@endsection
