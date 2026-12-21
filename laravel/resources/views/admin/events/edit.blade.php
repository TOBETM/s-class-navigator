@extends('layouts.shell')

@section('title', 'Edit Event — S-Class Navigator')
@section('page-title', 'Edit Event')

@section('content')
<div style="max-width:560px">
    <div class="mb-6">
        <a href="{{ route('admin.events.show', $event) }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Edit Event</h1>
    </div>

    <section class="card">
        <form method="POST" action="{{ route('admin.events.update', $event) }}" data-club-form>
            @csrf
            @method('PUT')

            <label for="title">Judul
                <input id="title" type="text" name="title" required maxlength="100" value="{{ old('title', $event->title) }}">
            </label>
            @error('title', 'event')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="grid two" style="gap:10px">
                <label for="date">Tanggal
                    <input id="date" type="date" name="date" required value="{{ old('date', $event->date->toDateString()) }}">
                </label>
                @error('date', 'event')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
                <label for="time">Jam
                    <input id="time" type="time" name="time" required value="{{ old('time', substr($event->time, 0, 5)) }}">
                </label>
                @error('time', 'event')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <label for="speaker">Pembicara
                <input id="speaker" type="text" name="speaker" required maxlength="80" value="{{ old('speaker', $event->speaker) }}">
            </label>
            @error('speaker', 'event')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="grid two" style="gap:10px">
                <label for="angkatan_id">Angkatan
                    <select id="angkatan_id" name="angkatan_id" required data-club-target="club_id">
                        @foreach ($angkatans as $angkatan)
                            <option value="{{ $angkatan->id }}" @selected(old('angkatan_id', $event->angkatan_id) == $angkatan->id)>
                                {{ $angkatan->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('angkatan_id', 'event')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror
                <label for="club_id">Club
                    <select id="club_id" name="club_id" required>
                        @foreach ($clubs as $club)
                            <option value="{{ $club->id }}" data-angkatan="{{ $club->angkatan_id }}"
                                    @selected(old('club_id', $event->club_id) == $club->id)>
                                {{ $club->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @error('club_id', 'event')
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
