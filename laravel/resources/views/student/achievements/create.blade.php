@extends('layouts.shell')

@section('title', ($achievement ? 'Ajukan Ulang' : 'Ajukan').' Achievement — S-Class Navigator')
@section('page-title', $achievement ? 'Ajukan Ulang Achievement' : 'Ajukan Achievement')

@section('content')
<div style="max-width:560px">
    <div class="mb-6">
        <a href="{{ route('student.achievements.index') }}" class="small">← Kembali</a>
        <h1 style="margin-top:8px">
            {{ $achievement ? 'Ajukan Ulang Achievement' : 'Ajukan Achievement' }}
        </h1>
    </div>

    <section class="card">
        <form method="POST"
              action="{{ $achievement ? route('student.achievements.update', $achievement) : route('student.achievements.store') }}"
              enctype="multipart/form-data">
            @csrf
            @if ($achievement)
                @method('PUT')
            @endif

            <label for="type">Tipe Pencapaian
                <select id="type" name="type" {{ $achievement ? 'disabled' : '' }} data-ach-type required>
                    @foreach ($fields as $key => $meta)
                        <option value="{{ $key }}" @selected(old('type', $achievement?->type ?? 'competition') === $key)>
                            {{ $meta['label'] }}
                        </option>
                    @endforeach
                </select>
            </label>
            @if ($achievement)
                <input type="hidden" name="type" value="{{ $achievement->type }}">
            @endif
            @error('type', 'achievement')
                <div class="form-err" role="alert">{{ $message }}</div>
            @enderror

            <div data-ach-fields>
                @php
                    $selectedType = old('type', $achievement?->type ?? 'competition');
                    $meta = $fields[$selectedType] ?? $fields['competition'];
                @endphp

                <label for="name" data-label="name">{{ $meta['name'] }}
                    <input id="name" type="text" name="name" required maxlength="120"
                           data-ph="name" placeholder="{{ $meta['ph'] }}"
                           value="{{ old('name', $achievement?->name) }}">
                </label>
                @error('name', 'achievement')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror

                <label for="sub" data-label="sub">{{ $meta['sub'] }}
                    <input id="sub" type="text" name="sub" maxlength="120"
                           data-ph="sub" placeholder="{{ $meta['subPh'] }}"
                           value="{{ old('sub', $achievement?->sub) }}">
                </label>

                <label for="web_url" data-label="web">{{ $meta['web'] }}
                    <input id="web_url" type="url" name="web_url"
                           data-ph="web" placeholder="https://"
                           value="{{ old('web_url', $achievement?->web_url) }}">
                </label>
                @error('web_url', 'achievement')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror

                <label for="proof" data-label="proof">
                    {{ $meta['proof'] }} <span class="muted" style="font-weight:400">(PDF, JPG, PNG, maks 2 MB)</span>
                </label>
                @if ($achievement && $achievement->proof_path)
                    <p class="muted small" style="margin:-4px 0 8px">
                        Bukti saat ini:
                        <a href="{{ route('student.achievements.proof', $achievement) }}">{{ $achievement->proof_original_name }}</a>.
                        Pilih file baru untuk menggantinya.
                    </p>
                @endif
                <input id="proof" type="file" name="proof"
                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                       {{ $achievement ? '' : 'required' }}
                       style="margin-top:5px">
                @error('proof', 'achievement')
                    <div class="form-err" role="alert">{{ $message }}</div>
                @enderror

                <div class="grid two" style="gap:10px;margin-top:10px">
                    <div data-scale-wrap @if(($meta['scale'] ?? null) === null) hidden @endif>
                        <label for="scale" data-label="scale">
                            {{ $meta['scale'] ?? 'Skala' }}
                            <select id="scale" name="scale" data-scale>
                                @foreach ($scales as $scale)
                                    <option value="{{ $scale }}" @selected(old('scale', $achievement?->scale) === $scale)>
                                        {{ $scale }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        @error('scale', 'achievement')
                            <div class="form-err" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <label for="status">Status
                        <select id="status" name="status" required data-status>
                            @foreach ($meta['statuses'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $achievement?->status) === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    @error('status', 'achievement')
                        <div class="form-err" role="alert">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn primary mt-14">
                {{ $achievement ? 'Ajukan Ulang' : 'Ajukan' }}
            </button>
        </form>
    </section>
</div>

@push('scripts')
<script>
(function () {
    var FIELDS = @json($fields);
    var SCALES = @json($scales);
    var typeSelect = document.querySelector('[data-ach-type]');
    var root = document.querySelector('[data-ach-fields]');
    if (!typeSelect || !root) return;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
        });
    }

    function apply(type) {
        var F = FIELDS[type];
        if (!F) return;

        var nameInput = root.querySelector('[name="name"]');
        var subInput = root.querySelector('[name="sub"]');
        var webInput = root.querySelector('[name="web_url"]');
        var scaleWrap = root.querySelector('[data-scale-wrap]');
        var scaleSelect = root.querySelector('[data-scale]');
        var statusSelect = root.querySelector('[data-status]');

        root.querySelector('[data-label="name"]').firstChild.textContent = F.name + ' ';
        root.querySelector('[data-label="sub"]').firstChild.textContent = F.sub + ' ';
        root.querySelector('[data-label="web"]').firstChild.textContent = F.web + ' ';
        root.querySelector('[data-label="proof"]').firstChild.textContent = F.proof + ' ';

        nameInput.placeholder = F.ph;
        subInput.placeholder = F.subPh;
        webInput.placeholder = F.web + ' (opsional)';

        if (F.scale === null) {
            scaleWrap.hidden = true;
            if (scaleSelect) scaleSelect.removeAttribute('required');
        } else {
            scaleWrap.hidden = false;
            root.querySelector('[data-label="scale"]').firstChild.textContent = F.scale + ' ';
            if (scaleSelect) scaleSelect.setAttribute('required', 'required');
            if (!scaleSelect.dataset.filled) {
                scaleSelect.innerHTML = SCALES.map(function (s) {
                    return '<option value="' + esc(s) + '">' + esc(s) + '</option>';
                }).join('');
                scaleSelect.dataset.filled = '1';
            }
        }

        var current = statusSelect.value;
        statusSelect.innerHTML = F.statuses.map(function (s) {
            return '<option value="' + esc(s) + '">' + esc(s) + '</option>';
        }).join('');
        if (F.statuses.indexOf(current) >= 0) statusSelect.value = current;
    }

    typeSelect.addEventListener('change', function () {
        apply(typeSelect.value);
    });
})();
</script>
@endpush
@endsection
