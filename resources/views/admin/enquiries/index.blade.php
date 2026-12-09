@extends('layouts.admin')
@section('title', 'Enquiries')

@section('content')
    <x-page-header title="Customer Enquiries" subtitle="Contact form and design requests from the website." />
    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Name, phone or message…">
                <select name="status" class="input w-auto"><option value="">All statuses</option>@foreach(\App\Models\Enquiry::STATUSES as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select>
                <select name="type" class="input w-auto"><option value="">All types</option><option value="contact" @selected(request('type') === 'contact')>Contact</option><option value="design" @selected(request('type') === 'design')>Design request</option></select>
            </x-search-bar>
        </div>
        @if($enquiries->isNotEmpty())
            @foreach($enquiries as $enquiry)
                <a href="{{ route('admin.enquiries.show', $enquiry) }}" class="flex items-start gap-4 border-b border-beige-100 px-5 py-4 last:border-0 hover:bg-cream-50 {{ $enquiry->status === 'new' ? 'bg-blush-50/40' : '' }}">
                    <span class="mt-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $enquiry->type === 'design' ? 'bg-gold-100 text-gold-600' : 'bg-blush-100 text-blush-700' }}"><x-icon :name="$enquiry->type === 'design' ? 'images' : 'mail'" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2"><p class="font-medium">{{ $enquiry->name }}</p><span class="text-xs text-ink-400">{{ $enquiry->phone }}</span>
                            <x-badge :color="['new' => 'blush', 'contacted' => 'sky', 'converted' => 'emerald', 'closed' => 'stone'][$enquiry->status] ?? 'stone'">{{ \App\Models\Enquiry::STATUSES[$enquiry->status] ?? $enquiry->status }}</x-badge></div>
                        <p class="text-sm text-ink-600">{{ $enquiry->subject ?: ($enquiry->service?->name ?? 'General enquiry') }}</p>
                        <p class="truncate text-sm text-ink-400">{{ $enquiry->message }}</p>
                    </div>
                    <span class="shrink-0 text-xs text-ink-400">{{ $enquiry->created_at->diffForHumans() }}</span>
                </a>
            @endforeach
            <div class="p-4">{{ $enquiries->links() }}</div>
        @else
            <x-empty-state icon="message-square-heart" title="No enquiries" />
        @endif
    </div>
@endsection
