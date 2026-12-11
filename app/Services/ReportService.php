<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function sales(array $filters): Builder
    {
        $query = Sale::query()->select('sales.*')
            ->join('cash_registers', 'cash_registers.id', '=', 'sales.cash_register_id')
            ->with('cashRegister.cashier', 'items', 'fruits');
        $this->between($query, 'sales.created_at', $filters);

        foreach ([
            'cajero' => 'cash_registers.user_id', 'caja' => 'sales.cash_register_id',
            'tipo' => 'sales.document_type', 'estado' => 'sales.status',
        ] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }
        if (isset($filters['fruta'])) {
            $query->where(fn (Builder $matches) => $matches
                ->where('sales.fruit_name', $filters['fruta'])
                ->orWhere('sales.second_fruit_name', $filters['fruta'])
                ->orWhereHas('fruits', fn (Builder $fruits) => $fruits->where('name', $filters['fruta'])));
        }
        if (isset($filters['tarifa'])) {
            $tariffId = $filters['tarifa'] === 'libre' ? null : $filters['tarifa'];
            $query->where(fn (Builder $matches) => $matches
                ->where(fn (Builder $single) => $single->where('sales.unit_price_cents', '>', 0)->where('sales.tariff_id', $tariffId))
                ->orWhereHas('items', fn (Builder $items) => $items->where('tariff_id', $tariffId)));
        }
        if (isset($filters['folio'])) {
            $folio = strtoupper($filters['folio']);
            if (str_contains($folio, '-')) {
                [$series, $number] = explode('-', $folio, 2);
                $query->where('sales.series', $series)->where('sales.number', (int) $number);
            } elseif (ctype_digit($folio)) {
                $query->where(fn (Builder $search) => $search
                    ->where('sales.series', $folio)->orWhere('sales.number', (int) $folio));
            } else {
                $query->where('sales.series', $folio);
            }
        }
        if (isset($filters['placa'])) {
            $query->whereLike('sales.plate', '%'.$filters['placa'].'%');
        }
        if (isset($filters['cliente'])) {
            $pattern = '%'.$filters['cliente'].'%';
            $query->where(fn (Builder $search) => $search
                ->where('sales.ticket_snapshot->customer', 'like', $pattern)
                ->orWhere('sales.ticket_snapshot->customer_document', 'like', $pattern));
        }

        return $query;
    }

    public function cash(array $filters): Builder
    {
        $query = CashRegister::query()->with('cashier');
        $this->between($query, 'opened_at', $filters);
        if (isset($filters['cajero'])) {
            $query->where('user_id', $filters['cajero']);
        }
        if (isset($filters['caja'])) {
            $query->whereKey($filters['caja']);
        }
        if (isset($filters['estado'])) {
            $filters['estado'] === 'cerrada' ? $query->whereNotNull('closed_at') : $query->whereNull('closed_at');
        }
        if (isset($filters['diferencia'])) {
            $operator = match ($filters['diferencia']) {
                'faltante' => '<',
                'sobrante' => '>',
                'cuadre' => '=',
            };
            $query->whereNotNull('closed_at')->where('difference_cents', $operator, 0);
        }

        return $query;
    }

    public function cashRows(Builder $query): Builder
    {
        $movements = Sale::query()->select('cash_register_id')
            ->selectRaw("sum(case when status = 'valid' then total_cents else 0 end) as valid_cents")
            ->selectRaw("sum(case when status = 'valid' then 1 else 0 end) as valid_documents")
            ->selectRaw("sum(case when status = 'voided' then total_cents else 0 end) as voided_cents")
            ->selectRaw("sum(case when status = 'voided' then 1 else 0 end) as voided_documents")
            ->whereIn('cash_register_id', (clone $query)->select('cash_registers.id')->toBase())
            ->groupBy('cash_register_id');

        return (clone $query)->leftJoinSub($movements, 'movement', 'movement.cash_register_id', '=', 'cash_registers.id')
            ->select('cash_registers.*', 'movement.valid_cents', 'movement.valid_documents', 'movement.voided_cents', 'movement.voided_documents')
            ->orderByDesc('cash_registers.opened_at')->orderByDesc('cash_registers.id');
    }

    public function salesTotals(Builder $query): array
    {
        return (array) (clone $query)->toBase()->select([])
            ->selectRaw('count(*) as rows_count')
            ->selectRaw("coalesce(sum(case when sales.status = 'valid' then total_cents else 0 end), 0) as valid_cents")
            ->selectRaw("coalesce(sum(case when sales.status = 'valid' then quantity else 0 end), 0) as entries")
            ->selectRaw("coalesce(sum(case when sales.status = 'valid' then 1 else 0 end), 0) as valid_documents")
            ->selectRaw("coalesce(sum(case when sales.status = 'voided' then total_cents else 0 end), 0) as voided_cents")
            ->selectRaw("coalesce(sum(case when sales.status = 'voided' then 1 else 0 end), 0) as voided_documents")
            ->first();
    }

    public function cashTotals(Builder $query): array
    {
        return (array) (clone $query)->toBase()->select([])
            ->selectRaw('count(*) as rows_count')
            ->selectRaw('count(closed_at) as closed_count, count(*) - count(closed_at) as open_count')
            ->selectRaw('coalesce(sum(expected_cents), 0) as expected_cents, coalesce(sum(counted_cents), 0) as counted_cents')
            ->selectRaw('coalesce(sum(difference_cents), 0) as difference_cents')
            ->first();
    }

    public function dashboard(): array
    {
        $date = today(config('garita.timezone'))->toDateString();
        $sales = $this->sales(['desde' => $date, 'hasta' => $date]);
        $totals = $this->salesTotals($sales);
        $valid = (clone $sales)->where('sales.status', 'valid')->toBase()->select([]);
        $tariffs = SaleItem::linesFor($valid)->select('concept')->selectRaw('sum(total_cents) as cents')
            ->groupBy('concept')->orderByDesc('cents')->limit(8)->get();
        $hourly = (clone $valid)->selectRaw('substring(sales.created_at, 1, 13) as hour_bucket, sum(total_cents) as cents')
            ->groupBy('hour_bucket')->orderBy('hour_bucket')->get();
        $hours = array_fill(0, 24, 0);
        foreach ($hourly as $row) {
            $hour = CarbonImmutable::createFromFormat('!Y-m-d H', $row->hour_bucket, 'UTC')
                ->setTimezone(config('garita.timezone'))->hour;
            $hours[$hour] += (int) $row->cents;
        }

        return [
            'date' => $date, 'totals' => $totals, 'tariffs' => $tariffs, 'hours' => $hours,
        ] + $this->openRegisters();
    }

    public function openRegisters(): array
    {
        $open = $this->cash(['estado' => 'abierta']);

        return [
            'cashes' => $this->cashRows($open)->limit(25)->get(),
            'openCount' => $open->count(),
        ];
    }

    private function between(Builder $query, string $column, array $filters): void
    {
        $timezone = config('garita.timezone');
        if (! empty($filters['desde'])) {
            $start = CarbonImmutable::parse($filters['desde'].' '.($filters['hora_desde'] ?? '00:00'), $timezone);
            $query->where($column, '>=', $start->utc());
        }
        if (! empty($filters['hasta'])) {
            $end = CarbonImmutable::parse($filters['hasta'].' '.($filters['hora_hasta'] ?? '00:00'), $timezone);
            $query->where($column, '<', (isset($filters['hora_hasta']) ? $end->addMinute() : $end->addDay())->utc());
        }
    }
}
