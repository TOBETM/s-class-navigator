@extends('layouts.app')

@section('title', 'Buat Password Baru — S-Class Navigator')

@section('content')
<div class="login-wrap">
    <form method="POST" action="{{ route('password.change.update') }}" class="login-card">
        <h1>@include('partials.icon', ['name' => 'compass']) Buat password baru</h1>
        <p class="muted small" style="margin-bottom:18px">
            Halo <b>{{ auth()->user()->name }}</b>. Password awal kamu masih sama dengan NIM. Ganti sebelum melanjutkan.
        </p>

        @csrf
        @method('PUT')

        <label for="password">Password Baru
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        </label>
        @error('password')
            <div class="form-err" role="alert">{{ $message }}</div>
        @enderror

        <label for="password_confirmation">Konfirmasi Password Baru
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
        </label>

        <p class="muted small" style="margin:10px 0 14px">Minimal 8 karakter dan tidak sama dengan NIM.</p>

        <button type="submit" class="btn primary block">Ganti Password</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="login-card mt-14" style="padding:16px">
        @csrf
        <button type="submit" class="btn block">Keluar</button>
    </form>
</div>
@endsection
