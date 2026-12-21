@extends('layouts.app')
@section('title', 'Login')
@section('body-class', 'auth')
@section('content')
<div class="authbox">
    <img src="{{ asset('images/dole_bwc-logo.png') }}" alt="Department of Labor and Employment" class="logo">
    <h1>BWC ICT Inventory</h1>
    <p>Sign in to continue</p>
    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login') }}">
         @csrf
        <label>Username<input name="username" value="{{ old('username') }}" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        <button type="submit">Sign In</button>
    </form>
    <p>No account? <a href="{{ route('signup') }}">Sign up</a></p>
</div>
@endsection
