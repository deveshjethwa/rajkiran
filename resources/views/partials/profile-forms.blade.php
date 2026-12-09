<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" enctype="multipart/form-data" action="{{ $updateRoute }}" class="card">
        @csrf @method('PUT')
        <div class="card-header"><h2 class="card-title">Account details</h2></div>
        <div class="card-body space-y-4">
            <div class="flex items-center gap-4">
                @if($user->avatar)<img src="{{ Storage::disk('public')->url($user->avatar) }}" class="h-16 w-16 rounded-full object-cover" alt="">@else<span class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-blush-600 to-blush-800 text-xl font-semibold text-white">{{ $user->initials() }}</span>@endif
                <x-input name="avatar" type="file" label="Photo" accept="image/*" wrapper-class="flex-1" />
            </div>
            <x-input name="name" label="Name" :value="$user->name" required />
            <x-input name="email" type="email" label="Email" :value="$user->email" required />
            <x-input name="phone" label="Phone" :value="$user->phone" />
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
    <form method="POST" action="{{ $passwordRoute }}" class="card self-start">
        @csrf @method('PUT')
        <div class="card-header"><h2 class="card-title">Change password</h2></div>
        <div class="card-body space-y-4">
            <x-input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
            <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
            <button class="btn btn-dark">Update password</button>
        </div>
    </form>
</div>
