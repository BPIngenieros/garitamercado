<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    const UPDATED_AT = null;

    protected $attributes = ['status' => 'valid'];

    protected $fillable = [
        'cash_register_id', 'tariff_id', 'idempotency_key', 'document_type', 'series', 'number',
        'concept', 'quantity', 'unit_price_cents', 'total_cents', 'ticket_snapshot',
        'customer_id', 'fruit_type_id', 'fruit_name', 'second_fruit_type_id', 'second_fruit_name',
        'plate', 'notes', 'intent_hash',
    ];

    protected function casts(): array
    {
        return ['ticket_snapshot' => 'array', 'created_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('line_number');
    }

    public function hasMultipleItems(): bool
    {
        // Los comprobantes compuestos no tienen un precio unitario en la cabecera.
        return (int) $this->unit_price_cents === 0;
    }

    public function folio(): string
    {
        return $this->series.'-'.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    public function fruits(): HasMany
    {
        return $this->hasMany(SaleFruit::class)->orderBy('id');
    }

    public function fruitNames(): array
    {
        return $this->fruits->isNotEmpty()
            ? $this->fruits->pluck('name')->all()
            : array_values(array_filter([$this->fruit_name, $this->second_fruit_name], fn ($name) => $name !== null));
    }
}
