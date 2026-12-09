{{-- Toast stack --}}
<div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6" x-data aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white px-4 py-3 shadow-soft"
             :class="toast.type === 'error' ? 'border-rose-200' : 'border-emerald-200'">
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full" :class="toast.type === 'error' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600'">
                <svg x-show="toast.type !== 'error'" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                <svg x-show="toast.type === 'error'" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </span>
            <p class="flex-1 text-sm text-ink-800" x-text="toast.message"></p>
            <button type="button" class="text-ink-400 hover:text-ink-800" @click="$store.toasts.remove(toast.id)">&times;</button>
        </div>
    </template>
</div>

{{-- Confirmation dialog --}}
<div x-data x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" @keydown.escape.window="$store.confirm.answer(false)">
    <div class="absolute inset-0 bg-ink-900/40 backdrop-blur-sm" @click="$store.confirm.answer(false)" x-show="$store.confirm.open" x-transition.opacity></div>
    <div class="card relative w-full max-w-md p-6" x-show="$store.confirm.open" x-transition>
        <div class="flex gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full" :class="$store.confirm.danger ? 'bg-rose-100 text-rose-600' : 'bg-gold-100 text-gold-600'">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <div>
                <h3 class="font-display text-2xl font-semibold text-ink-900" x-text="$store.confirm.title"></h3>
                <p class="mt-1 text-sm text-ink-500" x-text="$store.confirm.message"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn btn-outline" @click="$store.confirm.answer(false)">Cancel</button>
            <button type="button" class="btn" :class="$store.confirm.danger ? 'btn-danger' : 'btn-primary'" @click="$store.confirm.answer(true)" x-text="$store.confirm.action"></button>
        </div>
    </div>
</div>

{{-- Session flash → toast --}}
@foreach (['success' => 'success', 'error' => 'error', 'status' => 'success'] as $key => $type)
    @if (session($key))
        <script>document.addEventListener('alpine:initialized', () => window.toast(@js(session($key)), @js($type)));</script>
    @endif
@endforeach
@if ($errors->any() && ! session('error'))
    <script>document.addEventListener('alpine:initialized', () => window.toast(@js($errors->count() > 1 ? 'Please fix the highlighted fields ('.$errors->count().' issues).' : $errors->first()), 'error'));</script>
@endif
