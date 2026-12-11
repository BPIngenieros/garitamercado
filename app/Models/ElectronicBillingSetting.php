<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectronicBillingSetting extends Model
{
    public $timestamps = false;

    protected $hidden = ['sol_user', 'sol_password', 'signing_pem'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'sol_user' => 'encrypted',
            'sol_password' => 'encrypted',
            'signing_pem' => 'encrypted',
            'certificate_expires_at' => 'datetime',
        ];
    }

    public function certificateReady(): bool
    {
        return $this->certificate_expires_at?->isFuture() === true && $this->signing_pem !== null;
    }
}
