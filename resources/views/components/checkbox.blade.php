@props(['name', 'label', 'checked' => false, 'help' => null, 'value' => '1'])
<label class="flex cursor-pointer items-start gap-3 rounded-xl border border-beige-200 bg-white px-4 py-3 transition hover:border-blush-200">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked)) {{ $attributes->merge(['class' => 'checkbox mt-0.5']) }}>
    <span>
        <span class="block text-sm font-medium text-ink-800">{{ $label }}</span>
        @if($help)<span class="block text-xs text-ink-400">{{ $help }}</span>@endif
    </span>
</label>
