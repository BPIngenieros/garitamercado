<?php

namespace App\Exports;

use App\Support\ReportTable;
use Generator;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MarketReportExport extends DefaultValueBinder implements FromGenerator, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison, WithStyles
{
    public function __construct(
        private ReportTable $table,
        private Collection $records,
        private array $metadata,
    ) {}

    public function generator(): Generator
    {
        yield [$this->metadata['title']];
        yield [
            $this->metadata['company'],
            $this->metadata['generated'],
            $this->metadata['ruc'] ? 'RUC '.$this->metadata['ruc'] : null,
        ];
        yield ['Filtros', $this->metadata['criteria']];
        yield $this->headings();

        foreach ($this->records as $record) {
            $row = $this->table->row($record);
            $cells = [];
            foreach ($this->table->columns() as $key => [, $type]) {
                $cells[] = $this->table->sheetValue($row[$key], $type);
            }
            yield $cells;
        }

        yield ['Totales del filtro'];
        foreach ($this->metadata['metrics'] as $label => $value) {
            yield [$label, $value];
        }
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            // Nombres, placas y documentos son texto literal, incluso si empiezan con "=".
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach (array_values($this->table->columns()) as $index => [, $type]) {
            if (in_array($type, ['date', 'money'], true)) {
                $formats[Coordinate::stringFromColumnIndex($index + 1)] = $type === 'date'
                    ? 'dd/mm/yyyy hh:mm' : '#,##0.00;[Red](#,##0.00);0.00';
            }
        }

        return $formats;
    }

    public function columnWidths(): array
    {
        $widths = [];
        foreach (array_values($this->table->columns()) as $index => [$label, $type]) {
            $widths[Coordinate::stringFromColumnIndex($index + 1)] = max(mb_strlen($label) + 4, match ($type) {
                'date' => 22,
                'text' => 24,
                default => 13,
            });
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): array
    {
        $last = Coordinate::stringFromColumnIndex(count($this->table->columns()));
        $end = 4 + $this->records->count();
        $sheet->freezePane('B5');
        if ($end > 4) {
            $sheet->setAutoFilter("A4:{$last}{$end}");
        }
        $sheet->mergeCells("A1:{$last}1");
        $sheet->mergeCells("B3:{$last}3");
        $sheet->getStyle('B3')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(3)->setRowHeight(32);
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial');

        return [
            1 => ['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '064E3B']]],
            "A4:{$last}4" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '065F46']],
            ],
            $end + 1 => ['font' => ['bold' => true, 'color' => ['rgb' => '064E3B']]],
        ];
    }

    private function headings(): array
    {
        return array_values(array_map(fn (array $column) => $column[0].($column[1] === 'money' ? ' (S/)' : ''), $this->table->columns()));
    }
}
