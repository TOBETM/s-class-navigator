@extends('layouts.shell')

@section('title', 'Edit Club — S-Class Navigator')
@section('page-title', 'Edit Club')

@section('content')
<div style="max-width:440px">
    <div class="mb-6">
        <a href="{{ route('admin.angkatans.index') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Edit Club</h1>
    </div>

    <section class="card">
        <form method="POST" action="{{ route('admin.clubs.update', $club) }}">
            @csrf
            @method('PUT')

            <label for="name">Nama
                <input id="name" type="text" name="name" required maxlength="60" value="{{ old('name', $club->name) }}">
            </label>
            @error('name', 'club')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="note mt-10">
                Angkatan: <b>{{ $club->angkatan?->name ?? '—' }}</b>
                (tidak bisa diubah karena anggota ikut angkatan ini).
            </div>

            <button type="submit" class="btn primary mt-14">Simpan</button>
        </form>
    </section>
</div>
@endsection
