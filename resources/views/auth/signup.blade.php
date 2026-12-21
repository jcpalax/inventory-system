@extends('layouts.app')
@section('title', 'Sign Up')
@section('body-class', 'auth')
@section('content')
<div class="authbox">
    <img src="{{ asset('images/dole_bwc-logo.png') }}" alt="Department of Labor and Employment" class="logo">
    <h1>Create Account</h1>
    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('signup') }}">
        @csrf
        <label>Full Name<input name="full_name" value="{{ old('full_name') }}" required></label>
        <label>Username<input name="username" value="{{ old('username') }}" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>Password<input type="password" name="password" minlength="6" required></label>
        <label>Confirm Password<input type="password" name="password_confirmation" required></label>
        <button type="submit">Sign Up</button>
    </form>
    <p>Already registered? <a href="{{ route('login') }}">Login</a></p>
</div>
@endsection
