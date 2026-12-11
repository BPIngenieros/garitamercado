<dl class="grid gap-px overflow-hidden rounded-md border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-5">
    @foreach ($metrics as $label => $value)
        <div class="bg-white px-4 py-3">
            <dt class="text-sm text-slate-600">{{ $label }}</dt>
            <dd @if($label === ($liveLabel ?? null)) data-open-count @endif class="mt-1 text-xl font-bold tabular-nums">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
