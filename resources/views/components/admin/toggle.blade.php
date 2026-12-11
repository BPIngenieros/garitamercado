@props(['name', 'label', 'checked' => false])
<div>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex min-h-11 items-center gap-2 font-semibold">
        <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) old($name, $checked))
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror class="size-5 accent-emerald-700">
        {{ $label }}
    </label>
    @error($name)<p id="{{ $name }}-error" role="alert" class="text-sm text-red-800">{{ $message }}</p>@enderror
</div>
