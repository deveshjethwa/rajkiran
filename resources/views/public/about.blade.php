@extends('layouts.public')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description)

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Our story', 'title' => e($page->title), 'subtitle' => $page->subtitle])

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid items-start gap-14 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <div class="relative">
                    <div class="absolute -right-4 -top-4 h-full w-full rounded-[2rem] border border-gold-300"></div>
                    <x-image :src="$page->image ? Storage::disk('public')->url($page->image) : $settings->imageUrl('home_intro_image')" :alt="$page->title" class="relative aspect-[4/5] w-full rounded-[2rem] shadow-soft" art="atelier" />
                </div>
            </div>
            <div class="prose-boutique lg:col-span-3">{!! $page->content !!}</div>
        </div>
    </section>

    @if($why = (array) $settings->get('home_why_choose'))
        <section class="bg-cream-50 py-20">
            <div class="mx-auto grid max-w-7xl gap-6 px-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($why as $item)
                    <div class="card p-7 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blush-50 text-blush-700"><x-icon :name="$item['icon'] ?? 'sparkles'" class="h-6 w-6" /></span>
                        <h3 class="mt-4 font-display text-2xl font-semibold">{{ $item['title'] ?? '' }}</h3>
                        <p class="mt-2 text-sm text-ink-500">{{ $item['text'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-6 py-20">
            @include('partials.section-heading', ['eyebrow' => 'Kind words', 'title' => 'Loved by our <em class="text-blush-700">customers</em>'])
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach($testimonials as $testimonial)
                    <figure class="card p-7"><blockquote class="font-display text-lg text-ink-800">“{{ $testimonial->content }}”</blockquote><figcaption class="mt-4 text-sm font-medium">{{ $testimonial->name }} <span class="text-ink-400">{{ $testimonial->location }}</span></figcaption></figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-4xl px-6 text-center">
        <h2 class="section-title">Ready for your perfect fit?</h2>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('appointments.create') }}" class="btn btn-primary btn-lg">Book Appointment</a>
            <a href="{{ route('services.index') }}" class="btn btn-outline btn-lg">Explore Services</a>
        </div>
    </section>
@endsection
