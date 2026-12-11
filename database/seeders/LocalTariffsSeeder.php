<?php

namespace Database\Seeders;

use App\Models\Tariff;
use Illuminate\Database\Seeder;

class LocalTariffsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        foreach ([1 => 400, 2 => 600, 3 => 700] as $shortcut => $price) {
            Tariff::firstOrCreate(['name' => 'Ingreso de prueba '.chr(64 + $shortcut)], [
                'price_cents' => $price,
                'shortcut' => $shortcut,
                'sort_order' => $shortcut,
            ]);
        }
    }
}
