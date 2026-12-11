<?php

namespace App\Http\Controllers;

use App\Http\Requests\DirectSaleRequest;
use App\Models\CashRegister;
use App\Models\Sale;
use App\Services\CashSummary;
use App\Services\DirectSaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DirectSaleController extends Controller
{
    public function store(DirectSaleRequest $request, DirectSaleService $sales, CashSummary $summary): JsonResponse
    {
        $sale = $sales->register($request->user(), $request->intent());

        return response()->json([
            'sale' => CashSummary::ticket($sale),
            'summary' => $summary->forRegister(CashRegister::openFor($request->user()->id)),
            'ticket_html' => $sale->wasRecentlyCreated ? view('cashier.ticket', ['sale' => $sale, 'copy' => false])->render() : null,
        ], $sale->wasRecentlyCreated ? 201 : 200);
    }

    public function lookup(DirectSaleRequest $request, DirectSaleService $sales, CashSummary $summary): JsonResponse
    {
        $sale = $sales->find($request->user(), $request->intent());

        if (! $sale) {
            return response()->json(['sale' => null]);
        }

        return response()->json([
            'sale' => CashSummary::ticket($sale),
            'summary' => $summary->forRegister(CashRegister::openFor($request->user()->id)),
        ]);
    }

    public function reprint(Request $request, Sale $sale): Response
    {
        Gate::authorize('print', $sale);

        $ticket = view('cashier.ticket', [
            'sale' => $sale, 'copy' => true, 'standalone' => $request->boolean('preview'),
        ])->render();
        DB::table('ticket_reprints')->insert([
            'sale_id' => $sale->id,
            'user_id' => $request->user()->id,
            'requested_at' => now(),
        ]);

        return response($ticket)->header('Cache-Control', 'no-store');
    }
}
