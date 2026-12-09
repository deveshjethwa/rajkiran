@extends('layouts.admin')
@section('title', 'Categories')

@section('content')
    <x-page-header title="Garment Categories" subtitle="Categories power the website menu, design gallery pages and order forms.">
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Category</a>
    </x-page-header>
    <div class="card">
        @if($categories->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Category</th><th class="text-center">Services</th><th class="text-center">Designs</th><th class="text-center">In menu</th><th class="text-center">Active</th><th class="text-center">Order</th><th></th></tr></thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr>
                            <td><div class="flex items-center gap-3"><x-image :src="$category->image ? Storage::disk('public')->url($category->image) : null" :alt="$category->name" class="h-12 w-12 rounded-xl" />
                                <div><p class="font-medium">{{ $category->name }}</p><a href="{{ route('gallery.category', $category) }}" target="_blank" class="text-xs text-ink-400 hover:text-blush-700">/designs/{{ $category->slug }}</a></div></div></td>
                            <td class="text-center">{{ $category->services_count }}</td>
                            <td class="text-center">{{ $category->designs_count }}</td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['categories', $category->id])" field="show_in_menu" :checked="$category->show_in_menu" /></td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['categories', $category->id])" :checked="$category->is_active" /></td>
                            <td class="text-center text-ink-400">{{ $category->sort_order }}</td>
                            <td class="text-right whitespace-nowrap"><a href="{{ route('admin.categories.edit', $category) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.categories.destroy', $category)" confirm="Services and designs in this category will be kept without a category." /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @else
            <x-empty-state icon="layers" title="No categories yet"><a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Add category</a></x-empty-state>
        @endif
    </div>
@endsection
