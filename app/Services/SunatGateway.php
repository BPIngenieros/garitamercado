<?php

namespace App\Services;

use App\Models\ElectronicBillingSetting;
use App\Models\ElectronicDocument;
use DateTimeImmutable;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\See;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\ExtService;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SummarySender;
use Greenter\Ws\Services\SunatEndpoints;
use NumberFormatter;
use RuntimeException;

class SunatGateway
{
    public function sign(ElectronicDocument $document, ElectronicBillingSetting $settings, DateTimeImmutable $issuedAt): array
    {
        $company = (new Company)->setRuc($document->ruc)->setRazonSocial($settings->legal_name)
            ->setAddress((new Address)->setUbigueo($settings->ubigeo)->setDireccion($settings->address)
                ->setCodLocal($settings->establishment));
        $buyerType = match (true) {
            $document->type === ElectronicDocument::INVOICE => '6',
            $document->customer_number !== null => '1',
            default => '0',
        };
        $buyerNumber = $document->customer_number ?? '-';
        $client = (new Client)->setTipoDoc($buyerType)->setNumDoc($buyerNumber)->setRznSocial($document->customer_name);
        $total = $document->total_cents / 100;
        $taxable = $settings->tax === '10';
        $baseCents = $taxable ? intdiv($document->total_cents * 100 + 59, 118) : $document->total_cents;
        $base = $baseCents / 100;
        $tax = ($document->total_cents - $baseCents) / 100;
        $formatter = new NumberFormatter('es_PE', NumberFormatter::SPELLOUT);
        $legend = sprintf('SON %s CON %02d/100 SOLES', mb_strtoupper($formatter->format(intdiv($document->total_cents, 100))), $document->total_cents % 100);
        $invoice = (new Invoice)->setUblVersion('2.1')->setTipoOperacion('0101')->setTipoDoc($document->type)
            ->setSerie($document->series)->setCorrelativo((string) $document->number)->setFechaEmision($issuedAt)
            ->setTipoMoneda('PEN')->setCompany($company)->setClient($client)
            ->setMtoIGV($tax)->setTotalImpuestos($tax)->setValorVenta($base)->setSubTotal($total)->setMtoImpVenta($total)
            ->setDetails([(new SaleDetail)->setCodProducto('GARITA')->setUnidad('ZZ')->setCantidad(1)
                ->setDescripcion('Servicio de ingreso de mercadería - consolidado de caja')
                ->setMtoValorUnitario($base)->setMtoValorVenta($base)->setMtoBaseIgv($base)
                ->setTipAfeIgv($settings->tax)->setPorcentajeIgv($taxable ? 18 : 0)
                ->setIgv($tax)->setTotalImpuestos($tax)->setMtoPrecioUnitario($total)])
            ->setLegends([(new Legend)->setCode('1000')->setValue($legend)]);
        if ($document->type === ElectronicDocument::INVOICE) {
            $invoice->setFormaPago(new FormaPagoContado);
        }

        $summaryLine = (new SummaryDetail)->setTipoDoc(ElectronicDocument::RECEIPT)
            ->setSerieNro($document->folio())->setEstado('1')->setClienteTipo($buyerType)
            ->setClienteNro($buyerNumber)->setTotal($total)->setMtoIGV($tax)->setPorcentajeIgv($taxable ? 18 : null);
        $setBase = match ($settings->tax) {
            '10' => 'setMtoOperGravadas',
            '20' => 'setMtoOperExoneradas',
            '30' => 'setMtoOperInafectas',
        };
        $invoice->{$setBase}($base);
        $summaryLine->{$setBase}($base);

        $signer = new See(SoapClient::createSecure());
        $signer->setBuilderOptions(['autoescape' => 'html']);
        $signer->setCertificate($settings->signing_pem);
        $xml = $signer->getXmlSigned($invoice) ?: throw new RuntimeException('No se pudo firmar el comprobante.');
        $summaryXml = null;
        if ($document->type === ElectronicDocument::RECEIPT) {
            $summary = (new Summary)->setCompany($company)->setMoneda('PEN')->setFecGeneracion($issuedAt)
                ->setFecResumen($issuedAt)->setCorrelativo((string) $document->summary_number)->setDetails([$summaryLine]);
            $summaryXml = $signer->getXmlSigned($summary) ?: throw new RuntimeException('No se pudo firmar el resumen SUNAT.');
        }

        return ['xml' => $xml, 'summary_xml' => $summaryXml];
    }

