<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashRegister extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'opening_cents', 'opened_at'];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime', 'closed_at' => 'datetime', 'opening_cents' => 'integer',
            'closing_snapshot' => 'array', 'movement_version' => 'integer',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function openFor(int $userId): ?self
    {
        return self::where('open_user_id', $userId)->first();
    }
}
