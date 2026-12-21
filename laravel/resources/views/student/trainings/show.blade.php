@extends('layouts.shell')

@section('title', $event->title.' — S-Class Navigator')
@section('page-title', $event->title)

@section('content')
<div class="mb-4">
    <a href="{{ route('student.trainings.index') }}" class="small">← Kembali</a>
</div>

<section class="card" style="margin-bottom:16px">
    <h1 style="margin-bottom:12px">{{ $event->title }}</h1>

    <div class="kv">
        <div><span>Tanggal</span><b>{{ $event->date->format('d M Y') }}</b></div>
        <div><span>Jam</span><b class="mono">{{ substr($event->time, 0, 5) }}</b></div>
        <div><span>Pembicara</span><b>{{ $event->speaker }}</b></div>
        <div><span>Club</span><b>{{ $event->club?->name ?? '—' }}</b></div>
        <div><span>Clock In</span><b>{{ $attendance?->clock_in?->format('d M Y, H:i') ?? '—' }}</b></div>
        <div><span>Clock Out</span><b>{{ $attendance?->clock_out?->format('d M Y, H:i') ?? '—' }}</b></div>
        <div><span>Nilai Pre-Test</span><b>{{ $attendance?->pre_score ?? '—' }}</b></div>
        <div><span>Nilai Post-Test</span><b>{{ $attendance?->post_score ?? '—' }}</b></div>
    </div>

    <div class="row wrap" style="margin-top:16px">
        @if ($canClockIn)
            <form method="POST" action="{{ route('student.trainings.clock-in', $event) }}">
                @csrf
                <button type="submit" class="btn primary">Clock In</button>
            </form>
        @elseif (! $attendance && $isPast)
            <span class="badge bad">kamu tidak hadir</span>
        @elseif (! $attendance && ! $event->clock_in_open)
            <span class="muted small">Clock In belum dibuka admin.</span>
        @elseif ($attendance && $attendance->clock_out)
            <span class="badge ok">Sudah clock out.</span>
        @elseif ($canClockOut)
            <a href="{{ route('student.trainings.clock-out', $event) }}" class="btn primary">Clock Out</a>
        @elseif ($attendance && $event->clock_out_open && ! $attendance->post_submitted_at)
            <span class="muted small">Selesaikan post-test untuk Clock Out.</span>
        @elseif ($attendance && $event->clock_out_open && ! $feedback)
            <span class="muted small">Isi feedback untuk Clock Out.</span>
        @elseif ($attendance && ! $event->clock_out_open)
            <span class="muted small">Clock Out dibuka admin di akhir sesi.</span>
        @endif

        @error('clock', 'action')
            <span class="form-err" role="alert" style="margin:0">{{ $message }}</span>
        @enderror
    </div>
</section>

<section class="card" style="margin-bottom:16px">
    <h2 style="margin-bottom:12px">Pre-Test</h2>

    @error('test', 'test')
        <div class="form-err" role="alert" style="margin-top:0">{{ $message }}</div>
    @enderror

    @if ($questions->isEmpty())
        <p class="empty">Admin belum menambahkan soal.</p>
    @elseif (! $attendance)
        <p class="muted">Clock In dulu untuk mengerjakan pre-test.</p>
    @elseif ($attendance->pre_submitted_at)
        <p>
            Pre-test terkirim. Nilai kamu: <b class="acc2">{{ $attendance->pre_score }}</b>
        </p>
        @if (! $attendance->post_submitted_at)
            <p class="muted small" style="margin-top:6px">Jawaban benar ditampilkan setelah kamu mengirim post-test.</p>
        @endif
    @elseif ($canTakePre)
        <form method="POST" action="{{ route('student.trainings.pre-test', $event) }}">
            @csrf
            @foreach ($shuffled as $index => $question)
                <div class="q">
                    <p style="margin:0 0 8px"><b>{{ $index + 1 }}.</b> {{ $question['text'] }}</p>
                    @foreach ($question['options'] as $k => $option)
                        <label class="opt">
                            <input type="radio" name="q_{{ $question['id'] }}" value="{{ $k }}" required>
                            <span>{{ chr(65 + $k) }}. {{ $option }}</span>
                        </label>
                    @endforeach
                </div>
            @endforeach

            <p class="muted small" style="margin:12px 0">Jawaban tidak bisa diubah setelah dikirim.</p>
            <button type="submit" class="btn primary">Submit Pre-Test</button>
        </form>
    @endif
</section>

<section class="card" style="margin-bottom:16px">
    <h2 style="margin-bottom:12px">Post-Test</h2>

    @if ($questions->isEmpty())
        <p class="empty">Admin belum menambahkan soal.</p>
    @elseif (! $attendance)
        <p class="muted">Clock In dulu untuk mengerjakan post-test.</p>
    @elseif ($attendance->post_submitted_at)
        <p>
            Post-test terkirim. Nilai kamu: <b class="acc2">{{ $attendance->post_score }}</b>
        </p>
    @elseif ($canTakePost)
        <form method="POST" action="{{ route('student.trainings.post-test', $event) }}">
            @csrf
            @foreach ($shuffled as $index => $question)
                <div class="q">
                    <p style="margin:0 0 8px"><b>{{ $index + 1 }}.</b> {{ $question['text'] }}</p>
                    @foreach ($question['options'] as $k => $option)
                        <label class="opt">
                            <input type="radio" name="q_{{ $question['id'] }}" value="{{ $k }}" required>
                            <span>{{ chr(65 + $k) }}. {{ $option }}</span>
                        </label>
                    @endforeach
                </div>
            @endforeach

            <p class="muted small" style="margin:12px 0">Jawaban tidak bisa diubah setelah dikirim.</p>
            <button type="submit" class="btn primary">Submit Post-Test</button>
        </form>
    @elseif (! $event->clock_out_open)
        <p class="muted">Post-test dibuka setelah admin membuka Clock Out.</p>
    @else
        <p class="muted">Post-test belum tersedia.</p>
    @endif
