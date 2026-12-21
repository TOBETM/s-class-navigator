@extends('layouts.shell')

@section('title', 'Ganti Password — S-Class Navigator')
@section('page-title', 'Ganti Password')

@section('content')
<div style="max-width:440px">
    <section class="card">
        <a href="{{ route('profile.edit') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Ganti Password</h1>

        <form method="POST" action="{{ route('profile.password.update') }}">
            @csrf
            @method('PUT')

            <label for="current_password">Password Lama
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            </label>
            @error('current_password', 'password')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <label for="password">Password Baru
                <input id="password" type="password" name="password" autocomplete="new-password" required minlength="8">
            </label>
            @error('password', 'password')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <label for="password_confirmation">Konfirmasi Password Baru
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
            </label>

            <p class="muted small" style="margin:10px 0 14px">Minimal 8 karakter dan tidak sama dengan NIM atau password lama.</p>

            <button type="submit" class="btn primary block">Ganti Password</button>
        </form>
    </section>
</div>
@endsection
