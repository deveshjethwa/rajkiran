@extends('layouts.portal')
@section('title', 'My Profile')

@section('content')
    <x-page-header title="My Profile" />
    @include('partials.profile-forms', ['updateRoute' => route('staff.profile.update'), 'passwordRoute' => route('staff.profile.password')])
@endsection
