@extends('layouts.shell')

@section('title', 'Attendance — S-Class Navigator')
@section('page-title', 'Attendance Summary')

@section('content')
<div class="row between wrap" style="margin-bottom:16px">
    <p class="muted small">{{ $rows->count() }} mahasiswa</p>
    <div class="row wrap">
        <form method="GET" action="{{ route('admin.attendance.index') }}" class="row wrap">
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
        <a href="{{ route('admin.attendance.export', ['angkatan_id' => $angkatanId]) }}" class="btn">Export Excel</a>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama</th>
                <th>Club</th>
                <th class="right">Event Diikuti</th>
                <th class="right">Avg Pre</th>
                <th class="right">Avg Post</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php $u = $row['user']; @endphp
                <tr>
                    <td class="mono">{{ $u->nim }}</td>
                    <td><b>{{ $u->name }}</b></td>
                    <td>{{ $u->club?->name ?? '—' }}</td>
                    <td class="right">{{ $row['attended'] }} / {{ $row['due'] }}</td>
                    <td class="right">{{ $row['avg_pre'] ?? '—' }}</td>
                    <td class="right">{{ $row['avg_post'] ?? '—' }}</td>
                    <td class="actions">
                        <a href="{{ route('admin.attendance.show', $u) }}" class="btn sm">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">Belum ada mahasiswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
