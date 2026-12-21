@extends('layouts.shell')

@section('title', 'Edit Angkatan — S-Class Navigator')
@section('page-title', 'Edit Angkatan')

@section('content')
<div style="max-width:440px">
    <div class="mb-6">
        <a href="{{ route('admin.angkatans.index') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Edit Angkatan</h1>
    </div>

    <section class="card">
        <form method="POST" action="{{ route('admin.angkatans.update', $angkatan) }}">
            @csrf
            @method('PUT')

            <label for="name">Nama
                <input id="name" type="text" name="name" required maxlength="30" value="{{ old('name', $angkatan->name) }}">
            </label>
            @error('name', 'angkatan')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <button type="submit" class="btn primary mt-10">Simpan</button>
        </form>
    </section>
</div>
@endsection
