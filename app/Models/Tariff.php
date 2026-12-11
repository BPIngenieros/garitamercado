<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = ['name', 'price_cents', 'sort_order', 'shortcut', 'is_active', 'color'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'shortcut' => 'integer', 'is_active' => 'boolean'];
    }
}
