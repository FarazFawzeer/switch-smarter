<?php

namespace App\Imports;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Rev 9 — bulk upload of store items.
 *  - a row with a new (or blank) Item Code creates the item; "Quantity" is its opening stock
 *  - a row with an existing Item Code updates that item's details; "Quantity" is ADDED to stock (a receipt)
 *  - rows with problems are skipped and reported; the others are still imported
 */
class InventoryItemsImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;
    public int $updated = 0;
    public int $received = 0;
    /** @var string[] */
    public array $errors = [];

    public function __construct(private User $by) {}

    public function collection(Collection $rows)
    {
        $units = array_map('strtolower', InventoryItem::UNITS);
        $categories = InventoryItem::CATEGORIES;
        $seenCodes = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2; // row 1 is the header
            $name = trim((string) ($row['part_name'] ?? ''));
            $code = trim((string) ($row['item_code'] ?? ''));

            if (collect($row)->every(fn ($v) => trim((string) $v) === '')) {
                continue; // completely empty row
            }

            $problems = [];
            $cost = $row['unit_cost'] ?? null;
            $qty = $row['quantity'] ?? null;
            $min = $row['min_stock'] ?? null;

            if ($name === '' && ($code === '' || ! InventoryItem::where('item_code', $code)->exists())) $problems[] = 'Part Name is required';
            if ($cost !== null && $cost !== '' && (! is_numeric($cost) || $cost < 0)) $problems[] = 'Unit Cost must be a number';
            if ($qty !== null && $qty !== '' && (! is_numeric($qty) || $qty < 0 || floor((float) $qty) != (float) $qty)) $problems[] = 'Quantity must be a whole number';
            if ($min !== null && $min !== '' && (! is_numeric($min) || $min < 0 || floor((float) $min) != (float) $min)) $problems[] = 'Min Stock must be a whole number';
            if ($code !== '' && isset($seenCodes[strtolower($code)])) $problems[] = "Item Code {$code} appears twice in the file";

            if ($problems) {
                $this->errors[] = "Row {$line}: " . implode('; ', $problems);
                continue;
            }
            if ($code !== '') {
                $seenCodes[strtolower($code)] = true;
            }

            $unitRaw = trim((string) ($row['unit'] ?? ''));
            $unit = in_array(strtolower($unitRaw), $units, true) ? InventoryItem::UNITS[array_search(strtolower($unitRaw), $units, true)] : ($unitRaw ?: 'Nos');
            $categoryRaw = trim((string) ($row['category'] ?? ''));
            $category = collect($categories)->first(fn ($c) => strcasecmp($c, $categoryRaw) === 0) ?? ($categoryRaw ?: null);

            $details = array_filter([
                'part_name'      => $name ?: null,
                'category'       => $category,
                'brand'          => trim((string) ($row['brand'] ?? '')) ?: null,
                'part_number'    => trim((string) ($row['part_number'] ?? '')) ?: null,
                'unit'           => $unit,
                'unit_cost'      => ($cost === null || $cost === '') ? null : round((float) $cost, 2),
                'min_stock'      => ($min === null || $min === '') ? null : (int) $min,
                'store_location' => trim((string) ($row['store_location'] ?? '')) ?: null,
                'remarks'        => trim((string) ($row['remarks'] ?? '')) ?: null,
            ], fn ($v) => $v !== null);
            $quantity = ($qty === null || $qty === '') ? 0 : (int) $qty;

            DB::transaction(function () use ($code, $details, $quantity) {
                $item = $code !== '' ? InventoryItem::where('item_code', $code)->lockForUpdate()->first() : null;

                if ($item) {
                    $item->update($details);
                    $this->updated++;
                    if ($quantity > 0) {
                        StockService::receive($item, $quantity, null, 'Bulk upload', 'Added by bulk upload', $this->by);
                        $this->received++;
                    }
                    return;
                }

                $item = InventoryItem::create($details + [
                    'item_code'  => $code !== '' ? $code : InventoryItem::nextCode(),
                    'unit'       => $details['unit'] ?? 'Nos',
                    'unit_cost'  => $details['unit_cost'] ?? 0,
                    'min_stock'  => $details['min_stock'] ?? 0,
                    'stock_qty'  => 0,
                    'is_active'  => true,
                    'created_by' => $this->by->id,
                ]);
                $this->created++;
                if ($quantity > 0) {
                    StockService::receive($item, $quantity, null, 'Opening stock', 'Bulk upload', $this->by);
                }
            });
        }
    }
}
