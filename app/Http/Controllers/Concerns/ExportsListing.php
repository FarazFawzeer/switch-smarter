<?php

namespace App\Http\Controllers\Concerns;

use App\Exports\ListingExport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * The "Export" button on list pages: the page's link + ?export=xlsx.
 * The list is filtered exactly as on screen, but every page of it is exported.
 */
trait ExportsListing
{
    protected function wantsExport(Request $request): bool
    {
        return $request->query('export') === 'xlsx';
    }

    /** @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder|iterable  $rows */
    protected function exportListing($rows, string $name, array $columns)
    {
        @set_time_limit(300);
        $rows = is_object($rows) && method_exists($rows, 'get') && ! $rows instanceof \Illuminate\Support\Collection
            ? $rows->get()
            : collect($rows);

        $file = Str::slug($name) . '_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new ListingExport($rows, $columns, $name), $file);
    }
}
