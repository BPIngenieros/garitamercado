<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ElectronicDocument extends Model
{
    public const INVOICE = '01';

    public const RECEIPT = '03';

    protected $hidden = ['xml', 'summary_xml', 'cdr'];

    protected function casts(): array
    {
        return ['test' => 'boolean'];
    }

    public function scopeListing(Builder $query): Builder
    {
        return $query->selectRaw('id, cash_register_id, test_cash_register_id, type, series, number, issue_date, customer_number, customer_name, total_cents, status, sunat_ticket, sunat_message, test, cdr is not null as has_cdr');
    }

    public function folio(): string
    {
        return $this->series.'-'.$this->number;
    }

    public function typeLabel(): string
    {
        return $this->type === self::INVOICE ? 'Factura' : 'Boleta';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'accepted' => 'Aceptado',
            'rejected' => 'Rechazado',
            'pending' => 'Pendiente en SUNAT',
            default => 'Por verificar',
        };
    }

    public function xmlName(): string
    {
        return $this->ruc.'-'.$this->type.'-'.$this->folio();
    }

    public function summaryName(): string
    {
        return $this->ruc.'-RC-'.str_replace('-', '', $this->issue_date).'-'.$this->summary_number;
    }
}
