<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FruitType extends Model
{
    protected $fillable = ['name', 'is_active', 'is_quick', 'sort_order'];
}
