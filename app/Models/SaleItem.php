<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['tariff_id', 'line_number', 'concept', 'quantity', 'unit_price_cents', 'total_cents'];

    public static function linesFor(Builder $sales): Builder
    {
        $single = (clone $sales)->where('sales.unit_price_cents', '>', 0)
            ->select('sales.id as sale_id', 'sales.tariff_id', 'sales.concept', 'sales.quantity', 'sales.total_cents')
            ->selectRaw('1 as line_number');
        $multiple = (clone $sales)->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->select('sale_items.sale_id', 'sale_items.tariff_id', 'sale_items.concept', 'sale_items.quantity', 'sale_items.total_cents', 'sale_items.line_number');

        return DB::query()->fromSub($single->unionAll($multiple), 'receipt_lines');
    }
}
