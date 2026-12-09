@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
    <h1 class="font-display text-4xl font-semibold text-ink-900">Forgot your password?</h1>
    <p class="mt-2 text-sm text-ink-500">Enter your email and we'll send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-input name="email" type="email" label="Email address" required autofocus />
        <button type="submit" class="btn btn-primary btn-lg w-full">Email reset link</button>
    </form>
    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="text-blush-700 hover:underline">Back to sign in</a></p>
@endsection
