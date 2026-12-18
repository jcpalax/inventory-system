@extends('layouts.app')
@section('title', 'Edit Profile')
@section('content')
<h1>Edit Profile</h1>
<section class="panel">
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    <form class="grid" method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <label>Full Name<input name="full_name" value="{{ old('full_name', $user->full_name ?? $user->name) }}" required></label>
        <label>Username<input value="{{ $user->username }}" disabled></label>
        <label>Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
        <label>New Password<input type="password" name="password" minlength="6" placeholder="Leave blank to keep current"></label>
        <label>Confirm Password<input type="password" name="password_confirmation" minlength="6"></label>
        <div class="wide"><a class="btn" href="{{ route('profile') }}">Cancel</a><button class="btn primary" type="submit">Save Changes</button></div>
    </form>
</section>
@endsection