{{-- Date + time slot picker. Expects optional $date, $slot, $max --}}
<div x-data="{
        date: @js(old('appointment_date', $date ?? '')),
        slot: @js(old('time_slot', $slot ?? '')),
        slots: [], open: true, loading: false, loaded: false,
        async load() {
            if (!this.date) return;
            this.loading = true;
            try {
                const res = await fetch(@js(route('appointments.slots')) + '?date=' + this.date, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.slots = data.slots || []; this.open = data.open; this.loaded = true;
                if (!this.slots.some(s => s.time === this.slot && s.available)) this.slot = '';
            } finally { this.loading = false; }
        }
    }" x-init="load()" class="space-y-4">
    <div class="field">
        <label class="label" for="appointment_date">Preferred date <span class="text-blush-600">*</span></label>
        <input id="appointment_date" type="date" name="appointment_date" x-model="date" @change="load()" min="{{ today()->toDateString() }}" @if(! empty($max)) max="{{ $max }}" @endif required class="input @error('appointment_date') input-error @enderror">
        @error('appointment_date')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <p class="label">Available time slots <span class="text-blush-600">*</span></p>
        <input type="hidden" name="time_slot" :value="slot">
        <p x-show="!date" class="rounded-xl border border-dashed border-beige-300 px-4 py-6 text-center text-sm text-ink-400">Choose a date to see available times.</p>
        <div x-show="loading" class="grid grid-cols-3 gap-2 sm:grid-cols-4">@for($i = 0; $i < 8; $i++)<div class="skeleton h-10"></div>@endfor</div>
        <p x-show="date && loaded && !loading && (!open || slots.length === 0)" x-cloak class="rounded-xl bg-rose-50 px-4 py-4 text-center text-sm text-rose-700">We're closed or fully booked on this day. Please choose another date.</p>
        <div x-show="!loading && slots.length" x-cloak class="grid grid-cols-3 gap-2 sm:grid-cols-4">
            <template x-for="s in slots" :key="s.time">
                <button type="button" @click="s.available && (slot = s.time)" :disabled="!s.available"
                        class="rounded-xl border px-2 py-2.5 text-sm transition"
                        :class="slot === s.time ? 'border-blush-600 bg-blush-700 text-white shadow-soft' : (s.available ? 'border-beige-200 bg-white hover:border-blush-300' : 'cursor-not-allowed border-beige-100 bg-cream-200 text-ink-400 line-through')"
                        x-text="s.label"></button>
            </template>
        </div>
        @error('time_slot')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>
