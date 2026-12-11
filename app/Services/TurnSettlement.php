<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\MarketSettings;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TurnSettlement
{
    public function __construct(private CashSummary $summary) {}

    public function preview(CashRegister $cash): array
    {
        return DB::transaction(function () use ($cash): array {
            $current = CashRegister::lockForUpdate()->findOrFail($cash->id);

            return ['cash' => $current, 'summary' => $this->snapshot($current)];
        }, attempts: 3);
    }

    public function close(CashRegister $cash, User $actor, int $counted, int $version, ?string $note): void
    {
        DB::transaction(function () use ($cash, $actor, $counted, $version, $note): void {
            $current = CashRegister::lockForUpdate()->findOrFail($cash->id);
            if ($current->closed_at !== null) {
                return;
            }
            if ($current->movement_version !== $version) {
                throw ValidationException::withMessages([
                    'version' => 'El turno cambió. Revisa el resumen actualizado y confirma el cierre nuevamente.',
                ]);
            }

            $snapshot = $this->snapshot($current);
            $current->forceFill([
                'closed_at' => now(),
                'expected_cents' => $snapshot['expected'],
                'counted_cents' => $counted,
                'difference_cents' => $counted - $snapshot['expected'],
                'closed_by' => $actor->id,
                'closing_note' => $note,
                'closing_snapshot' => array_replace($snapshot, ['closed' => true, 'closed_by_name' => $actor->name]),
            ])->save();
        }, attempts: 3);
    }

    public function void(Sale $sale, User $actor, string $reason): void
    {
        DB::transaction(function () use ($sale, $actor, $reason): void {
            $cash = CashRegister::lockForUpdate()->findOrFail($sale->cash_register_id);
            $current = Sale::lockForUpdate()->findOrFail($sale->id);
            if ($cash->closed_at !== null) {
                throw ValidationException::withMessages(['reason' => 'La caja está cerrada. Este turno no puede modificarse.']);
            }
            if ($current->status === 'voided') {
                return;
            }

            $current->forceFill([
                'status' => 'voided',
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ])->save();
            $cash->increment('movement_version');
        }, attempts: 3);
    }

    private function snapshot(CashRegister $cash): array
    {
        if ($cash->closing_snapshot !== null) {
            return $cash->closing_snapshot;
        }

        $data = Arr::except($this->summary->forRegister($cash), ['last']);
        $voids = Sale::where('cash_register_id', $cash->id)->where('status', 'voided')
            ->selectRaw('count(*) as documents, coalesce(sum(total_cents), 0) as cents')->first();

        return $data + [
            'expected' => $data['opening'] + $data['total'],
            'voided_documents' => (int) $voids->documents,
            'voided_cents' => (int) $voids->cents,
            'company' => MarketSettings::current()->ticketData()['company'],
            'cashier' => $cash->cashier->name,
            'closed' => $cash->closed_at !== null,
        ];
    }
}
