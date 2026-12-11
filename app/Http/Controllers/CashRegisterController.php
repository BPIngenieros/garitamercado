<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\OpenCashRequest;
use App\Models\CashRegister;
use App\Models\FruitType;
use App\Models\MarketSettings;
use App\Models\Tariff;
use App\Models\User;
use App\Services\CashSummary;
use App\Support\Pen;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function show(Request $request, CashSummary $summary): View
    {
        $cash = CashRegister::openFor($request->user()->id);
        $settings = MarketSettings::current();
        $tariffs = $cash ? Tariff::where('is_active', true)
            ->whereBetween('price_cents', [1, 999999999])
            ->orderBy('sort_order')->orderBy('id')->get() : collect();

        return view('cashier.station', [
            'cash' => $cash,
            'station' => [
                'userId' => $request->user()->id,
                'summary' => $summary->forRegister($cash),
                'tariffs' => $tariffs->map(fn (Tariff $tariff) => [
                    'id' => $tariff->id,
                    'name' => $tariff->name,
                    'price' => $tariff->price_cents,
                    'shortcut' => $tariff->shortcut,
                    'color' => $tariff->color,
                ])->all(),
                'saleUrl' => route('cashier.sale'),
                'lookupUrl' => route('cashier.lookup'),
                'summaryUrl' => route('cashier.summary'),
                'customerUrl' => route('cashier.customer'),
                'customAmount' => $settings->customAmount(),
                'confirmMode' => $settings->confirm_mode,
                'fruits' => $cash ? FruitType::where('is_active', true)
                    ->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'is_quick'])->all() : [],
            ],
        ]);
    }

    public function open(OpenCashRequest $request): RedirectResponse
    {
        $userId = $request->user()->id;

        try {
            DB::transaction(function () use ($request, $userId): void {
                $user = User::lockForUpdate()->findOrFail($userId);
                abort_unless($user->is_active && $user->role === UserRole::Cashier, 403);
                if (! CashRegister::openFor($userId)) {
                    CashRegister::create([
                        'user_id' => $userId,
                        'opening_cents' => Pen::cents($request->validated('opening_amount')),
                        'opened_at' => now(),
                    ]);
                }
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! CashRegister::openFor($userId)) {
                throw $exception;
            }
        }

        return to_route('cashier.home');
    }

    public function summary(Request $request, CashSummary $summary): JsonResponse
    {
        return response()->json([
            'summary' => $summary->forRegister(CashRegister::openFor($request->user()->id)),
        ])->header('Cache-Control', 'no-store');
    }
}
