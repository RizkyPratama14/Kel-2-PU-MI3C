{{--
    Task 8 [US-2002] — Kontrol Cepat Ubah Status Unit Kamera & Badge Indikator
    Dikerjakan oleh: Tri Wulan Dari Septia Anantha (Front End)

    Cara pakai pada setiap baris/kartu unit kamera di halaman manajemen unit (Ririn):
    @include('admin.cameras.partials.status-control', ['camera' => $camera])

    Opsional parameter:
    - $statusAction : override URL endpoint PATCH dari Rizky Pratama
    - $statusValues : override mapping value => label jika backend memakai format lain
    - $compact      : true untuk baris tabel ringkas, false (default) untuk kartu/baris penuh
--}}

@once
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">
@endonce

@php
    $rawStatus = strtolower(trim((string) ($camera->status ?? 'tersedia')));
    $normalizedStatus = match ($rawStatus) {
        'disewa', 'tersewa' => 'tersewa',
        'perbaikan'         => 'perbaikan',
        default             => 'tersedia',
    };

    $badgeMeta = match ($normalizedStatus) {
        'perbaikan' => ['label' => 'Perbaikan', 'class' => 'adm-badge-perbaikan', 'icon' => '🔧'],
        'tersewa'   => ['label' => 'Tersewa',   'class' => 'adm-badge-tersewa',   'icon' => '📷'],
        default     => ['label' => 'Tersedia',  'class' => 'adm-badge-tersedia',  'icon' => '✅'],
    };

    $statusOptions = $statusValues ?? [
        'tersedia'  => 'Tersedia',
        'perbaikan' => 'Perbaikan',
        'tersewa'   => 'Tersewa',
    ];

    $resolvedStatusAction = $statusAction
        ?? (\Illuminate\Support\Facades\Route::has('admin.cameras.update-status')
            ? route('admin.cameras.update-status', $camera)
            : (\Illuminate\Support\Facades\Route::has('admin.cameras.status')
                ? route('admin.cameras.status', $camera)
                : (\Illuminate\Support\Facades\Route::has('admin.units.update-status')
                    ? route('admin.units.update-status', $camera)
                    : (\Illuminate\Support\Facades\Route::has('admin.units.status')
                        ? route('admin.units.status', $camera)
                        : url('/admin/cameras/' . ($camera->id ?? 0) . '/status')))));

    $isCompact = (bool) ($compact ?? false);
@endphp

<div class="adm-status-wrapper" data-camera-id="{{ $camera->id ?? '' }}">
    {{-- Indikator Badge Warna Status --}}
    <span class="adm-status-badge {{ $badgeMeta['class'] }}" aria-label="Status unit: {{ $badgeMeta['label'] }}">
        <span class="adm-status-dot" aria-hidden="true"></span>
        <span>{{ $badgeMeta['icon'] }} {{ $badgeMeta['label'] }}</span>
    </span>

    {{-- Kontrol Cepat Ubah Status (terhubung ke endpoint Rizky Pratama) --}}
    <form method="POST"
          action="{{ $resolvedStatusAction }}"
          class="adm-status-form js-quick-status-form"
          data-endpoint-status="{{ $resolvedStatusAction }}">
        @csrf
        @method('PATCH')

        <select name="status"
                class="adm-status-select js-quick-status-select"
                aria-label="Ubah status unit {{ $camera->nama ?? 'kamera' }}"
                onchange="admSubmitStatusForm(this.form)">
            @foreach($statusOptions as $value => $label)
                @php
                    $optNorm = strtolower(trim((string) $value));
                    $isSelected = ($normalizedStatus === $optNorm)
                        || ($normalizedStatus === 'tersewa' && in_array($optNorm, ['tersewa', 'disewa'], true));
                @endphp
                <option value="{{ $value }}" @selected($isSelected)>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        @unless($isCompact)
            <div class="adm-status-pills" role="group" aria-label="Tombol cepat status {{ $camera->nama ?? 'kamera' }}">
                @foreach($statusOptions as $value => $label)
                    @php
                        $optNorm = strtolower(trim((string) $value));
                        $isActive = ($normalizedStatus === $optNorm)
                            || ($normalizedStatus === 'tersewa' && in_array($optNorm, ['tersewa', 'disewa'], true));
                    @endphp
                    <button type="button"
                            class="adm-status-pill-btn {{ $isActive ? 'is-active' : '' }}"
                            data-status="{{ $optNorm === 'disewa' ? 'tersewa' : $optNorm }}"
                            data-value="{{ $value }}"
                            onclick="admPickQuickStatus(this)"
                            @if($isActive) aria-pressed="true" @else aria-pressed="false" @endif>
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        @endunless

        <noscript>
            <button type="submit" class="adm-btn-status-save">Simpan</button>
        </noscript>
    </form>
</div>

@once
    <script>
        function admSubmitStatusForm(form) {
            if (!form || form.dataset.submitting === 'true') return;
            form.dataset.submitting = 'true';
            const select = form.querySelector('.js-quick-status-select');
            if (select) select.style.opacity = '0.65';
            form.querySelectorAll('.adm-status-pill-btn').forEach(btn => {
                btn.disabled = true;
                btn.style.opacity = '0.65';
            });
            form.submit();
        }

        function admPickQuickStatus(btn) {
            const form = btn.closest('.js-quick-status-form');
            if (!form) return;
            const select = form.querySelector('.js-quick-status-select');
            if (select) {
                select.value = btn.dataset.value;
            }
            admSubmitStatusForm(form);
        }
    </script>
@endonce
