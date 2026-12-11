<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class CashSummary
{
    public function forRegister(?CashRegister $cash): ?array
    {
        if (! $cash) {
            return null;
        }

        $sales = DB::table('sales')
            ->where('cash_register_id', $cash->id)
            ->where('status', 'valid');
        $groups = SaleItem::linesFor($sales)
            ->select('tariff_id', 'concept')
            ->selectRaw('sum(total_cents) as cents, sum(quantity) as entries, sum(case when line_number = 1 then 1 else 0 end) as tickets, max(sale_id) as last_id')
            ->groupBy('tariff_id', 'concept')
            ->orderBy('concept')
            ->get();
        $last = Sale::find($groups->max('last_id'));

        return [
            'cash_id' => $cash->id,
            'version' => $cash->movement_version,
            'opening' => $cash->opening_cents,
            'total' => $groups->sum('cents'),
            'entries' => $groups->sum('entries'),
            'tickets' => $groups->sum('tickets'),
            'groups' => $groups->map(fn ($group) => [
                'key' => $group->tariff_id.':'.$group->concept,
                'concept' => $group->concept,
                'cents' => (int) $group->cents,
                'entries' => (int) $group->entries,
            ])->all(),
            'last' => $last ? self::ticket($last) : null,
        ];
    }

    public static function ticket(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'folio' => $sale->folio(),
            'status' => $sale->status,
            'total' => $sale->total_cents,
            'time' => $sale->created_at->timezone(config('garita.timezone'))->format('H:i:s'),
            'reprint_url' => route('cashier.reprint', $sale),
        ];
    }
}
