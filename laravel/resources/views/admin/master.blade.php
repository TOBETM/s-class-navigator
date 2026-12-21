@extends('layouts.shell')

@section('title', 'Angkatan & Club — S-Class Navigator')
@section('page-title', 'Angkatan & Club')

@section('content')
<div class="mb-6">
    <p class="muted small">Master data angkatan dan club (scoped per angkatan).</p>
</div>

<div class="grid two start">
    <section class="card">
        <h2>Angkatan</h2>

        <form method="POST" action="{{ route('admin.angkatans.store') }}" class="row" style="margin-bottom:14px">
            @csrf
            <input type="text" name="name" required maxlength="30" placeholder="Nama angkatan (cth: 2025)" aria-label="Nama angkatan" value="{{ old('name') }}" style="flex:1;min-width:0">
            <button type="submit" class="btn primary">Tambah</button>
        </form>
        @error('name', 'angkatan')
            <div class="form-err" role="alert" style="margin-top:0">{{ $message }}</div>
        @enderror

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Club</th>
                        <th>Mahasiswa</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($angkatans as $angkatan)
                        <tr>
                            <td><b>{{ $angkatan->name }}</b></td>
                            <td>{{ $angkatan->clubs_count }}</td>
                            <td>{{ $angkatan->students_count }}</td>
                            <td class="actions">
                                <a href="{{ route('admin.angkatans.edit', $angkatan) }}" class="btn sm">Edit</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.angkatans.destroy', $angkatan) }}"
                                    class="inline"
                                    onsubmit="return confirm({{ Js::from('Hapus Angkatan '.$angkatan->name.'?'."\n".'Ini juga menghapus: '.\App\Domain\Master\CascadeImpact::format($impacts[$angkatan->id]).'.'."\n".'Tindakan ini tidak bisa dibatalkan.') }})"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn danger sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada angkatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Club</h2>

        @if ($angkatans->isEmpty())
            <p class="muted small" style="margin-bottom:14px">Tambahkan angkatan dulu sebelum membuat club.</p>
        @else
            <form method="POST" action="{{ route('admin.clubs.store') }}" class="row wrap" style="margin-bottom:14px">
                @csrf
                <input type="text" name="name" required maxlength="60" placeholder="Nama club" aria-label="Nama club" value="{{ old('name') }}" style="flex:1;min-width:10rem">
                <select name="angkatan_id" required aria-label="Angkatan club">
                    <option value="" disabled {{ old('angkatan_id') ? '' : 'selected' }}>Angkatan</option>
                    @foreach ($angkatans as $angkatan)
                        <option value="{{ $angkatan->id }}" @selected(old('angkatan_id') == $angkatan->id)>
                            {{ $angkatan->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn primary">Tambah</button>
            </form>
            @error('name', 'club')
                <div class="form-err" role="alert" style="margin-top:0">{{ $message }}</div>
            @enderror
            @error('angkatan_id', 'club')
                <div class="form-err" role="alert" style="margin-top:0">{{ $message }}</div>
            @enderror
        @endif

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Club</th>
                        <th>Angkatan</th>
                        <th>Anggota</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clubs as $club)
                        <tr>
                            <td><b>{{ $club->name }}</b></td>
                            <td>{{ $club->angkatan?->name ?? '—' }}</td>
                            <td>{{ $club->students_count }}</td>
                            <td class="actions">
                                <a href="{{ route('admin.clubs.edit', $club) }}" class="btn sm">Edit</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.clubs.destroy', $club) }}"
                                    class="inline"
                                    onsubmit="return confirm({{ Js::from('Hapus Club '.$club->name.' ('.($club->angkatan?->name ?? '—').')?'."\n".'Ini juga menghapus: '.\App\Domain\Master\CascadeImpact::format($clubImpacts[$club->id]).'.'."\n".'Tindakan ini tidak bisa dibatalkan.') }})"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn danger sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada club.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
