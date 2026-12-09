@extends('layouts.admin')
@section('title', 'Take Measurements')

@php
    $templateData = $templates->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'fields' => $t->fields->map(fn ($f) => $f->only(['key', 'label', 'hint', 'is_required']))->values()])->values();
    $previousValues = $previous ? collect($previous->values)->mapWithKeys(fn ($v) => [$v['key'] => $v['value']]) : collect();
    $previousCustom = $previous ? collect($previous->values)->filter(fn ($v) => $v['custom'] ?? false)->map(fn ($v) => ['label' => $v['label'], 'value' => $v['value']])->values() : collect();
@endphp

@section('content')
    <x-page-header title="Take Measurements" :subtitle="$customer->name.' · '.$customer->customer_code" :back="route('admin.customers.show', $customer).'#measurements'" />

    @if($previous)
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-gold-200 bg-gold-100/50 px-5 py-3 text-sm text-gold-600">
            <x-icon name="history" /> Starting from <strong>{{ $previous->title }}</strong> ({{ $previous->measured_on->format('d M Y') }}). A new record will be created; the original stays unchanged.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.measurements.store', $customer) }}"
          x-data="{
            templates: @js($templateData),
            templateId: @js(old('measurement_template_id', $previous?->measurement_template_id ?? $templates->first()?->id)),
            values: @js(old('values', $previousValues)),
            custom: @js(old('custom', $previousCustom->isNotEmpty() ? $previousCustom : [])),
            unit: @js(old('unit', $previous?->unit ?? 'in')),
            get template() { return this.templates.find(t => t.id == this.templateId) },
            convert(to) {
                if (to === this.unit) return;
                const factor = to === 'cm' ? 2.54 : 1 / 2.54;
                for (const k in this.values) { const n = parseFloat(this.values[k]); if (!isNaN(n)) this.values[k] = (Math.round(n * factor * 4) / 4).toString(); }
                this.custom.forEach(c => { const n = parseFloat(c.value); if (!isNaN(n)) c.value = (Math.round(n * factor * 4) / 4).toString(); });
                this.unit = to;
            }
          }" class="grid gap-6 xl:grid-cols-3">
        @csrf
        <input type="hidden" name="previous_measurement_id" value="{{ $previous?->id }}">
        <input type="hidden" name="redirect_to" value="{{ request('redirect_to') }}">

        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Garment</h2>
                    <div class="flex rounded-full bg-cream-100 p-1 text-sm">
                        <input type="hidden" name="unit" :value="unit">
                        <button type="button" class="rounded-full px-4 py-1.5" :class="unit === 'in' ? 'bg-white shadow font-medium' : 'text-ink-500'" @click="convert('in')">Inches</button>
                        <button type="button" class="rounded-full px-4 py-1.5" :class="unit === 'cm' ? 'bg-white shadow font-medium' : 'text-ink-500'" @click="convert('cm')">Centimetres</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="flex flex-wrap gap-2">
                        <template x-for="t in templates" :key="t.id">
                            <button type="button" @click="templateId = t.id" class="rounded-full border px-4 py-2 text-sm transition" :class="templateId == t.id ? 'border-blush-600 bg-blush-700 text-white' : 'border-beige-200 bg-white hover:border-blush-300'" x-text="t.name"></button>
                        </template>
                        <button type="button" @click="templateId = ''" class="rounded-full border px-4 py-2 text-sm transition" :class="!templateId ? 'border-blush-600 bg-blush-700 text-white' : 'border-beige-200 bg-white hover:border-blush-300'">Custom garment</button>
                    </div>
                    <input type="hidden" name="measurement_template_id" :value="templateId">
                    <div x-show="!templateId" x-cloak class="mt-4 max-w-sm"><x-input name="garment_type" label="Garment name" placeholder="e.g. Jumpsuit" /></div>
                    @error('values')<p class="field-error mt-3">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="card" x-show="template">
                <div class="card-header"><h2 class="card-title" x-text="(template?.name || '') + ' measurements'"></h2><span class="text-xs text-ink-400" x-text="unit === 'cm' ? 'All values in cm' : 'All values in inches'"></span></div>
                <div class="card-body grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <template x-for="f in (template?.fields || [])" :key="f.key">
                        <div class="field">
                            <label class="label" :for="'v_' + f.key"><span x-text="f.label"></span><span x-show="f.is_required" class="text-blush-600"> *</span></label>
                            <input type="text" inputmode="decimal" :id="'v_' + f.key" :name="'values[' + f.key + ']'" x-model="values[f.key]" class="input" :placeholder="f.hint || ''" autocomplete="off">
                        </div>
                    </template>
                </div>
                @foreach($errors->getMessages() as $key => $messages)
                    @if(str_starts_with($key, 'values.'))<p class="field-error px-5 pb-1">{{ $messages[0] }}</p>@endif
                @endforeach
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Custom measurements</h2><button type="button" class="btn btn-outline btn-sm" @click="custom.push({ label: '', value: '' })"><x-icon name="plus" /> Add field</button></div>
                <div class="card-body space-y-3">
                    <p x-show="custom.length === 0" class="text-sm text-ink-400">Add any extra measurement that isn't on the standard form (e.g. "Dori length", "Lehenga can-can").</p>
                    <template x-for="(c, i) in custom" :key="i">
                        <div class="flex gap-3">
                            <input type="text" :name="'custom[' + i + '][label]'" x-model="c.label" class="input" placeholder="Measurement name">
                            <input type="text" inputmode="decimal" :name="'custom[' + i + '][value]'" x-model="c.value" class="input w-36" placeholder="Value">
                            <button type="button" class="btn-icon" @click="custom.splice(i, 1)"><x-icon name="x" /></button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Details</h2></div>
                <div class="card-body space-y-4">
                    <x-input name="title" label="Title" placeholder="Auto: Garment – date" :value="$previous ? $previous->garment_type.' - '.now()->format('d M Y') : null" />
                    <x-input name="measured_on" type="date" label="Measured on" :value="today()->toDateString()" required />
                    <x-textarea name="notes" label="Notes" rows="4" :value="$previous?->notes" placeholder="Fitting preferences: loose at waist, deep back neck…" />
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save to history</button>
        </div>
    </form>
@endsection
