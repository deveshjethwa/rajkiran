@extends('layouts.portal')
@section('title', 'My Enquiries')

@section('content')
    <x-page-header title="Enquiries"><a href="{{ route('gallery.index') }}" class="btn btn-outline"><x-icon name="images" /> Browse designs</a></x-page-header>
    <div class="card">
        @forelse($enquiries as $enquiry)
            <div class="flex gap-4 border-b border-beige-100 p-5 last:border-0">
                @if($enquiry->design)<x-image :src="$enquiry->design->coverImage?->url()" :alt="$enquiry->design->title" :art="$enquiry->design->title" class="h-16 w-14 shrink-0 rounded-lg" />@endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2"><p class="font-medium">{{ $enquiry->subject ?: ($enquiry->design?->title ?? 'Enquiry') }}</p><x-badge :color="['new' => 'amber', 'contacted' => 'sky', 'converted' => 'emerald', 'closed' => 'stone'][$enquiry->status] ?? 'stone'">{{ \App\Models\Enquiry::STATUSES[$enquiry->status] ?? ucfirst($enquiry->status) }}</x-badge></div>
                    <p class="mt-1 text-sm text-ink-600">{{ $enquiry->message }}</p>
                    <p class="mt-1 text-xs text-ink-400">{{ $enquiry->created_at->format('d M Y, g:i A') }}</p>
                </div>
            </div>
        @empty
            <x-empty-state icon="message-square-heart" title="No enquiries" message="Enquire about a design from our gallery and track it here." />
        @endforelse
        @if($enquiries->hasPages())<div class="border-t border-beige-100 p-4">{{ $enquiries->links() }}</div>@endif
    </div>
@endsection
