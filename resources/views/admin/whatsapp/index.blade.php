@extends('layouts.admin')
@section('title', 'WhatsApp Messages')

@section('content')
    <x-page-header title="WhatsApp Notifications" subtitle="History of every customer message and its delivery status.">
        @if(auth()->user()->isAdmin())<a href="{{ route('admin.whatsapp.templates') }}" class="btn btn-outline"><x-icon name="notebook-pen" /> Message templates</a>@endif
        <button type="button" class="btn btn-primary" @click="$dispatch('open-modal', 'compose')"><x-icon name="send" /> New message</button>
    </x-page-header>

    @if($configured)
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm text-emerald-800"><x-icon name="circle-check" class="h-5 w-5" /> WhatsApp Business Cloud API is connected. Messages are sent automatically; "Delivered" and "Read" appear only after WhatsApp confirms them.</div>
    @else
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800"><x-icon name="info" class="h-5 w-5" /> The WhatsApp API is not configured, so messages are prepared for click-to-chat. Use the <strong>Send</strong> button to open WhatsApp with the message ready. @if(auth()->user()->isAdmin())<a href="{{ route('admin.settings.edit', 'notifications') }}" class="ml-auto font-medium underline">Configure API</a>@endif</div>
    @endif

    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Phone or customer…">
                <select name="status" class="input w-auto"><option value="">All statuses</option>@foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select>
                <select name="event" class="input w-auto"><option value="">All events</option>@foreach($events as $v => $l)<option value="{{ $v }}" @selected(request('event') === $v)>{{ $l }}</option>@endforeach</select>
            </x-search-bar>
        </div>
        @if($messages->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>When</th><th>Customer</th><th>Message</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($messages as $message)
                        <tr>
                            <td class="whitespace-nowrap text-xs">{{ $message->created_at->format('d M, g:i A') }}<p class="text-ink-400">{{ $message->event?->label() ?? 'Manual' }}</p></td>
                            <td><p>{{ $message->customer?->name ?? '—' }}</p><p class="text-xs text-ink-400">+{{ $message->phone }}</p></td>
                            <td class="max-w-md"><p class="line-clamp-2 text-sm text-ink-600">{{ $message->body }}</p>@if($message->error)<p class="text-xs text-rose-600">{{ $message->error }}</p>@endif</td>
                            <td><x-badge :color="$message->status->color()">{{ $message->status === \App\Enums\WhatsAppStatus::Accepted ? 'Accepted' : $message->status->label() }}</x-badge>
                                @if($message->delivered_at)<p class="mt-1 text-[11px] text-ink-400">Delivered {{ $message->delivered_at->format('d M, g:i A') }}</p>@endif
                                @if($message->read_at)<p class="text-[11px] text-ink-400">Read {{ $message->read_at->format('d M, g:i A') }}</p>@endif</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ $message->clickToChatUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp"><x-icon name="send" /> Send</a>
                                @if($configured && in_array($message->status, [\App\Enums\WhatsAppStatus::Failed, \App\Enums\WhatsAppStatus::ClickToChat]))
                                    <form method="POST" action="{{ route('admin.whatsapp.retry', $message) }}" data-ajax class="inline">@csrf<button class="btn-icon" title="Retry via API"><x-icon name="refresh-cw" /></button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $messages->links() }}</div>
        @else
            <x-empty-state icon="message-circle" title="No messages yet" message="Order, payment and appointment notifications will be logged here." />
        @endif
    </div>

    <x-modal name="compose" title="Message a customer">
        <form method="POST" action="{{ route('admin.whatsapp.send') }}" data-ajax class="space-y-4" x-data="{ q: '', results: [], id: null, label: '' }">
            @csrf
            <input type="hidden" name="customer_id" :value="id">
            <div class="field relative">
                <label class="label">Customer</label>
                <input type="search" x-model="q" @input.debounce.300ms="if (q.length > 1) { const r = await fetch('{{ route('admin.customers.lookup') }}?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }); results = await r.json() }" class="input" placeholder="Search customer…" x-show="!id">
                <p x-show="id" class="flex justify-between rounded-xl bg-blush-50 px-4 py-2.5 text-sm"><span x-text="label"></span><button type="button" class="text-blush-700" @click="id = null; q = ''">Change</button></p>
                <div x-show="results.length && !id" class="card absolute z-10 mt-1 w-full p-1">
                    <template x-for="c in results" :key="c.id"><button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-cream-100" @click="id = c.id; label = c.name + ' · ' + c.phone; results = []" x-text="c.name + ' · ' + c.phone"></button></template>
                </div>
            </div>
            <x-textarea name="body" label="Message" rows="5" required />
            <button class="btn btn-whatsapp w-full"><x-icon name="send" /> {{ $configured ? 'Send via WhatsApp API' : 'Open in WhatsApp' }}</button>
        </form>
    </x-modal>
@endsection