    public function transmit(ElectronicDocument $document, ElectronicBillingSetting $settings): array
    {
        $client = $this->client($document, $settings);
        if ($document->summary_xml !== null) {
            $sender = new SummarySender;
            $sender->setClient($client);
            $result = $sender->send($document->summaryName(), $document->summary_xml);
            if ($result instanceof SummaryResult && $result->isSuccess() && $result->getTicket()) {
                return [
                    'status' => 'pending', 'sunat_ticket' => $result->getTicket(),
                    'sunat_message' => 'Resumen recibido por SUNAT. Consulta el ticket para obtener el CDR.',
                ];
            }

            return ['status' => 'unknown', 'sunat_message' => $this->unconfirmed($result?->getError()?->getCode())];
        }

        $sender = new BillSender;
        $sender->setClient($client);

        return $this->readCdr($sender->send($document->xmlName(), $document->xml), 'unknown');
    }

    public function consult(ElectronicDocument $document, ElectronicBillingSetting $settings): array
    {
        $service = new ExtService;
        $service->setClient($this->client($document, $settings));

        return $this->readCdr($service->getStatus($document->sunat_ticket), 'pending');
    }

    private function client(ElectronicDocument $document, ElectronicBillingSetting $settings): SoapClient
    {
        // Greenter recibe opciones explícitas para mantener la verificación TLS del servidor.
        $client = new SoapClient('', [
            'connection_timeout' => 8,
            'stream_context' => stream_context_create([
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
                'http' => ['timeout' => 20],
            ]),
        ]);
        $client->setService($document->test ? SunatEndpoints::FE_BETA : SunatEndpoints::FE_PRODUCCION);
        $client->setCredentials($document->ruc.($document->test ? 'MODDATOS' : $settings->sol_user),
            $document->test ? 'moddatos' : $settings->sol_password);

        return $client;
    }

    private function readCdr(?BillResult $result, string $fallback): array
    {
        $cdr = $result?->getCdrResponse();
        if ($cdr !== null && $result->getCdrZip() && ctype_digit($cdr->getCode() ?? '')) {
            $code = (int) $cdr->getCode();
            $message = implode(' · ', array_filter([$cdr->getDescription(), ...($cdr->getNotes() ?? [])]));

            return [
                'status' => match (true) {
                    $code === 0 => 'accepted',
                    $code >= 2000 && $code <= 3999 => 'rejected',
                    default => $fallback,
                },
                'cdr' => base64_encode($result->getCdrZip()),
                'sunat_message' => $code.' · '.mb_substr($message, 0, 4000),
            ];
        }

        return ['status' => $fallback, 'sunat_message' => $this->unconfirmed($result?->getError()?->getCode())];
    }

    private function unconfirmed(?string $code): string
    {
        if ($code === '98') {
            return 'SUNAT todavía está procesando el resumen.';
        }
        if ($code === '0127') {
            return 'SUNAT todavía no encuentra el ticket del resumen (0127). Vuelve a consultarlo más tarde.';
        }
        if (in_array($code, ['0102', '0103', '0104'], true)) {
            return 'SUNAT no autorizó la operación con las credenciales de este ambiente ('.$code.').';
        }

        return 'No se obtuvo un CDR concluyente de SUNAT'.($code !== null && ctype_digit($code) ? ' (código '.$code.').' : '.');
    }
}
