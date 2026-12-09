@extends('layouts.admin')
@section('title', $template->exists ? 'Edit '.$template->name : 'New Measurement Form')

@section('content')
    <x-page-header :title="$template->exists ? 'Edit '.$template->name.' form' : 'New measurement form'" subtitle="Changes apply to new measurements only. Saved history is never altered." :back="route('admin.measurement-templates.index')" />
    <form method="POST" action="{{ $template->exists ? route('admin.measurement-templates.update', $template) : route('admin.measurement-templates.store') }}"
          x-data="{ fields: @js(old('fields', $template->exists ? $template->fields->map(fn ($f) => ['label' => $f->label, 'hint' => $f->hint, 'is_required' => $f->is_required])->values() : [['label' => '', 'hint' => '', 'is_required' => false]])) }"
          class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($template->exists) @method('PUT') @endif
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Fields</h2><button type="button" class="btn btn-outline btn-sm" @click="fields.push({ label: '', hint: '', is_required: false })"><x-icon name="plus" /> Add field</button></div>
            <div class="card-body space-y-3">
                @error('fields')<p class="field-error">{{ $message }}</p>@enderror
                <template x-for="(field, i) in fields" :key="i">
                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-beige-100 bg-cream-50 p-3">
                        <span class="w-6 text-center text-xs text-ink-400" x-text="i + 1"></span>
                        <input type="text" :name="'fields[' + i + '][label]'" x-model="field.label" class="input flex-1" placeholder="e.g. Bust" required>
                        <input type="text" :name="'fields[' + i + '][hint]'" x-model="field.hint" class="input w-48" placeholder="Hint (optional)">
                        <label class="flex items-center gap-2 text-xs text-ink-500"><input type="hidden" :name="'fields[' + i + '][is_required]'" value="0"><input type="checkbox" class="checkbox" :name="'fields[' + i + '][is_required]'" value="1" x-model="field.is_required"> Required</label>
                        <div class="flex">
                            <button type="button" class="btn-icon" @click="i > 0 && fields.splice(i - 1, 0, fields.splice(i, 1)[0])" title="Move up">↑</button>
                            <button type="button" class="btn-icon" @click="i < fields.length - 1 && fields.splice(i + 1, 0, fields.splice(i, 1)[0])" title="Move down">↓</button>
                            <button type="button" class="btn-icon hover:text-rose-600" @click="fields.splice(i, 1)"><x-icon name="x" /></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-input name="name" label="Garment name" :value="$template->name" required />
                <x-select name="category_id" label="Linked category" :options="$categories->pluck('name', 'id')" :value="$template->category_id" placeholder="None" />
                <x-textarea name="description" label="Description" :value="$template->description" rows="2" />
                <x-input name="sort_order" type="number" label="Sort order" :value="$template->sort_order ?? 0" min="0" />
                <x-checkbox name="is_active" label="Active" :checked="$template->is_active ?? true" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save form</button>
        </div>
    </form>
@endsection
