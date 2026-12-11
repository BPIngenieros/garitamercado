<?php

namespace Database\Seeders;

use App\Models\FruitType;
use Illuminate\Database\Seeder;

class LocalFruitTypesSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        foreach (['Plátano', 'Manzana', 'Uva', 'Naranja'] as $order => $fruit) {
            FruitType::firstOrCreate(['name' => $fruit], ['is_quick' => true, 'sort_order' => $order]);
        }
    }
}
