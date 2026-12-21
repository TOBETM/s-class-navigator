@extends('layouts.shell')

@section('title', 'Profil — S-Class Navigator')
@section('page-title', 'Profil')

@section('content')
<div class="grid two start" style="max-width:900px">
    <section class="card">
        <h2>Data Profil</h2>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Nama
                <input id="name" type="text" name="name" required maxlength="80" value="{{ old('name', $user->name) }}">
            </label>
            @error('name', 'profile')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <label for="nim">{{ $user->isAdmin() ? 'ID Admin' : 'NIM' }}
                <input id="nim" type="text" value="{{ $user->nim }}" disabled>
            </label>

            <label for="email">Email
                <input id="email" type="email" name="email" required value="{{ old('email', $user->email) }}">
            </label>
            @error('email', 'profile')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            @if ($user->isStudent())
                <div class="grid two" style="gap:10px">
                    <label for="angkatan">Angkatan
                        <input id="angkatan" type="text" value="{{ $user->angkatan?->name ?? '—' }}" disabled>
                    </label>
                    <label for="club">Club
                        <input id="club" type="text" value="{{ $user->club?->name ?? '—' }}" disabled>
                    </label>
                </div>
            @endif

            <button type="submit" class="btn primary mt-10">Simpan Perubahan</button>
        </form>
    </section>

    <section class="card">
        <h2>Ganti Password</h2>
        <p class="muted small mb-6">
            <a href="{{ route('profile.password') }}">Buka form ganti password →</a>
        </p>
        <p class="muted small">Minimal 8 karakter, beda dari NIM dan password lama.</p>
    </section>
</div>
@endsection
