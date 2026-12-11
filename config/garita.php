<?php

return [
    'timezone' => 'America/Lima',
    'custom_amount' => [
        'enabled' => env('GARITA_CUSTOM_AMOUNT', true),
        'max_cents' => (int) env('GARITA_CUSTOM_MAX_CENTS', 999999),
    ],
    'ticket' => [
        'company' => env('GARITA_TICKET_COMPANY', env('APP_NAME', 'Garita de mercado')),
        'ruc' => env('GARITA_TICKET_RUC'),
        'address' => env('GARITA_TICKET_ADDRESS'),
        'footer' => env('GARITA_TICKET_FOOTER', 'Constancia interna de ingreso'),
    ],
];
