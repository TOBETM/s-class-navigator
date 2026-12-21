@extends('layouts.shell')

@section('title', $event->title.' — S-Class Navigator')
@section('page-title', $event->title)

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.events.index') }}" class="small">← Kembali ke daftar event</a>
</div>

<section class="card" style="margin-bottom:16px">
    <div class="row between wrap" style="align-items:flex-start">
        <div style="min-width:0;flex:1">
            <h1 style="margin-bottom:10px">{{ $event->title }}</h1>
            <div class="kv">
                <div><span>Tanggal</span><b>{{ $event->date->format('d M Y') }}</b></div>
                <div><span>Jam</span><b class="mono">{{ substr($event->time, 0, 5) }}</b></div>
                <div><span>Pembicara</span><b>{{ $event->speaker }}</b></div>
                <div><span>Angkatan</span><b>{{ $event->angkatan?->name ?? '—' }}</b></div>
                <div><span>Club</span><b>{{ $event->club?->name ?? '—' }}</b></div>
                <div><span>Peserta Wajib</span><b>{{ $rows->count() }} mahasiswa</b></div>
                <div><span>Sudah Clock In</span><b>{{ $nIn }}</b></div>
                <div><span>Sudah Clock Out</span><b>{{ $nOut }}</b></div>
            </div>
        </div>
        <div class="row wrap">
            <a href="{{ route('admin.events.edit', $event) }}" class="btn">Edit Event</a>
        </div>
    </div>
</section>

<section class="card" style="margin-bottom:16px">
    <div class="row wrap">
        <form method="POST" action="{{ route('admin.events.clock-in', $event) }}">
            @csrf
            <button type="submit" class="btn {{ $event->clock_in_open ? 'danger' : 'ok' }}">
                {{ $event->clock_in_open ? 'Tutup Clock In' : 'Buka Clock In' }}
            </button>
        </form>
        <form method="POST" action="{{ route('admin.events.clock-out', $event) }}">
            @csrf
            <button type="submit" class="btn {{ $event->clock_out_open ? 'danger' : 'ok' }}">
                {{ $event->clock_out_open ? 'Tutup Clock Out' : 'Buka Clock Out' }}
            </button>
        </form>
    </div>
    <p class="muted small" style="margin-top:12px">
        Membuka Clock Out menutup Clock In dan membuka post-test. Mahasiswa melihat jawaban benar hanya setelah post-test dikirim.
    </p>
</section>

<section class="card" style="margin-bottom:16px">
    <div class="row between wrap" style="margin-bottom:14px">
        <h2 style="margin:0">
            Soal Pre-Test / Post-Test
            <span class="badge" style="margin-left:6px">{{ $event->questions->count() }} soal</span>
        </h2>
        @if ($event->questions->count() > 1)
            <form method="POST" action="{{ route('admin.events.questions.shuffle', $event) }}" style="margin-left:auto;margin-right:8px">
                @csrf
                <button type="submit" class="btn sm">Shuffle Soal</button>
            </form>
        @endif
        <button type="button"
                onclick="document.getElementById('add-question').hidden = !document.getElementById('add-question').hidden"
                class="btn primary sm">
            + Tambah Soal
        </button>
    </div>

    @if ($done > 0)
        <div class="note" style="margin-bottom:14px;border-style:solid;border-color:var(--warn-line);background:var(--warn-bg);color:var(--warn-ink)">
            {{ $done }} peserta sudah mengerjakan. Mengubah soal tidak menghitung ulang nilai mereka.
        </div>
    @endif

    <div id="add-question" hidden class="card" style="margin-bottom:14px;background:var(--inset)">
        <form method="POST" action="{{ route('admin.events.questions.store', $event) }}">
            @csrf
            <label for="q_text">Pertanyaan
                <textarea id="q_text" name="text" rows="2" required maxlength="300" placeholder="Tulis pertanyaan...">{{ old('text') }}</textarea>
            </label>
            @error('text', 'question')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            @for ($k = 0; $k < 4; $k++)
                <div class="row" style="margin-top:8px">
                    <input type="radio" name="correct" value="{{ $k }}" required
                           aria-label="Jawaban benar {{ chr(65 + $k) }}"
                           style="width:auto;margin:0"
                           @checked(old('correct') == $k)>
                    <input type="text" name="o{{ $k }}" required maxlength="150"
                           aria-label="Opsi {{ chr(65 + $k) }}"
                           placeholder="Opsi {{ chr(65 + $k) }}"
                           value="{{ old('o'.$k) }}"
                           style="flex:1;margin-top:0">
                </div>
            @endfor

            <p class="muted small" style="margin:12px 0">Pilih radio di samping jawaban yang benar. Setiap opsi harus berbeda.</p>

            <div class="row">
                <button type="submit" class="btn primary sm">Tambah Soal</button>
                <button type="button"
                        onclick="document.getElementById('add-question').hidden = true"
                        class="btn sm">Batal</button>
            </div>
        </form>
    </div>

    @forelse ($event->questions as $index => $question)
        <div class="q">
            <div class="row between" style="align-items:flex-start;margin-bottom:8px">
                <p style="margin:0"><b>{{ $index + 1 }}.</b> {{ $question->text }}</p>
                <form method="POST"
                      action="{{ route('admin.events.questions.destroy', [$event, $question]) }}"
                      onsubmit="return confirm({{ Js::from('Hapus soal ini?'."\n".($done > 0 ? $done.' peserta sudah mengerjakan. Nilai mereka tidak dihitung ulang.' : 'Soal akan dihapus dari pre-test dan post-test.')) }})">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn danger sm">Hapus</button>
                </form>
            </div>
            <ul style="margin:0;padding:0;list-style:none">
                @foreach ($question->options as $i => $option)
                    <li class="opt {{ $i === $question->correct_index ? 'right-ans' : '' }}">
                        <span class="mono" style="width:18px">{{ $i === $question->correct_index ? '✓' : '' }}</span>
                        <span>{{ chr(65 + $i) }}. {{ $option }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p class="empty">Belum ada soal.</p>
    @endforelse
</section>

<section class="card">
    <h2 style="margin-bottom:12px">Kehadiran Peserta</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Clock In</th>
                    <th>Clock Out</th>
                    <th class="right">Pre</th>
                    <th class="right">Post</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php $a = $row['attendance']; @endphp
                    <tr>
                        <td class="mono">{{ $row['user']->nim }}</td>
                        <td>{{ $row['user']->name }}</td>
                        <td>{{ $a?->clock_in?->format('d M Y, H:i') ?? '—' }}</td>
                        <td>{{ $a?->clock_out?->format('d M Y, H:i') ?? '—' }}</td>
                        <td class="right">{{ $a?->pre_score ?? '—' }}</td>
                        <td class="right">{{ $a?->post_score ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada mahasiswa di club ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection