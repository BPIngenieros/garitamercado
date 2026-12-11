<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use App\Models\Sale;
use App\Support\PeruvianRuc;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ElectronicBilling
{
    public function __construct(private SunatGateway $sunat) {}

    public function issue(?CashRegister $cash, int $actor, string $type, ?string $number, ?string $name, bool $test = false): ElectronicDocument
    {
        $test = $test || $cash === null;
        [$document, $settings] = DB::transaction(function () use ($cash, $actor, $type, $number, $name, $test): array {
            $settings = ElectronicBillingSetting::lockForUpdate()->findOrFail(1);
            $total = 1180;
            if ($cash !== null) {
                $register = CashRegister::lockForUpdate()->findOrFail($cash->id);
                if ($register->closed_at === null) {
                    $this->reject('Solo se pueden emitir comprobantes de cajas cerradas.');
                }
                if (! $test && ElectronicDocument::where('cash_register_id', $register->id)->exists()) {
                    $this->reject('Esta caja ya tiene un comprobante registrado.');
                }
                if (! $test && ! $settings->enabled) {
                    $this->reject('Activa la facturación electrónica en Configuración antes de emitir.');
                }
                $total = (int) Sale::where('cash_register_id', $register->id)->where('status', 'valid')->sum('total_cents');
                if ($total <= 0) {
                    $this->reject('Esta caja no tiene cobros válidos para facturar.');
                }
                if ($type === ElectronicDocument::RECEIPT && $total > 70000 && $number === null) {
                    throw ValidationException::withMessages(['customer_number' => 'Para una boleta mayor de S/ 700, ingresa el DNI y el nombre del cliente.']);
                }
            }
            $this->checkSettings($settings, $test);
            $receipt = $type === ElectronicDocument::RECEIPT;
            $series = $receipt ? $settings->receipt_series : $settings->invoice_series;
            $start = $test ? 1 : ($receipt ? $settings->receipt_start : $settings->invoice_start);
            $issuedAt = now('America/Lima')->toDateTimeImmutable();
            $date = $issuedAt->format('Y-m-d');
            $documents = ElectronicDocument::where('test', $test)->where('ruc', $settings->ruc);
            $next = max($start, 1 + (int) (clone $documents)->where('series', $series)->max('number'));
            $summary = $receipt ? 1 + (int) (clone $documents)->where('issue_date', $date)->max('summary_number') : null;
            if ($next > 99999999 || $summary > 99999) {
                $this->reject('El correlativo disponible superó el límite de SUNAT.');
            }
            $document = new ElectronicDocument;
            $document->forceFill([
                'cash_register_id' => $test ? null : $cash?->id,
                'test_cash_register_id' => $test ? $cash?->id : null,
                'user_id' => $actor, 'test' => $test,
                'ruc' => $settings->ruc, 'type' => $type, 'series' => $series, 'number' => $next,
                'issue_date' => $date, 'summary_number' => $summary, 'customer_number' => $number,
                'customer_name' => $name ?? 'CLIENTE VARIOS', 'total_cents' => $total,
                'status' => 'unknown', 'sunat_message' => 'XML firmado. Envío por verificar.',
            ]);
            try {
                $signed = $this->sunat->sign($document, $settings, $issuedAt);
            } catch (Throwable) {
                $this->reject('No se pudo firmar el XML. Revisa el certificado y los datos tributarios.');
            }
            $document->forceFill($signed)->save();

            return [$document, $settings];
        }, attempts: 3);

        return $this->send($document, $settings);
    }

    public function checkSettings(ElectronicBillingSetting $settings, bool $test): void
    {
        if (! PeruvianRuc::valid($settings->ruc ?? '') || ! $settings->legal_name || ! $settings->address
            || ! $settings->ubigeo || ! $settings->tax || ! $settings->certificateReady()) {
            $this->reject('Completa los datos tributarios y registra un certificado digital vigente.');
        }
        if (! $test && (! $settings->sol_user || ! $settings->sol_password)) {
            $this->reject('Registra el usuario secundario y la contraseña SOL.');
        }
    }

    public function refresh(ElectronicDocument $document): ElectronicDocument
    {
        return $this->send($document, ElectronicBillingSetting::findOrFail(1), retry: true);
    }

    private function send(ElectronicDocument $document, ElectronicBillingSetting $settings, bool $retry = false): ElectronicDocument
    {
        $lock = Cache::lock('sunat-document-'.$document->id, 120);
        if (! $lock->get()) {
            $this->reject('Ya se está verificando este comprobante.');
        }

        try {
            $document->refresh();
            if (! in_array($document->status, ['unknown', 'pending'], true)) {
                return $document;
            }
            if (! $document->test && ($document->ruc !== $settings->ruc || ! $settings->sol_user || ! $settings->sol_password)) {
                $this->reject('Para verificar este comprobante, configura las credenciales SOL de su RUC emisor.');
            }
            if ($retry && $document->status === 'unknown' && (! $document->test && ! $settings->enabled)) {
                $this->reject('Activa la facturación electrónica para volver a enviar el XML.');
            }
            if ($retry && $document->status === 'unknown' && $document->issue_date !== now('America/Lima')->toDateString()) {
                $this->reject('El envío no fue confirmado el día de emisión. Verifica el folio en SUNAT antes de realizar otra operación.');
            }
            try {
                $response = $document->sunat_ticket
                    ? $this->sunat->consult($document, $settings)
                    : $this->sunat->transmit($document, $settings);
            } catch (Throwable) {
                $response = ['sunat_message' => 'No se pudo confirmar la respuesta de SUNAT. El XML y el folio siguen registrados.'];
            }
            $document->forceFill($response)->save();

            return $document;
        } finally {
            $lock->release();
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['billing' => $message]);
    }
}
