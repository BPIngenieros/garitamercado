<?php

namespace App\Support;

use App\Models\CashRegister;
use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ReportTable
{
    public function __construct(public readonly bool $sales) {}

    public function columns(): array
    {
        return $this->sales ? [
            'folio' => ['Folio', 'text'],
            'issued' => ['Fecha de emisión', 'date'],
            'cashier' => ['Cajero', 'text'],
            'cash' => ['Caja', 'number'],
            'type' => ['Tipo', 'text'],
            'concept' => ['Tarifa / concepto', 'text'],
            'fruit' => ['Fruta', 'text'],
            'plate' => ['Placa', 'text'],
            'customer' => ['Cliente', 'text'],
            'quantity' => ['Ingresos', 'number'],
            'total' => ['Importe', 'money'],
            'status' => ['Estado', 'text'],
        ] : [
            'cash' => ['Caja', 'number'],
            'cashier' => ['Cajero', 'text'],
            'opened' => ['Apertura', 'date'],
            'closed' => ['Cierre', 'date'],
            'opening' => ['Inicial', 'money'],
            'documents' => ['Válidos', 'number'],
            'total' => ['Cobrado', 'money'],
            'voided' => ['Anulados', 'number'],
            'voided_total' => ['Devuelto', 'money'],
            'expected' => ['Esperado', 'money'],
            'counted' => ['Contado', 'money'],
            'difference' => ['Diferencia', 'money'],
            'status' => ['Estado', 'text'],
        ];
    }

    public function row(Sale|CashRegister $record): array
    {
        if ($record instanceof Sale) {
            return [
                'folio' => $record->folio(),
                'issued' => $record->created_at,
                'cashier' => $record->ticket_snapshot['cashier'] ?? $record->cashRegister->cashier->name,
                'cash' => $record->cash_register_id,
                'type' => $record->document_type === 'ticket' ? 'Ticket' : 'Nota de venta',
                'concept' => $record->hasMultipleItems() ? Str::limit($record->items->pluck('concept')->implode(' + '), 160) : $record->concept,
                'fruit' => implode(', ', $record->fruitNames()) ?: null,
                'plate' => $record->plate,
                'customer' => $record->ticket_snapshot['customer'] ?? 'CLIENTE VARIOS',
                'quantity' => $record->quantity,
                'total' => $record->total_cents,
                'status' => $record->status === 'valid' ? 'Válido' : 'Anulado',
            ];
        }

        $total = (int) $record->valid_cents;

        return [
            'cash' => $record->id,
            'cashier' => $record->closing_snapshot['cashier'] ?? $record->cashier->name,
            'opened' => $record->opened_at,
            'closed' => $record->closed_at,
            'opening' => $record->opening_cents,
            'documents' => (int) $record->valid_documents,
            'total' => $total,
            'voided' => (int) $record->voided_documents,
            'voided_total' => (int) $record->voided_cents,
            'expected' => $record->closed_at ? $record->expected_cents : $record->opening_cents + $total,
            'counted' => $record->counted_cents,
            'difference' => $record->difference_cents,
            'status' => $record->closed_at ? 'Cerrada' : 'Abierta',
        ];
    }

    public function display(mixed $value, string $type): string
    {
        return match (true) {
            $value === null => '—',
            $type === 'date' => $this->localTime($value)->format('d/m/Y H:i'),
            $type === 'money' => Pen::format((int) $value),
            default => (string) $value,
        };
    }

    public function sheetValue(mixed $value, string $type): mixed
    {
        return match (true) {
            $value === null => null,
            $type === 'date' => Date::dateTimeToExcel($this->localTime($value)),
            $type === 'money' => ((int) $value) / 100,
            $type === 'number' => (int) $value,
            default => (string) $value,
        };
    }

    public function metrics(array $totals): array
    {
        return $this->sales ? [
            'Total válido' => Pen::format((int) $totals['valid_cents']),
            'Comprobantes válidos' => (string) $totals['valid_documents'],
            'Ingresos válidos' => (string) $totals['entries'],
            'Total anulado' => Pen::format((int) $totals['voided_cents']),
            'Comprobantes anulados' => (string) $totals['voided_documents'],
        ] : [
            'Cajas abiertas' => (string) $totals['open_count'],
            'Cajas cerradas' => (string) $totals['closed_count'],
            'Esperado en cajas cerradas' => Pen::format((int) $totals['expected_cents']),
            'Contado en cajas cerradas' => Pen::format((int) $totals['counted_cents']),
            'Diferencia neta' => Pen::format((int) $totals['difference_cents']),
        ];
    }

    private function localTime(CarbonInterface $date): CarbonInterface
    {
        return $date->avoidMutation()->timezone(config('garita.timezone'));
    }
}
