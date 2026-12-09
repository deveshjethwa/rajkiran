@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null, 'required' => false])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $selected = (string) old($key, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div class="field {{ $attributes->get('wrapper-class') }}">
    @if($label)<label for="{{ $id }}" class="label">{{ $label }}@if($required)<span class="text-blush-600"> *</span>@endif</label>@endif
    <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->except('wrapper-class')->class(['input', 'input-error' => $errors->has($key)]) }}>
        @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if($help)<p class="help">{{ $help }}</p>@endif
    @error($key)<p class="field-error">{{ $message }}</p>@enderror
</div>
