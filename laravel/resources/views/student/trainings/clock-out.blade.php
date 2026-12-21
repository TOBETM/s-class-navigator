@extends('layouts.shell')

@section('title', 'Clock Out — S-Class Navigator')
@section('page-title', 'Clock Out')

@section('content')
<div style="max-width:560px">
    <div class="mb-6">
        <a href="{{ route('student.trainings.show', $event) }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">Clock Out — {{ $event->title }}</h1>
        <p class="muted small">Isi form clock out sebelum menyelesaikan kehadiran.</p>
    </div>

    <section class="card">
        <form method="POST" action="{{ route('student.trainings.clock-out.store', $event) }}">
            @csrf

            <label for="form_json">Form Clock Out (JSON)
                <textarea id="form_json" name="form_json" rows="10" required class="mono"
                          placeholder='{"catatan": "", "materi_dipahami": true, "refleksi": ""}'>{{ old('form_json') }}</textarea>
            </label>
            <p class="muted small" style="margin:8px 0 12px">
                Masukkan objek JSON yang valid. Contoh:
                <code>{{ '{"catatan":"...", "refleksi":"..."}' }}</code>
            </p>
            @error('form_json', 'clockout')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div class="row" style="margin-top:14px">
                <button type="submit" class="btn primary">Selesaikan Clock Out</button>
                <a href="{{ route('student.trainings.show', $event) }}" class="btn">Batal</a>
            </div>
        </form>
    </section>
</div>
@endsection
