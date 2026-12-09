@extends('layouts.auth')
@section('title', 'Reset password')
@section('content')
    <h1 class="font-display text-4xl font-semibold text-ink-900">Choose a new password</h1>
    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" type="email" label="Email address" :value="$email" required />
        <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-lg w-full">Reset password</button>
    </form>
@endsection
