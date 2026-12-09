@extends('layouts.admin')
@section('title', 'Edit '.$page->title)

@section('content')
    <x-page-header :title="'Edit '.$page->title" :back="route('admin.pages.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf @method('PUT')
        <div class="card lg:col-span-2"><div class="card-body space-y-5">
            <x-input name="title" label="Title" :value="$page->title" required />
            <x-input name="subtitle" label="Subtitle" :value="$page->subtitle" />
            <x-textarea name="content" label="Content (HTML)" :value="$page->content" rows="20" class="font-mono text-xs" help="Allowed tags: p, h2, h3, h4, strong, em, ul, ol, li, a, blockquote, table. Scripts and styles are removed." />
        </div></div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-input name="meta_title" label="SEO title" :value="$page->meta_title" />
                <x-textarea name="meta_description" label="SEO description" :value="$page->meta_description" rows="3" />
                <x-input name="image" type="file" label="Page image" accept="image/*" />
                <x-checkbox name="is_active" label="Published" :checked="$page->is_active" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save page</button>
        </div>
    </form>
@endsection
