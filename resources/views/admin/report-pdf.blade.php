<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $metadata['title'] }}</title>
    <style>
        @page { margin: 24pt 28pt 34pt; }
        body { font: 8.5pt/1.35 "DejaVu Sans", sans-serif; color: #0f172a; }
        header { border-bottom: 2pt solid #047857; padding-bottom: 8pt; margin-bottom: 9pt; }
        h1 { font-size: 18pt; margin: 2pt 0; }
        p { margin: 2pt 0; }
        .logo { float: right; max-width: 88pt; max-height: 38pt; }
        .meta { color: #475569; }
        table { border-collapse: collapse; width: 100%; }
        td, th { padding: 4pt; text-align: left; vertical-align: top; border-bottom: 0.5pt solid #cbd5e1; overflow-wrap: anywhere; }
        th { color: #fff; background: #065f46; }
        tbody tr:nth-child(even) { background: #f1f5f9; }
        .num { text-align: right; }
        .metrics { margin: 8pt 0 12pt; padding: 6pt; background: #f1f5f9; }
    </style>
</head>
<body>
<header>
    @if($logo)<img class="logo" src="{{ $logo }}" alt="">@endif
    <p>{{ $metadata['company'] }}@if($metadata['ruc']) · RUC {{ $metadata['ruc'] }}@endif</p>
    <h1>{{ $metadata['title'] }}</h1>
    <p class="meta">Generado: {{ $metadata['generated'] }} · Moneda: PEN (S/)</p>
</header>
<p><strong>Filtros:</strong> {{ $metadata['criteria'] }}</p>
<div class="metrics">
    @foreach ($metadata['metrics'] as $label => $value)
        <strong>{{ $label }}:</strong> {{ $value }} @unless($loop->last) · @endunless
    @endforeach
</div>
<table>
    <thead>
        <tr>
            @foreach ($table->columns() as [$label, $type])
                <th class="{{ in_array($type, ['money', 'number'], true) ? 'num' : '' }}">{{ $label }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($records as $record)
            @php($row = $table->row($record))
            <tr>
                @foreach ($table->columns() as $key => [, $type])
                    <td class="{{ in_array($type, ['money', 'number'], true) ? 'num' : '' }}">{{ $table->display($row[$key], $type) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($table->columns()) }}">No hay registros para estos filtros.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
