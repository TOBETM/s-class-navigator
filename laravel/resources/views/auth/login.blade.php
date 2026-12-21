@extends('layouts.app')

@section('title', 'Login — S-Class Navigator')

@section('content')
<div class="login-wrap">
    <form method="POST" action="{{ route('login.store') }}" class="login-card">
        <h1>@include('partials.icon', ['name' => 'compass']) S-Class Navigator</h1>
        <p class="muted small" style="margin-bottom:18px">Masuk menggunakan NIM atau email Binus.</p>

        @csrf

        <label for="username">NIM / Email
            <input id="username" name="username" type="text" autocomplete="username" required autofocus value="{{ old('username') }}">
        </label>
        @error('username')
            <div class="form-err" role="alert">{{ $message }}</div>
        @enderror

        <label for="password">Password
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </label>
        @error('password')
            <div class="form-err" role="alert">{{ $message }}</div>
        @enderror

        <button type="submit" class="btn primary block mt-14">Login</button>
    </form>
</div>
@endsection
