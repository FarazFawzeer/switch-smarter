<?php

namespace App\Exports;

use Closure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export of any list page (the "Export" button): the rows the page shows with its current filters,
 * every page of them. `$columns` = ['Heading' => fn ($row) => value | 'attribute.path'].
 */
class ListingExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents, WithTitle,
    ShouldAutoSize, WithStrictNullComparison, WithCustomValueBinder
{
    public function __construct(
        private Collection $rows,
        private array $columns,
        private string $title = 'Export',
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return array_keys($this->columns);
    }

    public function map($row): array
    {
        return array_map(function ($column) use ($row) {
            $value = $column instanceof Closure ? $column($row) : data_get($row, $column);

            return $this->cell($value);
        }, array_values($this->columns));
    }

    private function cell($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d M Y');
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if ($value === null || $value === '') {
            return '';
        }
        return $value;
    }

    /** Text is always stored as text: a value typed as "=..." can never run as a spreadsheet formula. */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value) && $value !== '' && ! is_numeric($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $this->title), 0, 31);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '102436']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');                                   // headings stay visible
                $sheet->setAutoFilter($sheet->calculateWorksheetDimension()); // filter arrows on each heading
                $sheet->getRowDimension(1)->setRowHeight(22);
            },
        ];
    }
}
