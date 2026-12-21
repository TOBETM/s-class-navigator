@extends('layouts.shell')

@section('title', 'Achievement Request — S-Class Navigator')
@section('page-title', 'Achievement Request')

@section('content')
<div class="row between wrap" style="margin-bottom:16px">
    <p class="muted small">{{ $counts['pending'] }} menunggu review</p>
    <form method="GET" action="{{ route('admin.requests.index') }}" class="row wrap">
        <select name="angkatan_id" aria-label="Filter angkatan">
            <option value="">Semua Angkatan</option>
            @foreach ($angkatans as $angkatan)
                <option value="{{ $angkatan->id }}" @selected($angkatanId === $angkatan->id)>
                    {{ $angkatan->name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="tab" value="{{ $tab }}">
        <button type="submit" class="btn">Filter</button>
    </form>
</div>

<div class="tabs" role="tablist">
    @foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.requests.index', ['tab' => $key, 'angkatan_id' => $angkatanId]) }}"
           class="tab" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
            {{ $label }} ({{ $counts[$key] }})
        </a>
    @endforeach
</div>

<div class="stack">
    @forelse ($achievements as $achievement)
        @php
            $fields = \App\Domain\Achievement\AchievementFields::for($achievement->type);
            $suggested = \App\Domain\Achievement\AchievementScoring::suggest(
                $achievement->type,
                $achievement->status,
                $achievement->scale
            );
            $u = $achievement->user;
        @endphp
        <article class="card" style="{{ $achievement->state === 'accepted' ? 'border-color:var(--ok-line)' : ($achievement->state === 'rejected' ? 'border-color:var(--bad-line)' : '') }}">
            <div class="row between wrap" style="align-items:flex-start;margin-bottom:12px">
                <div style="min-width:0">
                    <h2 style="margin:0 0 4px">{{ $achievement->name }}</h2>
                    <p class="muted small">
                        {{ $u->nim }} · {{ $u->name }} · {{ $u->club?->name ?? '—' }} · Angkatan {{ $u->angkatan?->name ?? '—' }}
                    </p>
                </div>
                <span class="badge {{ $achievement->state === 'accepted' ? 'ok' : ($achievement->state === 'rejected' ? 'bad' : 'warn') }}">
                    {{ $achievement->state }}
                </span>
            </div>

            <div class="kv">
                <div><span>Tipe</span><b>{{ strtolower($fields['label']) }}</b></div>
                <div><span>{{ $fields['name'] }}</span><b>{{ $achievement->name }}</b></div>
                @if ($achievement->sub)
                    <div><span>{{ $fields['sub'] }}</span><b>{{ $achievement->sub }}</b></div>
                @endif
                <div><span>Website</span>
                    <b>
                        @if ($achievement->web_url)
                            <a href="{{ $achievement->web_url }}" target="_blank" rel="noopener noreferrer" style="overflow-wrap:anywhere">{{ $achievement->web_url }}</a>
                        @else
                            —
                        @endif
                    </b>
                </div>
                <div><span>Bukti</span>
                    <b>
                        @if ($achievement->proof_path)
                            <a href="{{ route('admin.achievements.proof', $achievement) }}">{{ $achievement->proof_original_name }}</a>
                            @if ($achievement->proof_size)
                                <span class="muted">({{ round($achievement->proof_size / 1024) }} KB)</span>
                            @endif
                        @else
                            —
                        @endif
                    </b>
                </div>
                @if ($fields['scale'])
                    <div><span>Skala</span><b>{{ $achievement->scale ?? '—' }}</b></div>
                @endif
                <div><span>Status</span><b>{{ $achievement->status }}</b></div>

                @if ($achievement->state === 'accepted')
                    <div><span>Poin</span><b class="acc2">{{ $achievement->points }}</b></div>
                @endif
                @if ($achievement->note)
                    <div style="grid-column:1/-1"><span>Catatan Admin</span><b>{{ $achievement->note }}</b></div>
                @endif
                @if ($achievement->state === 'pending')
                    <div style="grid-column:1/-1">
                        <span>Saran Poin</span>
                        <b>
                            {{ $suggested }}
                            <span class="muted">({{ \App\Domain\Achievement\AchievementScoring::basePoints($achievement->type, $achievement->status) }}{{ $fields['scale'] && $achievement->scale ? ' × '.($achievement->scale === 'internal' ? 1 : ($achievement->scale === 'nasional' ? 2 : 3)) : '' }})</span>
                        </b>
                    </div>
                @endif
                <div><span>Diajukan</span><b>{{ $achievement->submitted_at?->format('d M Y, H:i') ?? '—' }}</b></div>
            </div>

            @if ($achievement->state === 'pending')
                <div class="grid two" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--line-soft)">
                    <form method="POST" action="{{ route('admin.requests.accept', $achievement) }}">
                        @csrf
                        <h3 style="color:var(--ok-ink)">Accept</h3>
                        <label for="points-{{ $achievement->id }}">Poin yang diberikan
                            <input id="points-{{ $achievement->id }}" type="number" name="points" min="0" max="500" step="1" required
                                   value="{{ old('points.'.$achievement->id, $suggested) }}">
                        </label>
                        @error('points', 'review')
                            <div class="form-err" role="alert">{{ $message }}</div>
                        @enderror
                        <p class="muted small" style="margin:8px 0 12px">Saran dari skala: {{ $suggested }}. Mengubah angka ini wajib disertai alasan.</p>
                        <label for="note-a-{{ $achievement->id }}">Alasan / Catatan
                            <textarea id="note-a-{{ $achievement->id }}" name="note" rows="2"
                                      placeholder="Contoh: Finalis tingkat internal">{{ old('note') }}</textarea>
                        </label>
                        @error('note', 'review')
                            <div class="form-err" role="alert">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn ok mt-10">Accept</button>
                    </form>

                    <form method="POST" action="{{ route('admin.requests.reject', $achievement) }}">
                        @csrf
                        <h3 style="color:var(--bad-ink)">Reject</h3>
                        <label for="note-r-{{ $achievement->id }}">Alasan Penolakan
                            <textarea id="note-r-{{ $achievement->id }}" name="note" rows="3" required
                                      placeholder="Contoh: Bukti tidak valid">{{ old('note') }}</textarea>
                        </label>
                        @error('note', 'review')
                            <div class="form-err" role="alert">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn danger mt-10">Reject</button>
                    </form>
                </div>
            @endif

            @php $editErrors = $errors->getBag('edit'.$achievement->id); @endphp
            <details style="margin-top:16px" @if ($editErrors->any()) open @endif>
                <summary class="btn">Edit</summary>
                <form method="POST" action="{{ route('admin.requests.update', $achievement) }}" style="margin-top:12px">
                    @csrf
                    @method('PUT')

                    @foreach ($editErrors->all() as $message)
                        <div class="form-err" role="alert">{{ $message }}</div>
                    @endforeach

                    <div class="grid two">
                        <label>Tipe &amp; Status
                            <select name="type_status" required>
                                @foreach (\App\Domain\Achievement\AchievementFields::all() as $type => $def)
                                    <optgroup label="{{ $def['label'] }}">
                                        @foreach ($def['statuses'] as $status)
                                            <option value="{{ $type }}|{{ $status }}" @selected($achievement->type === $type && $achievement->status === $status)>
                                                {{ $def['label'] }}: {{ $status }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </label>
                        <label>Skala (diabaikan untuk Product)
                            <select name="scale">
                                <option value="">-</option>
                                @foreach (\App\Domain\Achievement\AchievementFields::SCALES as $scale)
                                    <option value="{{ $scale }}" @selected($achievement->scale === $scale)>{{ $scale }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Nama / Judul
                            <input type="text" name="name" maxlength="120" required value="{{ $achievement->name }}">
                        </label>
                        <label>{{ $fields['sub'] }}
                            <input type="text" name="sub" maxlength="255" value="{{ $achievement->sub }}">
                        </label>
                        <label>Website
                            <input type="url" name="web_url" maxlength="255" value="{{ $achievement->web_url }}">
                        </label>
                        @if ($achievement->state === 'accepted')
                            <label>Poin
                                <input type="number" name="points" min="0" max="500" required value="{{ $achievement->points }}">
                            </label>
                        @endif
                    </div>

                    @if ($achievement->state !== 'pending')
                        <label>Catatan Admin
                            <textarea name="note" rows="2" required>{{ $achievement->note }}</textarea>
                        </label>
                    @endif

                    <button type="submit" class="btn primary mt-10">Simpan Perubahan</button>
                </form>
            </details>
        </article>
    @empty
        <div class="card empty">Tidak ada request {{ $tab }}.</div>
    @endforelse
</div>
@endsection