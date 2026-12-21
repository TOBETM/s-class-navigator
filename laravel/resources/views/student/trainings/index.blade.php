@extends('layouts.shell')

@section('title', 'Training — S-Class Navigator')
@section('page-title', 'Training')

@section('content')
<section class="card" style="margin-bottom:16px">
    <h2 style="margin-bottom:12px">Training Mendatang</h2>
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
            <p class="empty">Tidak ada training mendatang.</p>
        @endforelse
    </div>
</section>

<section class="card">
    <h2 style="margin-bottom:12px">Training History</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Judul</th>
                    <th>Clock In</th>
                    <th>Clock Out</th>
                    <th class="right">Pre</th>
                    <th class="right">Post</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history as $event)
                    @php $a = $attendance->get($event->id); @endphp
                    <tr>
                        <td>{{ $event->date->format('d M Y') }}</td>
                        <td><b>{{ $event->title }}</b></td>
                        <td>
                            @if ($a?->clock_in)
                                {{ $a->clock_in->format('d M Y, H:i') }}
                            @else
                                <span class="badge bad">tidak hadir</span>
                            @endif
                        </td>
                        <td>{{ $a?->clock_out?->format('d M Y, H:i') ?? '—' }}</td>
                        <td class="right">{{ $a?->pre_score ?? '—' }}</td>
                        <td class="right">{{ $a?->post_score ?? '—' }}</td>
                        <td class="actions">
                            <a href="{{ route('student.trainings.show', $event) }}" class="btn sm">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada riwayat training.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
