<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Rev 9: template for uploading store items in bulk. */
class InventoryTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function headings(): array
    {
        return ['Item Code', 'Part Name', 'Category', 'Brand', 'Part Number', 'Unit', 'Unit Cost', 'Quantity', 'Min Stock', 'Store Location', 'Remarks'];
    }

    /**
     * Item Code: leave blank for a new item (a code is given automatically).
     * Quantity: opening stock for a new item; for an existing Item Code it is ADDED to stock.
     */
    public function array(): array
    {
        return [
            ['', 'Door roller 50mm', 'Door Parts', 'Otis', 'DR-50', 'Nos', 25, 20, 5, 'Rack A-1', ''],
            ['', 'Brake pad set', 'Mechanical', 'Kone', 'KM-BP-12', 'Set', 180, 4, 2, 'Rack B-3', ''],
            ['', 'Gear oil', 'Lubricants & Consumables', 'Shell', '', 'Litre', 42.5, 30, 10, 'Store room', 'Omala S2'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '071A3D']],
            ],
        ];
    }
}
