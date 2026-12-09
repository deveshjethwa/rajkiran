@props(['url', 'field' => 'is_active', 'checked' => false, 'label' => null])
<button type="button" role="switch" aria-checked="{{ $checked ? 'true' : 'false' }}" data-toggle="{{ $url }}" data-field="{{ $field }}" title="{{ $label ?? 'Toggle' }}"
    class="group relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-beige-300 transition aria-checked:bg-emerald-500 disabled:opacity-50">
    <span class="sr-only">{{ $label ?? 'Toggle' }}</span>
    <span class="inline-block h-5 w-5 translate-x-0.5 rounded-full bg-white shadow transition group-aria-checked:translate-x-[22px]"></span>
</button>
