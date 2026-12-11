<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleFruit extends Model
{
    public $timestamps = false;

    protected $fillable = ['fruit_type_id', 'name'];
}
