@extends('layouts.shell')

@section('title', 'Insert Massal — S-Class Navigator')
@section('page-title', 'Insert Massal Mahasiswa')

@section('content')
<div style="max-width:560px">
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Insert Massal Mahasiswa</h1>
    </div>

    <section class="card">
        <p class="muted small" style="margin-bottom:14px">
            Satu baris satu mahasiswa. Format: <code>NIM, Nama, Email</code>.
            Password awal sama dengan NIM. Jika ada baris yang salah, tidak ada yang disimpan.
        </p>

        <form method="POST" action="{{ route('admin.users.bulk.store') }}" data-club-form>
            @csrf

            <label for="lines">Data
                <textarea id="lines" name="lines" rows="6" required class="mono"
                          placeholder="2650001, Fajar Nugraha, fajar.nugraha@binus.ac.id&#10;2650002, Gita Lestari, gita.lestari@binus.ac.id">{{ old('lines') }}</textarea>
            </label>
            @error('lines', 'bulk')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="grid two" style="gap:10px">
                <label for="angkatan_id">Angkatan
                    <select id="angkatan_id" name="angkatan_id" required data-club-target="club_id">
                        @foreach ($angkatans as $angkatan)
                            <option value="{{ $angkatan->id }}" @selected(old('angkatan_id') == $angkatan->id)>
                                {{ $angkatan->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('angkatan_id', 'bulk')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
                <label for="club_id">Club
                    <select id="club_id" name="club_id" required>
                        @foreach ($clubs as $club)
                            <option value="{{ $club->id }}" data-angkatan="{{ $club->angkatan_id }}"
                                    @selected(old('club_id') == $club->id)>
                                {{ $club->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('club_id', 'bulk')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn primary mt-14">Import</button>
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
