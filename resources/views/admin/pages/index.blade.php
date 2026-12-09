@extends('layouts.admin')
@section('title', 'Pages')

@section('content')
    <x-page-header title="Website Pages" subtitle="About Us, Privacy Policy and Terms & Conditions." />
    <div class="card">
        @foreach($pages as $page)
            <div class="flex items-center justify-between border-b border-beige-100 px-5 py-4 last:border-0">
                <div><p class="font-medium">{{ $page->title }}</p><p class="text-xs text-ink-400">Updated {{ $page->updated_at->diffForHumans() }}</p></div>
                <div class="flex items-center gap-2">@unless($page->is_active)<x-badge color="stone">Hidden</x-badge>@endunless<a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" /> Edit</a></div>
            </div>
        @endforeach
    </div>
@endsection
