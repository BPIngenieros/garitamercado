@props(['name', 'label', 'value' => '', 'type' => 'text', 'options' => null, 'help' => null])

@php
    $id = 'field-'.$name;
    $current = old($name, $value);
    $describedBy = trim(($help ? $id.'-help ' : '').($errors->has($name) ? $id.'-error' : ''));
@endphp
<div class="min-w-0">
    <label for="{{ $id }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class(['admin-input']) }}
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($name) aria-invalid="true" @enderror>
            @foreach ($options as $key => $option)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $option }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @unless(in_array($type, ['password','file'], true)) value="{{ is_scalar($current) ? $current : '' }}" @endunless
            {{ $attributes->class(['admin-input']) }}
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($name) aria-invalid="true" @enderror>
    @endif
    @if ($help)<p id="{{ $id }}-help" class="mt-1 text-sm text-slate-600">{{ $help }}</p>@endif
    @error($name)<p id="{{ $id }}-error" role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
</div>
