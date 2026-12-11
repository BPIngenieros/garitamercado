<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashRegister;
use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use App\Models\Sale;
use App\Services\ElectronicBilling;
use App\Support\PeruvianRuc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ElectronicBillingController extends Controller
{
    public function save(Request $request): RedirectResponse
    {
        $request->merge([
            'receipt_series' => strtoupper($request->string('receipt_series')->trim()->value()),
            'invoice_series' => strtoupper($request->string('invoice_series')->trim()->value()),
        ]);
        $data = $request->validate([
            'issuer_ruc' => ['required', 'string', 'digits:11'],
            'legal_name' => ['required', 'string', 'max:160', 'not_regex:/\]\]>/'],
            'issuer_address' => ['required', 'string', 'max:200', 'not_regex:/\]\]>/'],
            'ubigeo' => ['required', 'digits:6'],
            'establishment' => ['required', 'digits:4'],
            'tax' => ['required', Rule::in(['10', '20', '30'])],
            'receipt_series' => ['required', 'regex:/\AB[A-Z0-9]{3}\z/'],
            'invoice_series' => ['required', 'regex:/\AF[A-Z0-9]{3}\z/'],
            'receipt_start' => ['required', 'integer', 'between:1,99999999'],
            'invoice_start' => ['required', 'integer', 'between:1,99999999'],
            'sol_user' => ['nullable', 'string', 'max:50', 'regex:/\A[A-Za-z0-9._-]+\z/'],
            'sol_password' => ['nullable', 'string', 'max:128'],
            'certificate' => ['nullable', 'file', 'extensions:p12,pfx', 'max:64'],
            'certificate_password' => ['nullable', 'string', 'max:256'],
        ]);
        if (! PeruvianRuc::valid($data['issuer_ruc'])) {
            throw ValidationException::withMessages(['issuer_ruc' => 'Ingresa un RUC válido.']);
        }
        $credentials = array_filter(Arr::only($data, ['sol_user', 'sol_password']), fn ($value) => $value !== null);
        $certificate = [];
        if ($file = $request->file('certificate')) {
            if (! @openssl_pkcs12_read($file->get(), $parts, $data['certificate_password'] ?? '')
                || ! isset($parts['cert'], $parts['pkey'])
                || ! openssl_x509_check_private_key($parts['cert'], $parts['pkey'])) {
                throw ValidationException::withMessages(['certificate' => 'No se pudo abrir el certificado. Revisa el archivo y su contraseña.']);
            }
            $dates = openssl_x509_parse($parts['cert']);
            if (! $dates || $dates['validFrom_time_t'] > time() || $dates['validTo_time_t'] <= time()) {
                throw ValidationException::withMessages(['certificate' => 'El certificado digital no está vigente.']);
            }
            $certificate = [
                'signing_pem' => $parts['cert'].PHP_EOL.$parts['pkey'],
                'certificate_expires_at' => Carbon::createFromTimestamp($dates['validTo_time_t']),
            ];
        }

        DB::transaction(function () use ($data, $credentials, $certificate): void {
            $settings = ElectronicBillingSetting::lockForUpdate()->findOrFail(1);
            if ($settings->ruc !== null && $settings->ruc !== $data['issuer_ruc']) {
                $settings->forceFill(['signing_pem' => null, 'certificate_expires_at' => null, 'sol_user' => null, 'sol_password' => null]);
            }
            $settings->forceFill(Arr::except($data, [
                'sol_user', 'sol_password', 'certificate', 'certificate_password', 'issuer_ruc', 'issuer_address',
            ]) + ['ruc' => $data['issuer_ruc'], 'address' => $data['issuer_address']] + $credentials + $certificate);
            if ($settings->isDirty()) {
                $settings->forceFill(['enabled' => false])->save();
            }
        }, attempts: 3);

        return redirect(route('admin.settings').'#sunat')->with('status', 'Configuración SUNAT guardada. Revisa el estado de la emisión real.');
    }

    public function toggle(Request $request, ElectronicBilling $billing): RedirectResponse
    {
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        if ($enabled) {
            $request->validate(['production_confirmed' => 'accepted'], ['production_confirmed.accepted' => 'Confirma los datos del emisor antes de activar la emisión real.']);
        }
        DB::transaction(function () use ($enabled, $billing): void {
            $settings = ElectronicBillingSetting::lockForUpdate()->findOrFail(1);
            if ($enabled) {
                $billing->checkSettings($settings, false);
            }
            $settings->forceFill(['enabled' => (bool) $enabled])->save();
        }, attempts: 3);

        return redirect(route('admin.settings').'#sunat')->with('status', $enabled ? 'Emisión real activada.' : 'Emisión real desactivada.');
    }

    public function test(Request $request, ElectronicBilling $billing, string $type): RedirectResponse
    {
        $document = $billing->issue(null, $request->user()->id, $type,
            $type === ElectronicDocument::INVOICE ? '20131312955' : null,
            $type === ElectronicDocument::INVOICE ? 'CLIENTE DE PRUEBA' : null);

        return redirect(route('admin.settings').'#sunat')->with('status', 'Prueba '.$document->folio().': '.$document->statusLabel().'.');
    }

    public function testTurn(Request $request, CashRegister $cash, ElectronicBilling $billing, string $type): RedirectResponse
    {
        $document = $billing->issue($cash, $request->user()->id, $type,
            $type === ElectronicDocument::INVOICE ? '20131312955' : '12345678',
            'CLIENTE DE PRUEBA', test: true);

        return redirect(route('admin.turn', $cash).'#sunat-turn')
            ->with('sunat_test', true)
            ->with('status', 'Prueba de '.strtolower($document->typeLabel()).' '.$document->folio().': '.$document->statusLabel().'.');
    }

    public function issue(Request $request, CashRegister $cash, ElectronicBilling $billing, string $type): RedirectResponse
    {
        $invoice = $type === ElectronicDocument::INVOICE;
        $data = $request->validate([
            'customer_number' => [$invoice ? 'required' : 'nullable', 'string', 'digits:'.($invoice ? 11 : 8)],
            'customer_name' => [$invoice ? 'required' : 'nullable', 'required_with:customer_number', 'string', 'max:160', 'not_regex:/\]\]>/'],
            'confirmed' => ['accepted'],
        ], ['confirmed.accepted' => 'Confirma que corresponde emitir el consolidado como un solo comprobante.']);
        $number = $data['customer_number'] ?? null;
        if ($invoice && ! PeruvianRuc::valid($number)) {
            throw ValidationException::withMessages(['customer_number' => 'Ingresa un RUC válido para la factura.']);
        }
        $document = $billing->issue($cash, $request->user()->id, $type, $number, $number === null ? null : $data['customer_name']);

        return to_route('admin.turn', $cash)->with('status', $document->typeLabel().' '.$document->folio().': '.$document->statusLabel().'.');
    }

    public function prepare(CashRegister $cash, string $type): View|RedirectResponse
    {
        if ($cash->closed_at === null || ElectronicDocument::where('cash_register_id', $cash->id)->exists()
            || ! ElectronicBillingSetting::whereKey(1)->value('enabled')) {
            return to_route('admin.turn', $cash)->withErrors(['billing' => 'La caja no está disponible para emitir un comprobante.']);
        }
        $total = (int) Sale::where('cash_register_id', $cash->id)->where('status', 'valid')->sum('total_cents');
        if ($total <= 0) {
            return to_route('admin.turn', $cash)->withErrors(['billing' => 'Esta caja no tiene cobros válidos para facturar.']);
        }
        $invoice = $type === ElectronicDocument::INVOICE;

        return view('admin.sunat-issue', compact('cash', 'type', 'total', 'invoice'));
    }

    public function index(): View
    {
        $documents = ElectronicDocument::listing()->where('test', false)->latest('id')->paginate(25);

        return view('admin.electronic-documents', compact('documents'));
    }

    public function refresh(ElectronicDocument $document, ElectronicBilling $billing): RedirectResponse
    {
        $document = $billing->refresh($document);

        return back()->with('status', $document->folio().': '.$document->statusLabel().'.');
    }

    public function download(ElectronicDocument $document, string $file): Response
    {
        $stem = $document->summary_xml ? $document->summaryName() : $document->xmlName();
        [$name, $contents, $mime] = match ($file) {
            'xml' => [$document->xmlName().'.xml', $document->xml, 'application/xml'],
            'resumen' => [$stem.'.xml', $document->summary_xml, 'application/xml'],
            'cdr' => ['R-'.$stem.'.zip', $document->cdr ? base64_decode($document->cdr, true) : null, 'application/zip'],
        };
        abort_unless(is_string($contents), 404);

        return response($contents, 200, [
            'Content-Type' => $mime, 'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
