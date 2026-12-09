@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
    <p class="eyebrow">Welcome back</p>
    <h1 class="mt-2 font-display text-4xl font-semibold text-ink-900">Sign in to your account</h1>
    <p class="mt-2 text-sm text-ink-500">Customers, tailors and the boutique team all sign in here.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-input name="email" type="email" label="Email address" required autofocus autocomplete="email" />
        <x-input name="password" type="password" label="Password" required autocomplete="current-password" />
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" name="remember" class="checkbox"> Remember me</label>
            <a href="{{ route('password.request') }}" class="text-sm text-blush-700 hover:underline">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full">Sign in <x-icon name="arrow-right" /></button>
    </form>

    <p class="mt-8 text-center text-sm text-ink-500">New customer? <a href="{{ route('register') }}" class="font-medium text-blush-700 hover:underline">Create your account</a></p>
@endsection
