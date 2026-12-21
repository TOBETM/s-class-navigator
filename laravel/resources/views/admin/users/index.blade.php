@extends('layouts.shell')

@section('title', 'Users — S-Class Navigator')
@section('page-title', 'Daftar Mahasiswa')

@section('content')
<div class="row between wrap" style="margin-bottom:16px">
    <p class="muted small">{{ $users->count() }} user</p>
    <div class="row wrap">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row wrap">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari NIM, nama, email" aria-label="Cari mahasiswa" style="width:200px">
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
        <a href="{{ route('admin.users.bulk.create') }}" class="btn">Insert Massal</a>
        <a href="{{ route('admin.users.create') }}" class="btn primary">+ Tambah User</a>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Angkatan</th>
                <th>Club</th>
                <th class="right">Poin</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td class="mono">{{ $user->nim }}</td>
                    <td>
                        <b>{{ $user->name }}</b>
                        @if ($user->must_change_password)
                            <span class="badge warn" style="margin-left:6px" title="Belum mengganti password awal">password awal</span>
                        @endif
                    </td>
                    <td class="muted">{{ $user->email }}</td>
                    <td>{{ $user->angkatan?->name ?? '—' }}</td>
                    <td>{{ $user->club?->name ?? '—' }}</td>
                    <td class="right"><b class="acc2">{{ (int) ($user->achievements_sum_points ?? 0) }}</b></td>
                    <td class="actions">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn sm">Edit</a>
                        <form
                            method="POST"
                            action="{{ route('admin.users.reset', $user) }}"
                            class="inline"
                            onsubmit="return confirm({{ Js::from('Reset password '.$user->name.'?'."\n".'Password kembali sama dengan NIM dan user wajib menggantinya saat login berikutnya.') }})"
                        >
                            @csrf
                            <button type="submit" class="btn sm">Reset PW</button>
                        </form>
                        <form
                            method="POST"
                            action="{{ route('admin.users.destroy', $user) }}"
                            class="inline"
                            onsubmit="return confirm({{ Js::from('Hapus '.$user->name.'?'."\n".'Ini juga menghapus: '.\App\Domain\Master\CascadeImpact::format($impacts[$user->id]).'.'."\n".'Tindakan ini tidak bisa dibatalkan.') }})"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">Tidak ada mahasiswa yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
