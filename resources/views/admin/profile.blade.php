@extends('layouts.admin')
@section('title', 'My Profile')

@section('content')
    <x-page-header title="My Profile" />
    @include('partials.profile-forms', ['updateRoute' => route('admin.profile.update'), 'passwordRoute' => route('admin.profile.password')])
@endsection
