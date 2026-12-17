@extends('layouts.vertical', ['subtitle' => 'Store Analytics'])

@section('content')
    <x-page-head parent="Stores" title="Analytics" sub="What the store holds, what it issued and what needs reordering" :export="true">
        <div class="st-tabs">
            @foreach ([3 => '3 months', 6 => '6 months', 12 => '12 months'] as $m => $label)
                <a href="{{ route('admin.stores.analytics', ['months' => $m]) }}" class="{{ $months === $m ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('admin.stores.inventory.index') }}" class="btn btn-outline-secondary btn-sm"><x-ui-icon name="package" size="15" /> Inventory</a>
    </x-page-head>
    @include('admin.stores._styles')

    <x-stats :items="[
        ['label' => 'Stock value', 'value' => number_format((float) $summary['value'], 2), 'unit' => 'QAR', 'icon' => 'package', 'tone' => 'green'],
        ['label' => 'Issued', 'value' => number_format((float) $summary['issued'], 2), 'unit' => 'QAR', 'icon' => 'shopping-cart', 'tone' => 'accent', 'note' => 'last ' . $months . ' months'],
        ['label' => 'Requests', 'value' => $summary['requests'], 'icon' => 'file-text', 'tone' => 'blue', 'note' => 'last ' . $months . ' months'],
        ['label' => 'To approve', 'value' => $summary['pending'], 'icon' => 'clock', 'tone' => 'amber', 'url' => route('admin.stores.requests.index', ['status' => 'pending']), 'title' => 'Open these requests'],
        ['label' => 'To issue', 'value' => $summary['to_issue'], 'icon' => 'shopping-cart', 'tone' => 'violet', 'url' => route('admin.stores.requests.index', ['status' => 'approved']), 'title' => 'Open these requests'],
        ['label' => 'Low stock', 'value' => $summary['low'], 'icon' => 'alert', 'tone' => 'red', 'url' => route('admin.stores.inventory.index', ['stock' => 'low']), 'title' => 'Open these items'],
    ]" />

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card st-card h-100">
                <div class="card-body">
                    <h6 class="mb-1">Material cost issued per month</h6>
                    <div class="st-sub mb-2">Value of parts handed over from the store (quantity × unit cost at the time of issue).</div>
                    <div id="trendChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card st-card h-100">
                <div class="card-body">
                    <h6 class="mb-3">Cost by project ({{ $months }} months)</h6>
                    @php $maxProject = max(1, (float) $byProject->max('cost')); @endphp
                    @forelse ($byProject as $row)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small">
                                <span class="st-name text-truncate" style="max-width: 65%;">{{ $row->name }}</span>
                                <span class="fw-bold">{{ money($row->cost) }}</span>
                            </div>
                            <div class="progress" style="height: 6px;"><div class="progress-bar" style="width: {{ round((float) $row->cost / $maxProject * 100) }}%; background:var(--ui-accent);"></div></div>
                            <div class="st-sub">{{ $row->requests }} {{ \Illuminate\Support\Str::plural('request', $row->requests) }}</div>
                        </div>
                    @empty
                        <div class="text-muted small py-4 text-center">Nothing issued in this period.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card st-card h-100">
                <div class="card-body">
                    <h6 class="mb-3">Most used parts ({{ $months }} months)</h6>
                    <div class="table-responsive">
                        <table class="st-table">
                            <thead><tr><th>Part</th><th class="text-end">Qty issued</th><th class="text-end">Cost</th></tr></thead>
                            <tbody>
                                @forelse ($topItems as $row)
                                    @php $it = $itemNames[$row->inventory_item_id] ?? null; @endphp
                                    <tr>
                                        <td>@if ($it)<a href="{{ route('admin.stores.inventory.show', $it->id) }}" class="st-name text-decoration-none">{{ $it->part_name }}</a><div class="st-sub">{{ $it->item_code }}</div>@else — @endif</td>
                                        <td class="text-end">{{ qty($row->qty) }} {{ optional($it)->unit }}</td>
                                        <td class="text-end fw-semibold">{{ money($row->cost) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">Nothing issued in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card st-card h-100">
                <div class="card-body">
                    <h6 class="mb-3">Low stock — reorder</h6>
                    <div class="table-responsive">
                        <table class="st-table">
                            <thead><tr><th>Part</th><th class="text-end">In stock</th><th class="text-end">Minimum</th></tr></thead>
                            <tbody>
                                @forelse ($lowStock as $it)
                                    <tr class="{{ (float) $it->stock_qty <= 0 ? 'is-out' : 'is-low' }}">
                                        <td><a href="{{ route('admin.stores.inventory.show', $it) }}" class="st-name text-decoration-none">{{ $it->part_name }}</a><div class="st-sub">{{ $it->item_code }}{{ $it->store_location ? ' · ' . $it->store_location : '' }}</div></td>
                                        <td class="text-end fw-bold">{{ qty($it->stock_qty) }} {{ $it->unit }}</td>
                                        <td class="text-end">{{ qty($it->min_stock) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">All items are above their minimum level.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card st-card">
                <div class="card-body">
                    <h6 class="mb-3">Stock value by category</h6>
                    <div class="table-responsive">
                        <table class="st-table">
                            <thead><tr><th>Category</th><th class="text-end">Items</th><th class="text-end">Value</th></tr></thead>
                            <tbody>
                                @forelse ($byCategory as $row)
                                    <tr><td class="st-name">{{ $row->cat }}</td><td class="text-end">{{ $row->items }}</td><td class="text-end fw-semibold">{{ money($row->value) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">No items yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const trend = @json($trend);
            if (!window.ApexCharts) {
                document.getElementById('trendChart').innerHTML = '<div class="text-muted small py-5 text-center">Chart could not load (no internet). Totals: '
                    + trend.map(t => t.label + ': QAR ' + t.cost.toFixed(2)).join(' · ') + '</div>';
                return;
            }
            new ApexCharts(document.getElementById('trendChart'), {
                chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [{ name: 'Issued (QAR)', data: trend.map(t => t.cost) }],
                xaxis: { categories: trend.map(t => t.label) },
                yaxis: { labels: { formatter: v => v >= 1000 ? (v / 1000).toFixed(1) + 'k' : v.toFixed(0) } },
                colors: ['#E8601C'],
                plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
                dataLabels: { enabled: false },
                tooltip: { y: { formatter: v => 'QAR ' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2 }) } },
                grid: { borderColor: 'rgba(135,146,162,0.2)' },
            }).render();
        });
    </script>
@endsection