</section>

@if ($attendance?->post_submitted_at)
    <section class="card" style="margin-bottom:16px">
        <h2 style="margin-bottom:12px">Feedback</h2>

        @if ($feedback)
            <p>
                Feedback terkirim. Rata-rata skor:
                <b class="acc2">{{ $feedback->averageScale() }}</b> / 6
            </p>
        @elseif ($canFeedback)
            <form method="POST" action="{{ route('student.trainings.feedback', $event) }}">
                @csrf

                <label>Mode Pelaksanaan</label>
                <div class="row" style="margin:-4px 0 14px">
                    <label class="opt" style="padding:6px 10px">
                        <input type="radio" name="mode" value="onsite" required
                               @checked(old('mode') === 'onsite' || old('mode') === null)>
                        <span>Onsite</span>
                    </label>
                    <label class="opt" style="padding:6px 10px">
                        <input type="radio" name="mode" value="online"
                               @checked(old('mode') === 'online')>
                        <span>Online</span>
                    </label>
                </div>
                @error('mode', 'feedback')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror

                @foreach ([
                    'scale_objectives' => 'Tujuan pelatihan jelas',
                    'scale_applicable' => 'Materi applicable untuk saya',
                    'scale_structured' => 'Penyampaian terstruktur',
                    'scale_engaged' => 'Saya merasa engaged',
                    'scale_materials' => 'Materials berguna',
                ] as $field => $label)
                    <label style="margin-top:12px">{{ $label }}</label>
                    <div class="row wrap" style="gap:4px;margin:-4px 0 8px">
                        @for ($i = 1; $i <= 6; $i++)
                            <label class="opt" style="padding:4px 8px;font-size:12.5px">
                                <input type="radio" name="{{ $field }}" value="{{ $i }}" required
                                       @checked((int) old($field) === $i || (old($field) === null && $i === 4))>
                                <span>{{ $i }}</span>
                            </label>
                        @endfor
                    </div>
                    @error($field, 'feedback')
                        <div class="form-err" role="alert" style="margin-top:0">{{ $message }}</div>
                    @enderror
                @endforeach

                <label for="comment_content">Komentar Materi
                    <textarea id="comment_content" name="comment_content" rows="2">{{ old('comment_content') }}</textarea>
                </label>
                <label for="comment_facility">Komentar Fasilitas
                    <textarea id="comment_facility" name="comment_facility" rows="2">{{ old('comment_facility') }}</textarea>
                </label>
                <label for="topic_recommendation">Rekomendasi Topik
                    <textarea id="topic_recommendation" name="topic_recommendation" rows="2">{{ old('topic_recommendation') }}</textarea>
                </label>

                <button type="submit" class="btn primary mt-10">Kirim Feedback</button>
            </form>
        @else
            <p class="muted">Feedback sudah terkirim.</p>
        @endif
    </section>
@endif

@if ($attendance?->post_submitted_at && $questions->isNotEmpty())
    <section class="card">
        <h2 style="margin-bottom:14px">Review Jawaban</h2>
        <div class="stack">
            @foreach ($questions as $index => $question)
                @php
                    $preKey = (string) $question->id;
                    $pre = $attendance->pre_answers[$preKey] ?? null;
                    $post = $attendance->post_answers[$preKey] ?? null;
                    $ok = $post !== null && (int) $post === (int) $question->correct_index;
                    $answerText = function ($v) use ($question) {
                        if ($v === null) {
                            return 'tidak dijawab';
                        }
                        $v = (int) $v;
                        return chr(65 + $v).'. '.($question->options[$v] ?? '');
                    };
                @endphp
                <div class="q {{ $ok ? 'ok' : 'bad' }}">
                    <p style="margin:0 0 8px">
                        <b>{{ $index + 1 }}.</b> {{ $question->text }}
                        <span class="badge {{ $ok ? 'ok' : 'bad' }}" style="margin-left:6px">
                            {{ $ok ? '✓ benar' : '✗ salah' }}
                        </span>
                    </p>
                    <p class="muted small">Pre-test: {{ $answerText($pre) }}{{ $pre !== null ? ($pre == $question->correct_index ? ' (benar)' : ' (salah)') : '' }}</p>
                    <p class="muted small">Post-test: {{ $answerText($post) }}{{ $post !== null ? ($ok ? ' (benar)' : ' (salah)') : '' }}</p>
                    @if (! $ok)
                        <p class="small" style="color:var(--ok-ink);margin-top:6px">Jawaban benar: {{ $answerText($question->correct_index) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
