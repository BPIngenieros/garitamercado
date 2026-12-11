<?php

namespace App\Enums;

use App\Models\Customer;
use App\Models\FruitType;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Model;

enum AdminCatalog: string
{
    case Tariffs = 'tarifas';
    case Fruits = 'frutas';
    case Customers = 'clientes';

    public function label(): string
    {
        return match ($this) {
            self::Tariffs => 'Tarifas',
            self::Fruits => 'Tipos de fruta',
            self::Customers => 'Clientes',
        };
    }

    public function model(): Model
    {
        return match ($this) {
            self::Tariffs => new Tariff,
            self::Fruits => new FruitType,
            self::Customers => new Customer,
        };
    }
}
