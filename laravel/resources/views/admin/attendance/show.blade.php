@extends('layouts.shell')

@section('title', 'Attendance '.$user->name.' — S-Class Navigator')
@section('page-title', $user->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.attendance.index') }}" class="small">← Kembali</a>
</div>

<section class="card" style="margin-bottom:16px">
    <h1 style="margin-bottom:6px">{{ $user->name }}</h1>
    <p class="muted small">
        <span class="mono">{{ $user->nim }}</span>
        · {{ $user->club?->name ?? '—' }}
        · Angkatan {{ $user->angkatan?->name ?? '—' }}
    </p>
</section>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Event</th>
                <th>Tanggal</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th class="right">Pre-Test</th>
                <th class="right">Post-Test</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
                @php $a = $attendanceByEvent->get($event->id); @endphp
                <tr>
                    <td>
                        <a href="{{ route('admin.events.show', $event) }}"><b>{{ $event->title }}</b></a>
                    </td>
                    <td>{{ $event->date->format('d M Y') }}</td>
                    <td>
                        @if ($a?->clock_in)
                            {{ $a->clock_in->format('d M Y, H:i') }}
                        @elseif ($event->date->toDateString() < now()->toDateString())
                            <span class="badge bad">tidak hadir</span>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $a?->clock_out?->format('d M Y, H:i') ?? '—' }}</td>
                    <td class="right">{{ $a?->pre_score ?? '—' }}</td>
                    <td class="right">{{ $a?->post_score ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">Belum ada event untuk club ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
