<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->folio() }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        html { color: #000; background: #fff; }
        body { width: 72mm; max-width: 100%; margin: 0 auto; padding: 3mm 2mm 5mm; font: 10pt/1.35 system-ui, sans-serif; overflow-wrap: anywhere; }
        header, footer { text-align: center; }
        p { margin: 1mm 0; }
        h1 { margin: 0 0 2mm; font-size: 13pt; }
        .folio { font: bold 12pt monospace; }
        .details { border-block: 1px dashed #000; padding: 2mm 0; margin: 2mm 0; }
        .total { display: flex; justify-content: space-between; gap: 2mm; font-size: 14pt; font-weight: 700; }
        .total, .numbers { font-variant-numeric: tabular-nums; }
        footer { margin-top: 2mm; }
        @media print { .print-control { display: none; } }
    </style>
</head>
<body>
    @if ($standalone ?? false)
        <p class="print-control"><button type="button" onclick="window.print()">Imprimir ticket</button></p>
    @endif
    @php($snapshot = $sale->ticket_snapshot)
    <header>
        @if ($logo = \App\Models\MarketSettings::logoDataUri($snapshot['logo_path'] ?? null))
            <img src="{{ $logo }}" alt="" style="max-width: 28mm; max-height: 14mm; filter: grayscale(1);">
        @endif
        <h1>{{ $snapshot['company'] }}</h1>
        @if ($snapshot['ruc']) <p>RUC: {{ $snapshot['ruc'] }}</p> @endif
        @if ($snapshot['address']) <p>{{ $snapshot['address'] }}</p> @endif
        <p>{{ $sale->document_type === 'nota_venta' ? 'Nota de venta' : 'Ticket de cobro' }}</p>
        <p class="folio">{{ $sale->folio() }}</p>
        @if ($copy) <p><strong>REIMPRESIÓN</strong></p> @endif
        @if ($sale->status === 'voided') <p><strong>ANULADO</strong></p> @endif
    </header>
    <div class="details">
        <p class="numbers">{{ $sale->created_at->timezone(config('garita.timezone'))->format('d/m/Y H:i:s') }}</p>
        <p>Caja #{{ $sale->cash_register_id }} · {{ $snapshot['cashier'] }}</p>
        <p>{{ $snapshot['customer'] }}</p>
        @if ($snapshot['customer_document'] ?? null) <p>Documento: {{ $snapshot['customer_document'] }}</p> @endif
        @php($fruitNames = $sale->fruitNames())
        @if ($fruitNames)
            <p>{{ count($fruitNames) === 1 ? 'Fruta' : 'Frutas' }}: {{ implode(', ', $fruitNames) }}</p>
        @endif
        @if ($sale->plate) <p>Placa: {{ $sale->plate }}</p> @endif
        @if ($sale->notes) <p>Observación: {{ $sale->notes }}</p> @endif
        @if ($sale->hasMultipleItems())
            @foreach ($sale->items as $item)
                <p><strong>{{ $item->concept }}</strong></p>
                <p class="numbers">{{ $item->quantity }} × {{ \App\Support\Pen::format($item->unit_price_cents) }} = {{ \App\Support\Pen::format($item->total_cents) }}</p>
            @endforeach
        @else
            <p><strong>{{ $sale->concept }}</strong></p>
            <p class="numbers">{{ $sale->quantity }} × {{ \App\Support\Pen::format($sale->unit_price_cents) }}</p>
        @endif
    </div>
    <p class="total"><span>Total</span><span>{{ \App\Support\Pen::format($sale->total_cents) }}</span></p>
    @if ($snapshot['footer']) <footer>{{ $snapshot['footer'] }}</footer> @endif
</body>
</html>
