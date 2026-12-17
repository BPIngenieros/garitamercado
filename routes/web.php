<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ElectronicBillingController;
use App\Http\Controllers\Admin\MarketSettingsController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CustomerLookupController;
use App\Http\Controllers\DirectSaleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TurnController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/ingresar', 'auth.login')->name('login');
    Route::post('/ingresar', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/salir', [SessionController::class, 'destroy'])->name('logout');

    Route::middleware(['active', 'auth.session'])->group(function (): void {
        Route::get('/', fn (Request $request) => to_route(match ($request->user()->role) {
            UserRole::Admin => 'admin.home',
            UserRole::Cashier => 'cashier.home',
        }))->name('home');

        Route::prefix('caja')->name('cashier.')->middleware('role:'.UserRole::Cashier->value)->group(function (): void {
            Route::get('/', [CashRegisterController::class, 'show'])->name('home');
            Route::post('/abrir', [CashRegisterController::class, 'open'])->name('open');
            Route::get('/resumen', [CashRegisterController::class, 'summary'])->name('summary');
            Route::post('/cobros', [DirectSaleController::class, 'store'])->name('sale');
            Route::post('/cobros/verificar', [DirectSaleController::class, 'lookup'])->name('lookup');
            Route::post('/cobros/{sale}/reimprimir', [DirectSaleController::class, 'reprint'])->whereNumber('sale')->name('reprint');
            Route::post('/clientes', CustomerLookupController::class)->middleware('throttle:60,1')->name('customer');
            Route::get('/turnos', [TurnController::class, 'index'])->name('turns');
            Route::get('/turnos/{cash}', [TurnController::class, 'show'])->name('turn');
            Route::get('/turnos/{cash}/arqueo', [TurnController::class, 'settlement'])->name('settlement');
            Route::post('/turnos/{cash}/cerrar', [TurnController::class, 'close'])->name('close');
            Route::get('/turnos/{cash}/imprimir', [TurnController::class, 'print'])->name('print');
            Route::get('/turnos/{cash}/cierre.pdf', [TurnController::class, 'downloadSettlement'])->name('settlement-pdf');
        });

        Route::prefix('administracion')->name('admin.')->middleware('role:'.UserRole::Admin->value)->group(function (): void {
            Route::get('/', [ReportController::class, 'dashboard'])->name('home');
            Route::get('/cajas-abiertas', [ReportController::class, 'openRegisters'])->name('open-registers');
            Route::get('/reportes/ventas', [ReportController::class, 'sales'])->name('sales');
            Route::get('/reportes/cajas', [ReportController::class, 'cash'])->name('cash');
            Route::get('/turnos', [TurnController::class, 'index'])->name('turns');
            Route::get('/usuarios', [UserController::class, 'index'])->name('users');
            Route::get('/usuarios/nuevo', [UserController::class, 'edit'])->name('user.create');
            Route::get('/usuarios/{account}/editar', [UserController::class, 'edit'])->name('user.edit');
            Route::post('/usuarios', [UserController::class, 'save'])->name('user.store');
            Route::put('/usuarios/{account}', [UserController::class, 'save'])->name('user.update');
            Route::get('/catalogos/{catalog}', [CatalogController::class, 'index'])->name('catalog');
            Route::get('/catalogos/{catalog}/nuevo', [CatalogController::class, 'edit'])->name('catalog.create');
            Route::get('/catalogos/{catalog}/{record}/editar', [CatalogController::class, 'edit'])->whereNumber('record')->name('catalog.edit');
            Route::post('/catalogos/{catalog}', [CatalogController::class, 'save'])->name('catalog.store');
            Route::put('/catalogos/{catalog}/{record}', [CatalogController::class, 'save'])->whereNumber('record')->name('catalog.update');
            Route::get('/configuracion', [MarketSettingsController::class, 'edit'])->name('settings');
            Route::put('/configuracion', [MarketSettingsController::class, 'save'])->name('settings.save');
            Route::post('/configuracion/verificar-repositorio', [MarketSettingsController::class, 'verifyRepository'])
                ->middleware('throttle:5,1')->name('settings.verify-repository');
            Route::post('/configuracion/actualizar-sistema', [MarketSettingsController::class, 'updateSystem'])
                ->middleware('throttle:5,1')->name('settings.update-system');
            Route::get('/configuracion/actualizar-sistema/estado', [MarketSettingsController::class, 'systemUpdateStatus'])
                ->name('settings.update-system-status');
            Route::put('/configuracion/sunat', [ElectronicBillingController::class, 'save'])->name('sunat.save');
            Route::post('/configuracion/sunat/activacion', [ElectronicBillingController::class, 'toggle'])->name('sunat.toggle');
            Route::post('/configuracion/sunat/prueba/{type}', [ElectronicBillingController::class, 'test'])
                ->whereIn('type', ['01', '03'])->middleware('throttle:10,1')->name('sunat.test');
            Route::get('/comprobantes', [ElectronicBillingController::class, 'index'])->name('documents');
            Route::post('/comprobantes/{document}/verificar', [ElectronicBillingController::class, 'refresh'])
                ->middleware('throttle:20,1')->name('documents.refresh');
            Route::get('/comprobantes/{document}/{file}', [ElectronicBillingController::class, 'download'])
                ->whereIn('file', ['xml', 'resumen', 'cdr'])->name('documents.download');
            Route::get('/turnos/{cash}', [TurnController::class, 'show'])->name('turn');
            Route::get('/turnos/{cash}/emitir/{type}', [ElectronicBillingController::class, 'prepare'])
                ->whereIn('type', ['01', '03'])->name('sunat.prepare');
            Route::post('/turnos/{cash}/emitir/{type}', [ElectronicBillingController::class, 'issue'])
                ->whereIn('type', ['01', '03'])->middleware('throttle:20,1')->name('sunat.issue');
            Route::post('/turnos/{cash}/prueba/{type}', [ElectronicBillingController::class, 'testTurn'])
                ->whereIn('type', ['01', '03'])->middleware('throttle:10,1')->name('sunat.test-turn');
            Route::get('/turnos/{cash}/arqueo', [TurnController::class, 'settlement'])->name('settlement');
            Route::post('/turnos/{cash}/cerrar', [TurnController::class, 'close'])->name('close');
            Route::get('/turnos/{cash}/imprimir', [TurnController::class, 'print'])->name('print');
            Route::post('/cobros/{sale}/reimprimir', [DirectSaleController::class, 'reprint'])->whereNumber('sale')->name('reprint');
            Route::post('/cobros/{sale}/anular', [TurnController::class, 'void'])->whereNumber('sale')->name('void');
        });
    });
});
