@extends('layouts.admin')
@section('title', 'Message Templates')

@section('content')
    <x-page-header title="WhatsApp Message Templates" subtitle="Customise the automatic messages. Use {placeholders} to insert order and customer details." :back="route('admin.whatsapp.index')" />

    <div class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm text-sky-900">
        <p class="font-medium">About approved templates</p>
        <p class="mt-1">WhatsApp only allows free-form text within 24 hours of the customer's last message. For other notifications, create a matching template in Meta Business Manager and enter its name below. Its body variables (@{{1}}, @{{2}}…) are filled with the placeholders in the order they appear in your message.</p>
    </div>

    <form method="POST" action="{{ route('admin.whatsapp.templates.update') }}" class="space-y-4">
        @csrf @method('PUT')
        @foreach($events as $event)
            @php $t = $templates->get($event->value); @endphp
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">{{ $event->label() }}</h2>
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="templates[{{ $event->value }}][is_active]" value="0"><input type="checkbox" class="checkbox" name="templates[{{ $event->value }}][is_active]" value="1" @checked($t?->is_active ?? true)> Enabled</label>
                </div>
                <div class="card-body grid gap-4 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <x-textarea :name="'templates['.$event->value.'][body]'" label="Message" :value="$t?->body ?? $event->defaultBody()" rows="3" required />
                        <p class="mt-2 flex flex-wrap gap-1">@foreach($event->placeholders() as $p)<button type="button" data-copy="{{ '{'.$p.'}' }}" class="rounded-md bg-cream-100 px-2 py-0.5 font-mono text-[11px] text-ink-600 hover:bg-blush-50">{{ '{'.$p.'}' }}</button>@endforeach</p>
                    </div>
                    <div class="space-y-4">
                        <x-input :name="'templates['.$event->value.'][provider_template]'" label="Approved template name (optional)" :value="$t?->provider_template" placeholder="order_confirmation" />
                        <x-input :name="'templates['.$event->value.'][language]'" label="Template language" :value="$t?->language ?? 'en'" />
                    </div>
                </div>
            </div>
        @endforeach
        <button class="btn btn-primary btn-lg"><x-icon name="save" /> Save templates</button>
    </form>
@endsection
