<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MarketReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Models\FruitType;
use App\Models\MarketSettings;
use App\Models\Tariff;
use App\Models\User;
use App\Services\ReportService;
use App\Support\ReportTable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function dashboard(ReportService $reports): View
    {
        return view('admin.dashboard', $reports->dashboard());
    }

    public function openRegisters(ReportService $reports): JsonResponse
    {
        $registers = $reports->openRegisters();

        return response()->json([
            'html' => view('admin.open-registers', $registers)->render(),
            'count' => $registers['openCount'],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sales(ReportRequest $request, ReportService $reports): View|Response|BinaryFileResponse
    {
        return $this->listing($request, $reports, true);
    }

    public function cash(ReportRequest $request, ReportService $reports): View|Response|BinaryFileResponse
    {
        return $this->listing($request, $reports, false);
    }

    private function listing(ReportRequest $request, ReportService $reports, bool $sales): View|Response|BinaryFileResponse
    {
        $filters = $request->filters();
        $table = new ReportTable($sales);
        $query = $sales ? $reports->sales($filters) : $reports->cash($filters);
        $rows = $sales ? (clone $query)->orderByDesc('sales.created_at')->orderByDesc('sales.id') : $reports->cashRows($query);
        $totals = fn () => $sales ? $reports->salesTotals($query) : $reports->cashTotals($query);
        $format = $request->validated('formato');
        $settings = MarketSettings::current()->ticketData();
        $title = $sales ? 'Reporte de ventas' : 'Reporte de cajas';
        $route = $sales ? 'admin.sales' : 'admin.cash';
        $data = [
            'table' => $table, 'title' => $title, 'route' => $route, 'filters' => $filters,
            'cashiers' => User::orderBy('name')->pluck('name', 'id'),
            'tariffs' => $sales ? Tariff::orderBy('name')->pluck('name', 'id') : collect(),
            'fruits' => $sales ? FruitType::orderBy('name')->pluck('name') : collect(),
        ];

        $limit = $format === 'pdf' ? 1500 : 15000;
        if ($format) {
            // Lee filas y totales en la misma transacción, y genera el archivo fuera de ella.
            [$aggregate, $records] = DB::transaction(function () use ($totals, $rows, $limit): array {
                $aggregate = $totals();

                return [$aggregate, $aggregate['rows_count'] <= $limit ? $rows->get() : null];
            });
            if ($records !== null) {
                $metadata = [
                    'title' => $title,
                    'company' => $settings['company'],
                    'ruc' => $settings['ruc'],
                    'generated' => now(config('garita.timezone'))->format('d/m/Y H:i').' (Lima)',
                    'criteria' => $this->criteria($data),
                    'metrics' => $table->metrics($aggregate),
                ];
                $filename = $sales ? 'garita-ventas' : 'garita-cajas';
                if ($format === 'xlsx') {
                    return Excel::download(new MarketReportExport($table, $records, $metadata), $filename.'.xlsx', headers: ['Cache-Control' => 'private, no-store']);
                }

                $pdf = Pdf::loadView('admin.report-pdf', [
                    'table' => $table, 'records' => $records, 'metadata' => $metadata,
                    'logo' => MarketSettings::logoDataUri($settings['logo_path']),
                ])->setPaper('a4', 'landscape');
                $pdf->render();
                $engine = $pdf->getDomPDF();
                $canvas = $engine->getCanvas();
                $canvas->page_text(680, $canvas->get_height() - 21, 'Página {PAGE_NUM} de {PAGE_COUNT}', $engine->getFontMetrics()->getFont('DejaVu Sans'), 8);

                return $pdf->download($filename.'.pdf')->withHeaders(['Cache-Control' => 'private, no-store']);
            }
        }

        $data['metrics'] = $table->metrics($totals());
        $data['records'] = $rows->paginate(25)->appends($filters);
        if ($format) {
            $data['exportError'] = "Este formato admite hasta {$limit} filas. Reduce el rango o combina filtros para exportar.";

            return response()->view('admin.report', $data, 422);
        }

        return view('admin.report', $data);
    }

    private function criteria(array $data): string
    {
        $labels = [
            'desde' => 'Desde', 'hasta' => 'Hasta', 'hora_desde' => 'Hora inicial', 'hora_hasta' => 'Hora final',
            'cajero' => 'Cajero', 'caja' => 'Caja', 'tarifa' => 'Tarifa', 'fruta' => 'Fruta', 'tipo' => 'Tipo',
            'estado' => 'Estado', 'diferencia' => 'Diferencia', 'folio' => 'Folio', 'cliente' => 'Cliente', 'placa' => 'Placa',
        ];
        $display = [
            'libre' => 'Otro monto', 'ticket' => 'Ticket', 'nota_venta' => 'Nota de venta', 'valid' => 'Válido',
            'voided' => 'Anulado', 'abierta' => 'Abierta', 'cerrada' => 'Cerrada', 'faltante' => 'Faltante',
            'sobrante' => 'Sobrante', 'cuadre' => 'Cuadre exacto',
        ];
        $criteria = [];
        foreach ($labels as $key => $label) {
            if (! isset($data['filters'][$key]) || $data['filters'][$key] === '') {
                continue;
            }
            $value = $data['filters'][$key];
            $value = match ($key) {
                'cajero' => $data['cashiers'][$value] ?? '#'.$value,
                'tarifa' => $data['tariffs'][$value] ?? ($display[$value] ?? '#'.$value),
                'tipo', 'estado', 'diferencia' => $display[$value],
                default => $value,
            };
            $criteria[] = "{$label}: {$value}";
        }

        return $criteria ? implode(' · ', $criteria).' · Hora de Lima' : 'Sin filtros · Hora de Lima';
    }
}
