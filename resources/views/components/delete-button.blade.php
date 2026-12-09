@props(['url', 'confirm' => 'This will be permanently deleted.', 'label' => null, 'title' => 'Delete this item?'])
<form method="POST" action="{{ $url }}" data-ajax data-confirm="{{ $confirm }}" data-confirm-title="{{ $title }}" data-confirm-action="Delete" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => $label ? 'btn btn-sm btn-outline text-rose-600 hover:border-rose-200 hover:bg-rose-50' : 'btn-icon hover:text-rose-600 hover:bg-rose-50']) }} title="Delete">
        <x-icon name="trash-2" />@if($label)<span>{{ $label }}</span>@endif
    </button>
</form>
