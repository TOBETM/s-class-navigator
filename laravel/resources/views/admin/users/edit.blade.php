@extends('layouts.shell')

@section('title', 'Edit User — S-Class Navigator')
@section('page-title', 'Edit User')

@section('content')
<div style="max-width:560px">
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Edit User</h1>
        @if ($user->must_change_password)
            <span class="badge warn" style="margin-top:8px">Belum mengganti password awal.</span>
        @endif
    </div>

    <section class="card">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" data-club-form>
            @csrf
            @method('PUT')

            <label for="nim">NIM
                <input id="nim" type="text" name="nim" required pattern="\d{5,12}" inputmode="numeric" maxlength="12" value="{{ old('nim', $user->nim) }}">
            </label>
            @error('nim', 'user')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <label for="name">Nama
                <input id="name" type="text" name="name" required maxlength="80" value="{{ old('name', $user->name) }}">
            </label>
            @error('name', 'user')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <label for="email">Email
                <input id="email" type="email" name="email" required value="{{ old('email', $user->email) }}">
            </label>
            @error('email', 'user')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="grid two" style="gap:10px">
                <label for="angkatan_id">Angkatan
                    <select id="angkatan_id" name="angkatan_id" required data-club-target="club_id">
                        @foreach ($angkatans as $angkatan)
                            <option value="{{ $angkatan->id }}" @selected(old('angkatan_id', $user->angkatan_id) == $angkatan->id)>
                                {{ $angkatan->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('angkatan_id', 'user')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
                <label for="club_id">Club
                    <select id="club_id" name="club_id" required>
                        @foreach ($clubs as $club)
                            <option value="{{ $club->id }}" data-angkatan="{{ $club->angkatan_id }}"
                                    @selected(old('club_id', $user->club_id) == $club->id)>
                                {{ $club->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('club_id', 'user')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn primary mt-14">Simpan</button>
        </form>
    </section>
</div>

@push('scripts')
<script>
document.querySelectorAll('[data-club-form]').forEach(function (form) {
    var angSelect = form.querySelector('[data-club-target]');
    var clubSelect = form.querySelector('#club_id');
    if (!angSelect || !clubSelect) return;

    function sync() {
        var angId = angSelect.value;
        var options = clubSelect.querySelectorAll('option[data-angkatan]');
        var firstVisible = null;
        options.forEach(function (opt) {
            var match = opt.getAttribute('data-angkatan') === angId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt;
        });
        var selected = clubSelect.selectedOptions[0];
        if (!selected || selected.disabled) {
            if (firstVisible) clubSelect.value = firstVisible.value;
        }
    }

    angSelect.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endsection
