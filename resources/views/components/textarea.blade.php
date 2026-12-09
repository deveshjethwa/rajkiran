@props(['name', 'label' => null, 'value' => null, 'help' => null, 'required' => false, 'rows' => 3])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div class="field {{ $attributes->get('wrapper-class') }}">
    @if($label)<label for="{{ $id }}" class="label">{{ $label }}@if($required)<span class="text-blush-600"> *</span>@endif</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->except('wrapper-class')->class(['input', 'input-error' => $errors->has($key)]) }}>{{ old($key, $value) }}</textarea>
    @if($help)<p class="help">{{ $help }}</p>@endif
    @error($key)<p class="field-error">{{ $message }}</p>@enderror
</div>
