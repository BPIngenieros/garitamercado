<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMarketSettingsRequest;
use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use App\Models\MarketSettings;
use App\Services\SystemUpdate;
use App\Support\Pen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\Process\Exception\ExceptionInterface as ProcessException;

class MarketSettingsController extends Controller
{
    public function edit(SystemUpdate $update): View
    {
        $updateEnabled = $update->enabled();

        return view('admin.settings', [
            'settings' => MarketSettings::current(),
            'billing' => ElectronicBillingSetting::findOrFail(1),
            'testDocuments' => ElectronicDocument::listing()->where('test', true)->latest('id')->limit(10)->get(),
            'updateEnabled' => $updateEnabled,
            'updateStatus' => $updateEnabled ? $update->status() : [],
        ]);
    }

    public function updateSystem(Request $request, SystemUpdate $update): RedirectResponse|JsonResponse
    {
        abort_unless($update->enabled(), 403);

        $queued = $update->request();
        if ($request->expectsJson()) {
            return $this->updateStatus($update);
        }

        return redirect(route('admin.settings').'#actualizar-sistema')->with(
            'status',
            $queued ? 'Actualización solicitada.' : 'Ya hay una solicitud de actualización registrada.',
        );
    }

    public function systemUpdateStatus(SystemUpdate $update): JsonResponse
    {
        abort_unless($update->enabled(), 403);

        return $this->updateStatus($update);
    }

    private function updateStatus(SystemUpdate $update): JsonResponse
    {
        return response()->json(
            Arr::only($update->status(), ['status', 'message', 'version']),
            headers: ['Cache-Control' => 'no-store, private'],
        );
    }

    public function verifyRepository(SystemUpdate $update): RedirectResponse
    {
        $redirect = redirect(route('admin.settings').'#actualizar-sistema');

        try {
            return $redirect->with('repositoryVersions', $update->compareVersions());
        } catch (RuntimeException|ProcessException $error) {
            report($error);

            return $redirect->with('repositoryError', 'No se pudo comparar la instalación con GitHub. Revisa que Git esté disponible y que el servidor pueda conectarse a GitHub.');
        }
    }

    public function save(SaveMarketSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            $settings = MarketSettings::lockForUpdate()->findOrFail(MarketSettings::ID);
            foreach (['ticket_series' => 'ticket', 'note_series' => 'nota_venta'] as $field => $type) {
                $series = $data[$field];
                $sequences = DB::table('document_sequences');
                if ((clone $sequences)->where('series', $series)->where('document_type', '<>', $type)->exists()) {
                    throw ValidationException::withMessages([$field => 'Esta serie ya pertenece al otro tipo de comprobante.']);
                }
                $sequences->insertOrIgnore(['document_type' => $type, 'series' => $series, 'last_number' => 0]);
            }
            $logo = $request->file('logo');
            $logoPath = $data['remove_logo'] ? null : $settings->logo_path;
            if ($logo) {
                $contents = $logo->get();
                $logoPath = 'garita/logos/'.hash('sha256', $contents).'.png';
                if (! Storage::disk('local')->put($logoPath, $contents)) {
                    throw ValidationException::withMessages(['logo' => 'No se pudo guardar el logotipo.']);
                }
            }
            $settings->update(Arr::except($data, ['logo', 'remove_logo', 'custom_max']) + [
                'logo_path' => $logoPath,
                'custom_max_cents' => Pen::cents($data['custom_max']),
            ]);
        }, attempts: 3);

        return to_route('admin.settings')->with('status', 'Configuración guardada.');
    }
}
