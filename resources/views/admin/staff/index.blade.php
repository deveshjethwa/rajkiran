@extends('layouts.admin')
@section('title', 'Team & Roles')

@section('content')
    <x-page-header title="Team & Roles" subtitle="Manage admins, tailors and staff permissions.">
        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><x-icon name="user-plus" /> Add Team Member</a>
    </x-page-header>
    <div class="card">
        <div class="border-b border-beige-100 p-4"><x-search-bar placeholder="Name or email…" /></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Member</th><th>Role</th><th>Permissions</th><th class="text-center">Open orders</th><th>Last login</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach($users as $member)
                    <tr>
                        <td><div class="flex items-center gap-3"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-blush-600 to-blush-800 text-xs font-semibold text-white">{{ $member->initials() }}</span><div><p class="font-medium">{{ $member->name }}</p><p class="text-xs text-ink-400">{{ $member->email }}</p></div></div></td>
                        <td><x-badge :color="$member->isAdmin() ? 'gold' : 'blush'">{{ $member->role->label() }}</x-badge><p class="mt-1 text-xs text-ink-400">{{ $member->designation }}</p></td>
                        <td class="max-w-xs text-xs text-ink-500">{{ $member->isAdmin() ? 'Full access' : (collect($member->permissions)->map(fn ($p) => \App\Enums\Permission::tryFrom($p)?->label())->filter()->implode(', ') ?: 'Assigned orders only') }}</td>
                        <td class="text-center">{{ $member->open_orders_count }}</td>
                        <td class="text-xs text-ink-500">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>@if($member->is_active)<x-badge color="emerald">Active</x-badge>@else<x-badge color="stone">Disabled</x-badge>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            @if(! $member->isAdmin() || auth()->user()->isSuperAdmin() || $member->is(auth()->user()))
                                <a href="{{ route('admin.staff.edit', $member) }}" class="btn-icon"><x-icon name="pencil" /></a>
                                @unless($member->is(auth()->user()))<x-delete-button :url="route('admin.staff.destroy', $member)" confirm="Their order history is kept. Delete this account?" />@endunless
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <div class="border-t border-beige-100 p-4">{{ $users->links() }}</div>
    </div>
@endsection
