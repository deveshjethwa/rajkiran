@extends('layouts.public')
@section('title', 'Our Services')
@section('description', 'Blouse, lehenga, gown, kurti, salwar suit, bridal and party wear stitching, alterations and custom tailoring.')

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'What we do', 'title' => 'Our <em class="text-blush-700">Services</em>', 'crumb' => 'Services', 'subtitle' => 'Expert ladies tailoring for every occasion — transparent pricing and promised delivery dates.'])

    <div class="mx-auto max-w-7xl space-y-20 px-6 py-20">
        @php $groups = $categories->map(fn ($c) => ['title' => $c->name, 'tagline' => $c->tagline, 'link' => route('gallery.category', $c), 'services' => $c->services]); @endphp
        @if($uncategorised->isNotEmpty())
            @php $groups->push(['title' => 'Other Services', 'tagline' => 'Alterations, custom work and more', 'link' => null, 'services' => $uncategorised]); @endphp
        @endif

        @forelse($groups as $group)
            <section>
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-beige-200 pb-4">
                    <div>
                        <h2 class="font-display text-4xl font-semibold text-ink-900">{{ $group['title'] }}</h2>
                        @if($group['tagline'])<p class="mt-1 text-ink-500">{{ $group['tagline'] }}</p>@endif
                    </div>
                    @if($group['link'])<a href="{{ $group['link'] }}" class="text-sm font-medium text-blush-700 hover:underline">See {{ $group['title'] }} designs →</a>@endif
                </div>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($group['services'] as $service)
                        <a href="{{ route('services.show', $service) }}" class="card group overflow-hidden transition hover:-translate-y-1 hover:shadow-soft">
                            <x-image :src="$service->image ? Storage::disk('public')->url($service->image) : null" :alt="$service->name" :art="$service->name" class="aspect-[16/10] w-full object-[50%_22%] transition duration-700 group-hover:scale-105" />
                            <div class="p-6">
                                <h3 class="font-display text-2xl font-semibold">{{ $service->name }}</h3>
                                <p class="mt-2 line-clamp-2 text-sm text-ink-500">{{ $service->short_description }}</p>
                                <div class="mt-4 flex items-center justify-between text-sm">
                                    <span class="font-medium text-blush-700">{{ $service->price_label ?: 'From' }} @money($service->base_price)</span>
                                    @if($service->estimated_days)<span class="text-ink-400">{{ $service->estimated_days }} days</span>@endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <x-empty-state icon="scissors" title="Services coming soon" message="Please contact us for stitching enquiries." />
        @endforelse
    </div>
@endsection
