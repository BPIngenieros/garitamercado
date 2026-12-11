<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MarketSettings extends Model
{
    public const ID = 1;

    protected $table = 'market_settings';

    public $timestamps = false;

    protected $fillable = [
        'company_name', 'ruc', 'address', 'footer', 'logo_path', 'ticket_series', 'note_series',
        'confirm_mode', 'custom_enabled', 'custom_max_cents',
    ];

    protected function casts(): array
    {
        return ['confirm_mode' => 'boolean', 'custom_enabled' => 'boolean', 'custom_max_cents' => 'integer'];
    }

    public static function current(): self
    {
        return self::findOrFail(self::ID);
    }

    public function ticketData(): array
    {
        $data = $this->company_name === null ? config('garita.ticket') : [
            'company' => $this->company_name,
            'ruc' => $this->ruc,
            'address' => $this->address,
            'footer' => $this->footer,
        ];

        return $data + ['logo_path' => $this->logo_path];
    }

    public function customAmount(): array
    {
        return [
            'enabled' => $this->custom_enabled ?? config('garita.custom_amount.enabled'),
            'max_cents' => $this->custom_max_cents ?? min(999999999, max(1, config('garita.custom_amount.max_cents'))),
        ];
    }

    public static function logoDataUri(?string $path): ?string
    {
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($path));
    }
}
