@extends('layouts.shell')

@section('title', 'Achievement Summary — S-Class Navigator')
@section('page-title', 'Achievement Summary')

@section('content')
<div class="row between wrap" style="margin-bottom:16px;align-items:flex-start">
    <div>
        <p class="muted small">Dihitung dari achievement yang sudah di-accept.</p>
    </div>
    <div class="row wrap">
        <form method="GET" action="{{ route('admin.summary') }}" class="row wrap">
            <select name="angkatan_id" aria-label="Filter angkatan">
                <option value="">Semua Angkatan</option>
                @foreach ($angkatans as $angkatan)
                    <option value="{{ $angkatan->id }}" @selected($angkatanId === $angkatan->id)>
                        {{ $angkatan->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn">Filter</button>
        </form>
        <a href="{{ route('admin.summary.export', ['angkatan_id' => $angkatanId]) }}" class="btn">Export Excel</a>
    </div>
</div>

<div class="grid four" style="margin-bottom:16px">
    <div class="card kpi">
        <div class="k">Total Prestasi</div>
        <div class="big">{{ $totalAchievements }}</div>
        <div class="muted small">{{ $totalAchievements }} diterima dari {{ $totalRequests }} total permintaan</div>
    </div>
    <div class="card kpi">
        <div class="k">Total Poin</div>
        <div class="big acc2">{{ $totalPoints }}</div>
        <div class="muted small">Poin dari {{ $studentCount }} mahasiswa</div>
    </div>
    <a href="{{ route('admin.requests.index', ['tab' => 'pending', 'angkatan_id' => $angkatanId]) }}" class="card kpi">
        <div class="k">Permintaan Menunggu</div>
        <div class="big" style="color:var(--warn-ink)">{{ $pendingCount }}</div>
        <div class="muted small">{{ $pendingCount > 0 ? 'Perlu ditinjau admin' : 'Tidak ada antrean' }}</div>
    </a>
    <a href="{{ route('admin.events.index') }}" class="card kpi">
        <div class="k">Event Training</div>
        <div class="big">{{ $eventCount }}</div>
        <div class="muted small">{{ $upcomingCount }} event hari ini atau mendatang</div>
    </a>
</div>

<div class="grid two" style="margin-bottom:16px">
    <section class="card">
        <h2>Ringkasan Capaian</h2>
        <p class="muted small" style="margin-bottom:14px">Status prestasi yang diterima, per kategori.</p>

        @foreach ([
            'Competition' => ['competition', ['partisipan', 'semifinalis', 'finalis', 'juara 1', 'juara 2', 'juara 3']],
            'Paper' => ['paper', ['submitted', 'accepted', 'presented']],
            'Product' => ['product', ['draft', 'selesai', 'dirilis']],
        ] as $label => [$type, $statuses])
            @php $list = $byType[$type]; @endphp
            <div style="margin-bottom:14px">
                <div class="row between" style="margin-bottom:8px">
                    <b>{{ $label }}</b>
                    <span class="muted small">Total <b>{{ $list->count() }}</b></span>
                </div>
                <div class="chips">
                    @foreach ($statuses as $status)
                        @php $count = $statusCounts($list, $status); @endphp
                        <span class="chip {{ $count > 0 ? 'on' : '' }}">{{ ucfirst($status) }} <b>{{ $count }}</b></span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>

    <section class="card">
        <div class="row between" style="margin-bottom:14px">
            <div>
                <h2 style="margin:0">Permintaan Menunggu</h2>
                <p class="muted small">
                    {{ $pendingCount ? $pendingCount.' achievement perlu ditinjau.' : 'Semua request sudah direview.' }}
                </p>
            </div>
            @if ($pendingCount > 0)
                <span class="badge warn">{{ $pendingCount }} menunggu</span>
            @else
                <span class="badge ok">bersih</span>
            @endif
        </div>

        <div class="stack">
            @forelse ($pending as $achievement)
                <a href="{{ route('admin.requests.index', ['tab' => 'pending', 'angkatan_id' => $angkatanId]) }}" class="rank">
                    <div class="nm">
                        <b>{{ $achievement->name }}</b>
                        <small>
                            {{ $achievement->user?->name }} · {{ $achievement->user?->club?->name ?? '—' }}
                            @if ($achievement->scale) · {{ $achievement->scale }} @endif
                            · {{ $achievement->status }}
                        </small>
                    </div>
                    <span class="badge warn">menunggu</span>
                </a>
            @empty
                <p class="empty">Tidak ada antrean.</p>
            @endforelse
            @if ($pendingCount > 4)
                <a href="{{ route('admin.requests.index', ['tab' => 'pending']) }}" class="small">+{{ $pendingCount - 4 }} request lainnya</a>
            @endif
        </div>
    </section>
</div>

<div class="grid two" style="margin-bottom:16px">
    <section class="card">
        <div class="row between" style="margin-bottom:14px">
            <div>
                <h2 style="margin:0">Event Training</h2>
                <p class="muted small">Terbaru berdasarkan tanggal.</p>
            </div>
            <a href="{{ route('admin.events.index') }}" class="small">Kelola</a>
        </div>
        <div class="stack">
            @forelse ($eventList as $event)
                <a href="{{ route('admin.events.show', $event) }}" class="rank">
                    <div class="nm">
                        <b>{{ $event->title }}</b>
                        <small>
                            {{ $event->speaker }} · {{ substr($event->time, 0, 5) }}
                            · Angkatan {{ $event->angkatan?->name ?? '—' }} / {{ $event->club?->name ?? '—' }}
                        </small>
                    </div>
                    <span class="row" style="gap:4px">
                        <span class="badge {{ $event->clock_in_open ? 'ok' : '' }}">Clock In {{ $event->clock_in_open ? 'buka' : 'tutup' }}</span>
                        <span class="badge {{ $event->clock_out_open ? 'ok' : '' }}">Clock Out {{ $event->clock_out_open ? 'buka' : 'tutup' }}</span>
                    </span>
                </a>
            @empty
                <p class="empty">Belum ada event.</p>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div style="margin-bottom:14px">
            <h2 style="margin:0">Kehadiran Terbaru</h2>
            <p class="muted small">Clock In terakhir yang tercatat.</p>
        </div>
        <div class="stack">
            @forelse ($recent as $a)
                <div class="rank">
                    <div class="nm">
                        <b>{{ $a->user?->name ?? '—' }}</b>
                        <small>{{ $a->event?->title ?? '—' }}</small>
                    </div>
                    <span class="muted small mono">{{ $a->clock_in?->format('d M Y, H:i') }}</span>
                </div>
            @empty
                <p class="empty">Belum ada kehadiran.</p>
            @endforelse
            @if ($recent->isNotEmpty())
                <a href="{{ route('admin.attendance.index') }}" class="small">Lihat semua</a>
            @endif
        </div>
    </section>
</div>

<div class="grid two">
    <section class="card">
        <div class="row between" style="margin-bottom:14px">
            <h2 style="margin:0">Ranking Mahasiswa <span class="badge">{{ $studentRank->count() }} mahasiswa</span></h2>
        </div>
        <div class="stack">
            @forelse ($studentRank as $row)
                @php $u = $row['user']; @endphp
                <div class="rank {{ $row['rank'] <= 3 ? 'top'.$row['rank'] : '' }}">
                    <span class="no">{{ $row['rank'] }}</span>
                    <div class="nm">
                        <b>{{ $u->name }}</b>
                        <small><span class="mono">{{ $u->nim }}</span> · {{ $u->club?->name ?? '—' }} · Angkatan {{ $u->angkatan?->name ?? '—' }}</small>
                    </div>
                    <span class="pt">{{ $row['points'] }} poin</span>
                </div>
            @empty
                <p class="empty">Belum ada mahasiswa.</p>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div class="row between" style="margin-bottom:14px">
            <h2 style="margin:0">Ranking Club <span class="badge">{{ $clubRank->count() }} club</span></h2>
        </div>
        <div class="stack">
            @forelse ($clubRank as $row)
                @php $c = $row['club']; @endphp
                <div class="rank {{ $row['rank'] <= 3 ? 'top'.$row['rank'] : '' }}">
                    <span class="no">{{ $row['rank'] }}</span>
                    <div class="nm">
                        <b>{{ $c->name }}</b>
                        <small>Angkatan {{ $c->angkatan?->name ?? '—' }}</small>
                    </div>
                    <span class="pt">{{ $row['points'] }} poin</span>
                </div>
            @empty
                <p class="empty">Belum ada club.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
