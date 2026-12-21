@extends('layouts.shell')

@section('title', 'Event Training — S-Class Navigator')
@section('page-title', 'Event Training')

@section('content')
<div class="row between wrap" style="margin-bottom:16px">
    <p class="muted small">{{ $events->count() }} event</p>
    <a href="{{ route('admin.events.create') }}" class="btn primary">+ Buat Event</a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Judul</th>
                <th>Pembicara</th>
                <th>Angkatan</th>
                <th>Club</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->date->format('d M Y') }}</td>
                    <td class="mono">{{ substr($event->time, 0, 5) }}</td>
                    <td>
                        <a href="{{ route('admin.events.show', $event) }}"><b>{{ $event->title }}</b></a>
                    </td>
                    <td>{{ $event->speaker }}</td>
                    <td>{{ $event->angkatan?->name ?? '—' }}</td>
                    <td>{{ $event->club?->name ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.events.clock-in', $event) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="btn sm {{ $event->clock_in_open ? 'ok' : '' }}"
                                    aria-label="Clock In {{ $event->clock_in_open ? 'sedang dibuka, klik untuk menutup' : 'sedang tertutup, klik untuk membuka' }}">
                                {{ $event->clock_in_open ? '● Dibuka' : '○ Buka' }}
                            </button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.events.clock-out', $event) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="btn sm {{ $event->clock_out_open ? 'ok' : '' }}"
                                    aria-label="Clock Out {{ $event->clock_out_open ? 'sedang dibuka, klik untuk menutup' : 'sedang tertutup, klik untuk membuka' }}">
                                {{ $event->clock_out_open ? '● Dibuka' : '○ Buka' }}
                            </button>
                        </form>
                    </td>
                    <td class="actions">
                        <a href="{{ route('admin.events.edit', $event) }}" class="btn sm">Edit</a>
                        <form
                            method="POST"
                            action="{{ route('admin.events.destroy', $event) }}"
                            class="inline"
                            onsubmit="return confirm({{ Js::from('Hapus event "'.$event->title.'?"'."\n".'Ini juga menghapus: '.\App\Domain\Master\CascadeImpact::format($impacts[$event->id]).'.'."\n".'Tindakan ini tidak bisa dibatalkan.') }})"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Belum ada event. Buat event pertama dengan tombol di atas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
