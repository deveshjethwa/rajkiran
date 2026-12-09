@extends('layouts.admin')
@section('title', 'Testimonials')

@section('content')
    <x-page-header title="Testimonials" subtitle="Genuine feedback from your customers, shown on the website.">
        <a href="{{ route('admin.testimonials.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Testimonial</a>
    </x-page-header>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($testimonials as $t)
            <div class="card flex flex-col p-5">
                <div class="flex items-center gap-3">
                    <x-image :src="$t->photo ? Storage::disk('public')->url($t->photo) : null" :alt="$t->name" class="h-11 w-11 rounded-full" icon="user" />
                    <div><p class="font-medium">{{ $t->name }}</p><p class="text-xs text-ink-400">{{ collect([$t->outfit, $t->location])->filter()->implode(' · ') }}</p></div>
                    <span class="ml-auto text-gold-400">{{ str_repeat('★', $t->rating) }}</span>
                </div>
                <p class="mt-3 flex-1 text-sm text-ink-600">“{{ $t->content }}”</p>
                <div class="mt-4 flex items-center justify-between border-t border-beige-100 pt-3">
                    <x-toggle :url="route('admin.toggle', ['testimonials', $t->id])" :checked="$t->is_active" />
                    <div><a href="{{ route('admin.testimonials.edit', $t) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.testimonials.destroy', $t)" /></div>
                </div>
            </div>
        @empty
            <div class="card md:col-span-3"><x-empty-state icon="quote" title="No testimonials yet" message="Add real reviews from happy customers."><a href="{{ route('admin.testimonials.create') }}" class="btn btn-primary">Add testimonial</a></x-empty-state></div>
        @endforelse
    </div>
    <div class="mt-6">{{ $testimonials->links() }}</div>
@endsection
