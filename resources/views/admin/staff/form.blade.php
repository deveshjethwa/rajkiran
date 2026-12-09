@extends('layouts.admin')
@section('title', $user->exists ? 'Edit '.$user->name : 'Add Team Member')

@section('content')
    <x-page-header :title="$user->exists ? 'Edit '.$user->name : 'Add Team Member'" :back="route('admin.staff.index')" />
    <form method="POST" action="{{ $user->exists ? route('admin.staff.update', $user) : route('admin.staff.store') }}" class="grid gap-6 lg:grid-cols-3" x-data="{ role: @js(old('role', $user->role?->value ?? 'staff')) }">
        @csrf
        @if($user->exists) @method('PUT') @endif
        <div class="card lg:col-span-2"><div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Full name" :value="$user->name" required />
            <x-input name="designation" label="Designation" :value="$user->designation" placeholder="Master Tailor, Embroidery, Manager…" />
            <x-input name="email" type="email" label="Login email" :value="$user->email" required />
            <x-input name="phone" label="Phone" :value="$user->phone" />
            <div class="field"><label class="label">Role</label><select name="role" x-model="role" class="input" @disabled($user->is(auth()->user()))>@foreach($roles as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                @if($user->is(auth()->user()))<input type="hidden" name="role" value="{{ $user->role->value }}">@endif</div>
            <x-input name="password" type="password" :label="$user->exists ? 'New password (leave blank to keep)' : 'Password'" :required="! $user->exists" autocomplete="new-password" />
        </div></div>
        <div class="space-y-6">
            <div class="card" x-show="role === 'staff'">
                <div class="card-header"><h2 class="card-title">Back-office access</h2></div>
                <div class="card-body space-y-2">
                    <p class="mb-2 text-xs text-ink-500">Staff always see their assigned orders in the Staff Portal. Tick modules they may also manage in the admin panel.</p>
                    @foreach($permissions as $value => $label)
                        <label class="flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm hover:bg-cream-100"><input type="checkbox" name="permissions[]" value="{{ $value }}" class="checkbox" @checked(in_array($value, old('permissions', $user->permissions ?? []), true))> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <div class="card p-5" x-show="role !== 'staff'" x-cloak><p class="text-sm text-ink-500">Admins have full access to every module. Only super admins can manage admin accounts.</p></div>
            @unless($user->is(auth()->user()))<div class="card card-body"><x-checkbox name="is_active" label="Account active" :checked="$user->is_active" /></div>@else<input type="hidden" name="is_active" value="1">@endunless
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save</button>
        </div>
    </form>
@endsection
