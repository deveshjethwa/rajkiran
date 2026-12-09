@extends('layouts.auth')
@section('title', 'Create account')
@section('content')
    <p class="eyebrow">Join us</p>
    <h1 class="mt-2 font-display text-4xl font-semibold text-ink-900">Create your account</h1>
    <p class="mt-2 text-sm text-ink-500">Already a customer at the boutique? Use the same mobile number and we'll link your existing orders and measurements.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <x-input name="name" label="Full name" required autofocus autocomplete="name" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="phone" type="tel" label="Mobile number" required autocomplete="tel" placeholder="98XXXXXXXX" />
            <x-input name="email" type="email" label="Email" required autocomplete="email" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="password" type="password" label="Password" required autocomplete="new-password" help="At least 8 characters." />
            <x-input name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />
        </div>
        <p class="text-xs text-ink-400">By creating an account you agree to our <a href="{{ route('terms') }}" class="underline">Terms</a> and <a href="{{ route('privacy') }}" class="underline">Privacy Policy</a>.</p>
        <button type="submit" class="btn btn-primary btn-lg w-full">Create account</button>
    </form>

    <p class="mt-8 text-center text-sm text-ink-500">Already have an account? <a href="{{ route('login') }}" class="font-medium text-blush-700 hover:underline">Sign in</a></p>
@endsection
