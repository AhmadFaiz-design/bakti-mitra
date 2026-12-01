@props([
    'judul' => 'Tugas',
    'placeholder' => 'Cari Tugas',
    'nama' => 'tugas',
    'banyak' => true,
    'opsi' => [],
    'dipilih' => [],
    'dropdown' => false,
    'ikon' => null,
])

@php
    $daftar = collect($opsi)
        ->map(
            fn($o) => is_array($o) || is_object($o)
                ? ['v' => (string) data_get($o, 'v'), 't' => (string) data_get($o, 't')]
                : ['v' => (string) $o, 't' => (string) $o],
        )
        ->values();
    $terpilih = collect($dipilih)->map(fn($v) => (string) $v)->values();

    $jenisIkon = $ikon;
    if (!$jenisIkon) {
        if (in_array($nama, ['bulan', 'periode'], true)) {
            $jenisIkon = 'cal';
        } elseif ($nama === 'koordinator') {
            $jenisIkon = 'koor';
        } else {
            $jenisIkon = 'clipboard';
        }
    }
@endphp

@if ($dropdown)
    @php
        $nilaiDipilih = (string) ($terpilih->first() ?? '');
        $labelDipilih = $nilaiDipilih !== ''
            ? (collect($daftar)->firstWhere('v', $nilaiDipilih)['t'] ?? $nilaiDipilih)
            : '';
    @endphp

    <div class="filter-section" data-filter-dropdown data-placeholder="{{ $placeholder }}">
        <span class="filter-label">
            @if ($jenisIkon === 'cal')
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="3" />
                    <path d="M3 10h18M8 3v4M16 3v4" />
                </svg>
            @elseif ($jenisIkon === 'koor')
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="10" r="2.6" />
                    <path d="M8.5 16.5c.6-2 1.8-3 3.5-3s2.9 1 3.5 3" />
                    <path
                        d="M12 2.5l2.2 1.4 2.6-.2 1 2.4 2.3 1.2-.2 2.6 1.5 2.1-1.5 2.1.2 2.6-2.3 1.2-1 2.4-2.6-.2L12 21.5l-2.2-1.4-2.6.2-1-2.4-2.3-1.2.2-2.6L2.6 12l1.5-2.1-.2-2.6 2.3-1.2 1-2.4 2.6.2z" />
                </svg>
            @else
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="6" y="4" width="12" height="17" rx="2.5" />
                    <path d="M9.5 4V3a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1" />
                </svg>
            @endif
            {{ $judul }}
        </span>

        <div class="filter-select-wrap">
            <input type="hidden" name="{{ $nama }}" value="{{ $nilaiDipilih }}">
            <button type="button" class="filter-select-btn {{ $nilaiDipilih === '' ? 'is-empty' : '' }}"
                aria-haspopup="listbox" aria-expanded="false">
                <span class="filter-select-text">{{ $labelDipilih !== '' ? $labelDipilih : $placeholder }}</span>
                <svg class="filter-select-chev" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </button>

            <ul class="filter-select-menu" role="listbox" hidden>
                <li>
                    <button type="button" class="filter-select-opt {{ $nilaiDipilih === '' ? 'active' : '' }}"
                        data-value="">
                        Semua
                    </button>
                </li>
                @forelse ($daftar as $o)
                    <li>
                        <button type="button"
                            class="filter-select-opt {{ $nilaiDipilih === $o['v'] ? 'active' : '' }}"
                            data-value="{{ $o['v'] }}">
                            {{ $o['t'] }}
                        </button>
                    </li>
                @empty
                    <li class="kosong">Belum ada data</li>
                @endforelse
            </ul>
        </div>
    </div>
@else
    <div class="filter-section" data-tugas data-nama="{{ $banyak ? $nama . '[]' : $nama }}"
        data-banyak="{{ $banyak ? '1' : '0' }}" data-opsi="{{ $daftar->toJson() }}">
        <span class="filter-label">
            @if ($jenisIkon === 'cal')
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="3" />
                    <path d="M3 10h18M8 3v4M16 3v4" />
                </svg>
            @elseif ($jenisIkon === 'koor')
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="10" r="2.6" />
                    <path d="M8.5 16.5c.6-2 1.8-3 3.5-3s2.9 1 3.5 3" />
                    <path
                        d="M12 2.5l2.2 1.4 2.6-.2 1 2.4 2.3 1.2-.2 2.6 1.5 2.1-1.5 2.1.2 2.6-2.3 1.2-1 2.4-2.6-.2L12 21.5l-2.2-1.4-2.6.2-1-2.4-2.3-1.2.2-2.6L2.6 12l1.5-2.1-.2-2.6 2.3-1.2 1-2.4 2.6.2z" />
                </svg>
            @else
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="6" y="4" width="12" height="17" rx="2.5" />
                    <path d="M9.5 4V3a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1" />
                </svg>
            @endif
            {{ $judul }}
        </span>

        <div class="tugas-field">
            <label class="tugas-search">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="M21 21l-4-4" />
                </svg>
                <input type="text" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
                    autocomplete="off">
                <svg class="tugas-chev" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </label>

            <ul class="tugas-saran" hidden></ul>
        </div>

        <div class="filter-chips" data-selected="{{ $terpilih->toJson() }}"></div>
    </div>
@endif