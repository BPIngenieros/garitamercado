<?php

use App\Services\SystemUpdate;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('garita:actualizar {--retry : Reanudar una instalación interrumpida}', function (SystemUpdate $update): int {
    return $update->run((bool) $this->option('retry')) ? 0 : 1;
})->purpose('Procesar una solicitud de actualización desde GitHub');
