<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseCashRequest;
use App\Http\Requests\VoidSaleRequest;
use App\Models\CashRegister;
use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use App\Models\Sale;
use App\Services\TurnSettlement;
use App\Support\Pen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TurnController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->routeIs('admin.*');
        $registers = CashRegister::with('cashier')
            ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderByRaw('case when closed_at is null then 0 else 1 end')
            ->latest('opened_at')->orderByDesc('id')->paginate(25);

        return view('cashier.turns', compact('admin', 'registers'));
    }

    public function show(Request $request, CashRegister $cash, TurnSettlement $turn): View
    {
        Gate::authorize('view', $cash);
        $admin = $request->routeIs('admin.*');

        return view('cashier.turn', $turn->preview($cash) + [
            'sales' => Sale::with('items')->where('cash_register_id', $cash->id)->latest('id')->paginate(25),
            'admin' => $admin,
            'electronicDocument' => $admin ? ElectronicDocument::listing()->where('cash_register_id', $cash->id)->first() : null,
            'testDocuments' => $admin ? ElectronicDocument::listing()->where('test_cash_register_id', $cash->id)->latest('id')->limit(5)->get() : collect(),
            'billingEnabled' => $admin && $cash->closed_at !== null && (bool) ElectronicBillingSetting::whereKey(1)->value('enabled'),
        ]);
    }

    public function settlement(Request $request, CashRegister $cash, TurnSettlement $turn): View
    {
        Gate::authorize('view', $cash);

        return view('cashier.settlement', $turn->preview($cash) + [
            'admin' => $request->routeIs('admin.*'),
        ]);
    }

    public function close(CloseCashRequest $request, CashRegister $cash, TurnSettlement $turn): RedirectResponse
    {
        $turn->close($cash, $request->user(), Pen::cents($request->validated('counted_amount')),
            (int) $request->validated('version'), $request->validated('note'));

        return to_route($request->routeIs('admin.*') ? 'admin.settlement' : 'cashier.settlement', $cash)
            ->with('status', 'Caja cerrada. El arqueo quedó registrado.');
    }

    public function print(Request $request, CashRegister $cash, TurnSettlement $turn): Response
    {
        Gate::authorize('view', $cash);

        return response()->view('cashier.settlement-ticket', $turn->preview($cash) + [
            'embedded' => $request->boolean('vista'),
        ])
            ->header('Cache-Control', 'no-store');
    }

    public function downloadSettlement(CashRegister $cash, TurnSettlement $turn): Response
    {
        Gate::authorize('view', $cash);
        $report = $turn->preview($cash);
        abort_unless($report['summary']['closed'], 404);

        return Pdf::loadView('cashier.settlement-ticket', $report + ['pdf' => true])
            ->setPaper('a4')
            ->download("cierre-caja-{$cash->id}.pdf")
            ->header('Cache-Control', 'private, no-store');
    }

    public function void(VoidSaleRequest $request, Sale $sale, TurnSettlement $turn): RedirectResponse
    {
        $turn->void($sale, $request->user(), $request->validated('reason'));

        return back()->with('status', 'El comprobante consta como anulado y el efectivo como devuelto.');
    }
}
