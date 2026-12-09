@extends('layouts.public')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description)

@section('content')
    @include('partials.page-hero', ['eyebrow' => $settings->shopName(), 'title' => e($page->title), 'subtitle' => $page->subtitle])
    <section class="mx-auto max-w-3xl px-6 py-16">
        <article class="prose-boutique">{!! $page->content !!}</article>
        <p class="mt-10 text-xs text-ink-400">Last updated {{ $page->updated_at->format('d M Y') }}</p>
    </section>
@endsection
