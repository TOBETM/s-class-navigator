@extends('layouts.shell')

@section('title', 'Achievement — S-Class Navigator')
@section('page-title', 'Achievement Saya')

@section('content')
<div class="row between wrap" style="margin-bottom:16px">
    <p class="muted small">{{ $counts['pending'] }} menunggu review</p>
    <a href="{{ route('student.achievements.create') }}" class="btn primary">+ Ajukan Achievement</a>
</div>

<div class="tabs" role="tablist">
    @foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('student.achievements.index', ['tab' => $key]) }}"
           class="tab" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
            {{ $label }} ({{ $counts[$key] }})
        </a>
    @endforeach
</div>

<div class="stack">
    @forelse ($achievements as $achievement)
        @php
            $fields = \App\Domain\Achievement\AchievementFields::for($achievement->type);
        @endphp
        <article class="card" style="{{ $achievement->state === 'accepted' ? 'border-color:var(--ok-line)' : ($achievement->state === 'rejected' ? 'border-color:var(--bad-line)' : '') }}">
            <div class="row between wrap" style="align-items:flex-start;margin-bottom:12px">
                <div style="min-width:0">
                    <h2 style="margin:0 0 4px">{{ $achievement->name }}</h2>
                    <p class="muted small">
                        {{ strtolower($fields['label']) }} · diajukan {{ $achievement->submitted_at?->format('d M Y, H:i') ?? '—' }}
                    </p>
                </div>
                <span class="badge {{ $achievement->state === 'accepted' ? 'ok' : ($achievement->state === 'rejected' ? 'bad' : 'warn') }}">
                    {{ $achievement->state }}
                </span>
            </div>

            <div class="kv">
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
                            <a href="{{ route('student.achievements.proof', $achievement) }}">{{ $achievement->proof_original_name }}</a>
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
            </div>

            @if ($achievement->state === 'rejected')
                <a href="{{ route('student.achievements.edit', $achievement) }}" class="btn primary mt-14">Ajukan Ulang</a>
            @endif
        </article>
    @empty
        <div class="card empty">Belum ada achievement {{ $tab }}.</div>
    @endforelse
</div>
@endsection
