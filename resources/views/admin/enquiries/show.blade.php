@extends('layouts.admin')
@section('title', 'Enquiry from '.$enquiry->name)

@section('content')
    <x-page-header :title="'Enquiry from '.$enquiry->name" :subtitle="$enquiry->created_at->format('d M Y, g:i A')" :back="route('admin.enquiries.index')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <p class="label">{{ $enquiry->subject ?: 'Message' }}</p>
            <p class="whitespace-pre-line text-ink-800">{{ $enquiry->message }}</p>
            @if($enquiry->design)
                <a href="{{ route('gallery.show', $enquiry->design) }}" target="_blank" class="mt-6 flex items-center gap-4 rounded-xl bg-cream-100 p-3">
                    <x-image :src="$enquiry->design->coverImage?->url()" :alt="$enquiry->design->title" class="h-20 w-16 rounded-lg" />
                    <span><span class="label">Requested design</span><span class="font-medium">{{ $enquiry->design->title }}</span></span>
                </a>
            @endif
            <dl class="mt-6 grid gap-4 border-t border-beige-100 pt-6 sm:grid-cols-3 text-sm">
                <div><dt class="label">Phone</dt><dd>{{ $enquiry->phone }}</dd></div>
                <div><dt class="label">Email</dt><dd>{{ $enquiry->email ?: '—' }}</dd></div>
                <div><dt class="label">Service</dt><dd>{{ $enquiry->service?->name ?? '—' }}</dd></div>
                @if($enquiry->customer)<div><dt class="label">Customer</dt><dd><a href="{{ route('admin.customers.show', $enquiry->customer) }}" class="text-blush-700 hover:underline">{{ $enquiry->customer->name }}</a></dd></div>@endif
            </dl>
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ \App\Support\WhatsAppLink::make($enquiry->phone, 'Hello '.$enquiry->name.', thank you for your enquiry at '.$settings->shopName().'. ') }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="message-circle" /> Reply on WhatsApp</a>
                <a href="tel:{{ $enquiry->phone }}" class="btn btn-outline"><x-icon name="phone" /> Call</a>
                @if($enquiry->email)<a href="mailto:{{ $enquiry->email }}" class="btn btn-outline"><x-icon name="mail" /> Email</a>@endif
            </div>
        </div>
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" data-ajax class="card card-body space-y-4">
                @csrf @method('PUT')
                <x-select name="status" label="Status" :options="\App\Models\Enquiry::STATUSES" :value="$enquiry->status" />
                <x-textarea name="reply_notes" label="Follow-up notes" :value="$enquiry->reply_notes" rows="4" />
                <button class="btn btn-primary w-full">Save</button>
            </form>
            <x-delete-button :url="route('admin.enquiries.destroy', $enquiry)" label="Delete enquiry" />
        </div>
    </div>
@endsection
