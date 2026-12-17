<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $summary['closed'] ? 'Cierre de caja' : 'Pre-cierre de caja' }} #{{ $cash->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0 auto; font: 10pt/1.35 system-ui, sans-serif; color: #000; background: #fff; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
        h1 { font-size: 13pt; }
        h1, p { margin: 1mm 0; }
        .line { border-top: 1px dashed #000; margin: 2mm 0; padding-top: 2mm; }
        @if ($pdf ?? false)
            @page { margin: 16mm; }
            body { font-family: 'DejaVu Sans', sans-serif; word-wrap: break-word; }
            h1 { font-size: 19pt; }
        @else
            @page { margin: 0; }
            body { width: 72mm; max-width: 100%; padding: 3mm 2mm 5mm; }
            @if ($embedded ?? false)
                @media screen { body { width: 100%; padding: 16px 20px; } }
            @endif
            @media print { button { display: none; } }
        @endif
    </style>
</head>
<body data-settlement-report>
@unless (($embedded ?? false) || ($pdf ?? false))
    <button type="button" onclick="window.print()">Imprimir resumen</button>
@endunless
<p>{{ $summary['company'] }}</p>
<h1>{{ $summary['closed'] ? 'Cierre de caja' : 'Pre-cierre de caja · PRELIMINAR' }} #{{ $cash->id }}</h1>
<p>Cajero: {{ $summary['cashier'] }}</p>
<p>Apertura: {{ $cash->opened_at->timezone(config('garita.timezone'))->format('d/m/Y H:i:s') }}</p>
@if ($summary['closed'])
    <p>Cierre: {{ $cash->closed_at->timezone(config('garita.timezone'))->format('d/m/Y H:i:s') }}</p>
    @if ($summary['closed_by_name'] ?? null) <p>Registrado por: {{ $summary['closed_by_name'] }}</p> @endif
@else
    <p>Resumen al {{ now()->timezone(config('garita.timezone'))->format('d/m/Y H:i:s') }}</p>
@endif
<div class="line">
    <p>Comprobantes válidos: {{ $summary['tickets'] }}</p>
    <p>Ingresos válidos: {{ $summary['entries'] }}</p>
    @foreach ($summary['groups'] as $group)
        <p>{{ $group['concept'] }} × {{ $group['entries'] }} · {{ \App\Support\Pen::format($group['cents']) }}</p>
    @endforeach
</div>
<p>Efectivo inicial: {{ \App\Support\Pen::format($summary['opening']) }}</p>
<p>Cobros válidos: {{ \App\Support\Pen::format($summary['total']) }}</p>
<p>Anulados y devueltos: {{ $summary['voided_documents'] }} · {{ \App\Support\Pen::format($summary['voided_cents']) }}</p>
<p><strong>Esperado: {{ \App\Support\Pen::format($summary['expected']) }}</strong></p>
@if ($summary['closed'] && $cash->counted_cents !== null)
    <p>Contado: {{ \App\Support\Pen::format($cash->counted_cents) }}</p>
    <p>{{ $cash->difference_cents < 0 ? 'Faltante' : ($cash->difference_cents > 0 ? 'Sobrante' : 'Cuadre exacto') }}:
        {{ $cash->difference_cents > 0 ? '+' : '' }}{{ \App\Support\Pen::format($cash->difference_cents) }}</p>
    @if ($cash->closing_note) <p>Observación: {{ $cash->closing_note }}</p> @endif
@endif
</body>
</html>
