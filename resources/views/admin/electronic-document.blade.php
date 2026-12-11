<div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0 wrap-anywhere">
        <p class="font-semibold">{{ $document->typeLabel() }} {{ $document->folio() }} · {{ $document->statusLabel() }}</p>
        <p class="mt-1 text-sm text-slate-600">
            {{ $document->issue_date }} · {{ $document->customer_name }}
            @if ($document->customer_number) · {{ $document->customer_number }} @endif
            · {{ \App\Support\Pen::format($document->total_cents) }}
            @if ($registerId = $document->cash_register_id ?? $document->test_cash_register_id)
                · <a class="font-semibold text-operational underline" href="{{ route('admin.turn', $registerId) }}">Caja #{{ $registerId }}</a>
            @endif
        </p>
        @if ($document->sunat_ticket)<p class="mt-1 text-sm text-slate-600">Ticket SUNAT: {{ $document->sunat_ticket }}</p>@endif
        @if ($document->sunat_message)<p class="mt-1 text-sm text-slate-700">{{ $document->sunat_message }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a class="admin-secondary" href="{{ route('admin.documents.download', [$document, 'xml']) }}">XML firmado</a>
        @if ($document->type === '03')
            <a class="admin-secondary" href="{{ route('admin.documents.download', [$document, 'resumen']) }}">XML del resumen</a>
        @endif
        @if ($document->has_cdr)
            <a class="admin-secondary" href="{{ route('admin.documents.download', [$document, 'cdr']) }}">CDR</a>
        @endif
        @if (in_array($document->status, ['pending', 'unknown'], true))
            <form method="POST" action="{{ route('admin.documents.refresh', $document) }}">
                @csrf
                <button class="admin-secondary" type="submit">{{ $document->sunat_ticket ? 'Consultar SUNAT' : 'Reenviar el mismo XML' }}</button>
            </form>
        @endif
    </div>
</div>
