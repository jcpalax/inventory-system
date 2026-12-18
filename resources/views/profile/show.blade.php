@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
<h1>My Profile</h1>
@if (session('success'))<div class="success">{{ session('success') }}</div>@endif
<section class="profile panel">
    <div class="avatar">{{ strtoupper(substr($user->full_name ?? $user->name, 0, 1)) }}</div>
    <div><h2>{{ $user->full_name ?? $user->name }}</h2><p>{{ '@'.$user->username }}</p><p>{{ $user->email }}</p></div>
    <a class="btn primary" href="{{ route('profile.edit') }}">Edit Profile</a>
</section>
@endsection