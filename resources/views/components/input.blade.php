@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'prefix' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace(['[', ']', '.'], '_', $name));
@endphp
<div class="field {{ $attributes->get('wrapper-class') }}">
    @if($label)<label for="{{ $id }}" class="label">{{ $label }}@if($required)<span class="text-blush-600"> *</span>@endif</label>@endif
    <div class="relative">
        @if($prefix)<span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm text-ink-400">{{ $prefix }}</span>@endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif @required($required)
            {{ $attributes->except(['wrapper-class', 'id'])->class(['input', 'pl-8' => $prefix, 'input-error' => $errors->has($key)]) }}>
    </div>
    @if($help)<p class="help">{{ $help }}</p>@endif
    @error($key)<p class="field-error">{{ $message }}</p>@enderror
</div>
