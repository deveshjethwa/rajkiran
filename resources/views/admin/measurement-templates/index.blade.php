@extends('layouts.admin')
@section('title', 'Measurement Forms')

@section('content')
    <x-page-header title="Measurement Forms" subtitle="Define which measurements are taken for each garment type.">
        <a href="{{ route('admin.measurement-templates.create') }}" class="btn btn-primary"><x-icon name="plus" /> New form</a>
    </x-page-header>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($templates as $template)
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div><h3 class="font-display text-2xl font-semibold">{{ $template->name }}</h3><p class="text-xs text-ink-400">{{ $template->fields_count }} fields @if($template->category) · {{ $template->category->name }}@endif</p></div>
                    <x-toggle :url="route('admin.toggle', ['measurement-templates', $template->id])" :checked="$template->is_active" label="Active" />
                </div>
                @if($template->description)<p class="mt-3 text-sm text-ink-500">{{ $template->description }}</p>@endif
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('admin.measurement-templates.edit', $template) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" /> Edit fields</a>
                    <x-delete-button :url="route('admin.measurement-templates.destroy', $template)" confirm="Saved measurements keep their values. Delete this form?" />
                </div>
            </div>
        @empty
            <div class="card md:col-span-3"><x-empty-state icon="list-checks" title="No measurement forms" /></div>
        @endforelse
    </div>
@endsection
