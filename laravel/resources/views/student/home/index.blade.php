@extends('layouts.shell')

@section('title', 'Home — S-Class Navigator')
@section('page-title', 'Home')

@section('content')
<section class="card" style="margin-bottom:16px">
    <h1 style="margin-bottom:6px">Hai, {{ $user->name }}</h1>
    <p class="muted small">
        <span class="mono">{{ $user->nim }}</span>
        · {{ $user->club?->name ?? '—' }}
        · Angkatan {{ $user->angkatan?->name ?? '—' }}
        · Poin kamu: <b class="acc2">{{ $points }}</b>
        @if ($mine)
            · Peringkat <b>{{ $mine['rank'] }}</b>
        @endif
    </p>
</section>

<div class="grid two" style="margin-bottom:16px">
    <section class="card">
        <h2 style="margin-bottom:12px">Top 10 Mahasiswa</h2>
        <div class="stack">
            @forelse ($top as $row)
                @php $u = $row['user']; @endphp
                <div class="rank {{ $u->id === $user->id ? 'me' : ($row['rank'] <= 3 ? 'top'.$row['rank'] : '') }}">
                    <span class="no">{{ $row['rank'] }}</span>
                    <div class="nm">
                        <b>{{ $u->name }}</b>
                        <small><span class="mono">{{ $u->nim }}</span> · {{ $u->club?->name ?? '—' }}</small>
                    </div>
                    <span class="pt">{{ $row['points'] }}</span>
                </div>
            @empty
                <p class="empty">Belum ada data.</p>
            @endforelse
        </div>
    </section>

    <section class="card">
        <h2 style="margin-bottom:12px">Ranking Club</h2>
        <div class="stack">
            @forelse ($clubRank as $row)
                @php $c = $row['club']; @endphp
                <div class="rank {{ $c->id === $user->club_id ? 'me' : ($row['rank'] <= 3 ? 'top'.$row['rank'] : '') }}">
                    <span class="no">{{ $row['rank'] }}</span>
                    <div class="nm">
                        <b>{{ $c->name }}</b>
                        <small>Angkatan {{ $c->angkatan?->name ?? '—' }}</small>
                    </div>
                    <span class="pt">{{ $row['points'] }}</span>
                </div>
            @empty
                <p class="empty">Belum ada data.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="card">
    <div class="row between" style="margin-bottom:14px">
        <h2 style="margin:0">Upcoming Training</h2>
        <a href="{{ route('student.trainings.index') }}" class="small">Semua training</a>
    </div>
    <div class="stack">
        @forelse ($upcoming as $event)
            <a href="{{ route('student.trainings.show', $event) }}" class="rank">
                <span class="dchip">
                    <b>{{ $event->date->format('d') }}</b>
                    <span>{{ $event->date->format('M') }}</span>
                </span>
                <div class="nm">
                    <b>{{ $event->title }}</b>
                    <small>{{ $event->date->format('d M Y') }} · {{ substr($event->time, 0, 5) }} · {{ $event->speaker }}</small>
                </div>
                @if ($event->clock_in_open)
                    <span class="badge ok">Clock In dibuka</span>
                @elseif ($event->clock_out_open)
                    <span class="badge acc">Clock Out dibuka</span>
                @else
                    <span class="badge">Detail →</span>
                @endif
            </a>
        @empty
            <p class="empty">Tidak ada training mendatang untuk club kamu.</p>
        @endforelse
    </div>
</section>
@endsection
