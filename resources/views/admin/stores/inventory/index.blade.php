@extends('layouts.vertical', ['subtitle' => 'Inventory'])

@section('content')
    <x-page-head parent="Stores" title="Inventory" sub="Spare parts in the store, their stock levels and value" :export="true">
        <a href="{{ route('admin.stores.analytics') }}" class="btn btn-outline-secondary btn-sm"><x-ui-icon name="bar-chart" size="15" /> Analytics</a>
        @if ($canManage)
            <button type="button" class="btn btn-outline-secondary btn-sm" id="bulkUploadBtn"><x-ui-icon name="paperclip" size="15" /> Bulk Upload</button>
        @endif
        @if ($canManage)
            <x-slot:action>
                <a href="{{ route('admin.stores.inventory.create') }}" class="btn btn-primary btn-sm"><x-ui-icon name="plus" size="15" stroke="2.2" /> Add Item</a>
            </x-slot:action>
        @endif
    </x-page-head>
    @include('admin.stores._styles')

    @php
        $categoryOptions = array_combine(\App\Models\InventoryItem::CATEGORIES, \App\Models\InventoryItem::CATEGORIES);
        $stockOptions = ['low' => 'Low stock', 'out' => 'Out of stock', 'ok' => 'In stock'];
    @endphp


    @php $stockUrl = fn (string $key) => request()->fullUrlWithQuery(['stock' => request('stock') === $key ? null : $key, 'page' => null]); @endphp
    <x-stats :items="[
        ['label' => 'Active items', 'value' => number_format($summary['items']), 'icon' => 'package', 'tone' => 'accent', 'url' => route('admin.stores.inventory.index'), 'title' => 'Show all'],
        ['label' => 'Stock value', 'value' => number_format((float) $summary['value'], 2), 'unit' => 'QAR', 'icon' => 'bar-chart', 'tone' => 'green'],
        ['label' => 'Low stock', 'value' => $summary['low'], 'icon' => 'alert', 'tone' => 'amber', 'url' => $stockUrl('low'), 'active' => request('stock') === 'low'],
        ['label' => 'Out of stock', 'value' => $summary['out'], 'icon' => 'x-circle', 'tone' => 'red', 'url' => $stockUrl('out'), 'active' => request('stock') === 'out'],
        ['label' => 'To issue', 'value' => $summary['to_issue'], 'icon' => 'shopping-cart', 'tone' => 'violet', 'url' => route('admin.stores.requests.index', ['status' => 'approved']), 'title' => 'Open the approved requests waiting to be issued'],
    ]" />

        <x-active-filters :filters="[
            'item_code' => 'Code',
            'part_name' => 'Part',
            'category' => 'Category',
            'brand' => 'Brand',
            'part_number' => 'Part No',
            'store_location' => 'Location',
            'stock' => ['Stock', $stockOptions],
            'active' => ['Status', ['0' => 'Inactive', 'all' => 'All']],
        ]" />

    <form method="GET" action="{{ route('admin.stores.inventory.index') }}" id="filterForm">
        @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}">@endif
    </form>

    <div class="card st-card">
        <div class="table-responsive">
            <table class="st-table">
                <thead>
                    <tr>
                        <th><x-th-filter label="Code" name="item_code" sort="item_code" /></th>
                        <th><x-th-filter label="Part" name="part_name" sort="part_name" /></th>
                        <th><x-th-filter label="Category" name="category" type="select" :options="$categoryOptions" sort="category" /></th>
                        <th><x-th-filter label="Brand" name="brand" /></th>
                        <th><x-th-filter label="Part No" name="part_number" /></th>
                        <th><x-th-filter label="In Stock" name="stock" type="select" :options="$stockOptions" sort="stock_qty" /></th>
                        <th>Min</th>
                        <th><x-th-filter label="Unit Cost" sort="unit_cost" /></th>
                        <th>Value</th>
                        <th><x-th-filter label="Location" name="store_location" /></th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php $out = (float) $item->stock_qty <= 0; @endphp
                        <tr class="{{ $out ? 'is-out' : ($item->isLow() ? 'is-low' : '') }}">
                            <td class="fw-semibold text-nowrap">{{ $item->item_code }}</td>
                            <td>
                                <a href="{{ route('admin.stores.inventory.show', $item) }}" class="st-name text-decoration-none">{{ $item->part_name }}</a>
                                @unless ($item->is_active)<span class="st-soft ms-1" style="--c:#8792a2;">Inactive</span>@endunless
                            </td>
                            <td>{{ $item->category ?? '—' }}</td>
                            <td>{{ $item->brand ?? '—' }}</td>
                            <td>{{ $item->part_number ?? '—' }}</td>
                            <td class="text-nowrap">
                                <strong>{{ qty($item->stock_qty) }}</strong> {{ $item->unit }}
                                @if ($out)
                                    <span class="st-soft ms-1" style="--c:#D64545;">Out</span>
                                @elseif ($item->isLow())
                                    <span class="st-soft ms-1" style="--c:#E08A00;">Low</span>
                                @endif
                            </td>
                            <td>{{ $item->min_stock > 0 ? qty($item->min_stock) : '—' }}</td>
                            <td class="text-nowrap">{{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td class="text-nowrap">{{ number_format($item->stockValue(), 2) }}</td>
                            <td>{{ $item->store_location ?? '—' }}</td>
                            <td class="text-center text-nowrap">
                                <a href="{{ route('admin.stores.inventory.show', $item) }}" class="btn btn-sm btn-outline-primary">View</a>
                                @if ($canManage)
                                    <button type="button" class="btn btn-sm btn-outline-success receive-btn" data-url="{{ route('admin.stores.inventory.receive', $item) }}"
                                        data-name="{{ $item->part_name }}" data-unit="{{ $item->unit }}" data-cost="{{ $item->unit_cost }}">+ Receive</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-5">
                            <x-ui-icon name="package" size="30" /><div class="mt-2">No store items found.</div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-end mt-2">{{ $items->links() }}</div>

    @include('admin.stores._stock-scripts')

    @if ($canManage)
        <script>
            // ===== Bulk upload (Rev 9) =====
            document.getElementById('bulkUploadBtn')?.addEventListener('click', function() {
                const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
                Swal.fire({
                    title: 'Bulk upload store items',
                    html: `<div class="text-start small">
                            <ol class="ps-3 mb-3">
                                <li><a href="{{ route('admin.stores.inventory.template') }}">Download the Excel template</a> and fill one row per item.</li>
                                <li><strong>New item:</strong> leave Item Code blank (a code is given) — Quantity is its opening stock.</li>
                                <li><strong>Existing Item Code:</strong> its details are updated and Quantity is <em>added</em> to stock.</li>
                                <li>Quantities are whole numbers. Rows with problems are skipped and listed.</li>
                            </ol>
                            <input type="file" id="invFile" class="form-control" accept=".xlsx,.xls,.csv">
                        </div>`,
                    showCancelButton: true,
                    confirmButtonText: 'Upload',
                    preConfirm: () => {
                        const file = document.getElementById('invFile').files[0];
                        if (!file) { Swal.showValidationMessage('Choose the Excel file first.'); return false; }
                        const fd = new FormData();
                        fd.append('file', file);
                        return fetch(@json(route('admin.stores.inventory.import')), {
                            method: 'POST', body: fd,
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                        }).then(async r => {
                            const data = await r.json().catch(() => ({}));
                            if (!data.success && !(data.row_errors || []).length) {
                                const first = data.errors ? Object.values(data.errors)[0][0] : null;
                                Swal.showValidationMessage(first || data.message || 'Upload failed.');
                                return false;
                            }
                            return data;
                        }).catch(() => { Swal.showValidationMessage('No connection — please try again.'); return false; });
                    }
                }).then(result => {
                    if (!result.isConfirmed || !result.value) return;
                    const d = result.value;
                    const skipped = (d.row_errors || []);
                    Swal.fire({
                        icon: d.success ? (skipped.length ? 'warning' : 'success') : 'error',
                        title: d.success ? 'Upload finished' : 'Nothing imported',
                        html: `<p>${esc(d.message)}</p>` + (skipped.length
                            ? `<div class="text-start small"><strong>${skipped.length} row(s) skipped:</strong><ul class="ps-3 mb-0" style="max-height:200px;overflow:auto;">${skipped.map(e => `<li>${esc(e)}</li>`).join('')}</ul></div>` : ''),
                    }).then(() => { if (d.success) location.reload(); });
                });
            });
        </script>
    @endif
@endsection
