@props([
    'judul',
    'min' => 0,
    'max',
    'dari' => 0,
    'sampai' => null,
    'namaDari',
    'namaSampai',
    'step' => 1,
    'rupiah' => false,
    'modeId' => null,
    'ikon' => null,
])

@php
    $sampai = $sampai ?? $max;
    $tampil = fn($n) => $rupiah ? number_format((int) $n, 0, ',', '.') : (int) $n;

    $jenisIkon = $ikon;
    if (!$jenisIkon) {
        if ($rupiah) {
            $jenisIkon = 'card';
        } elseif (str_contains(strtolower($judul), 'mitra')) {
            $jenisIkon = 'user';
        } else {
            $jenisIkon = 'clipboard';
        }
    }
@endphp

<div class="filter-section">
    <span class="filter-label">
        @if ($jenisIkon === 'card')
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="6" width="18" height="12" rx="2.5" />
                <path d="M3 10h18M7 14h4" />
            </svg>
        @elseif ($jenisIkon === 'user')
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21c1-4 4-6 8-6s7 2 8 6" />
            </svg>
        @else
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="6" y="4" width="12" height="17" rx="2.5" />
                <path d="M9.5 4V3a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1" />
            </svg>
        @endif
        {{ $judul }}
    </span>

    <div class="range" data-range data-min="{{ $min }}" data-max="{{ $max }}"
        @if ($rupiah) data-format="rupiah" @endif
        @if ($modeId) data-mode="{{ $modeId }}" @endif>
        <div class="range-slider">
            <div class="range-fill"></div>
            <input type="range" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}"
                value="{{ $dari }}" aria-label="{{ $judul }} minimum">
            <input type="range" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}"
                value="{{ $sampai }}" aria-label="{{ $judul }} maksimum">
        </div>

        <div class="range-values">
            <label class="range-pill">
                @if ($rupiah)
                    <span>Rp</span>
                @endif
                <input type="text" inputmode="numeric" name="{{ $namaDari }}" value="{{ $tampil($dari) }}"
                    aria-label="{{ $judul }} dari" autocomplete="off">
            </label>
            <label class="range-pill">
                @if ($rupiah)
                    <span>Rp</span>
                @endif
                <input type="text" inputmode="numeric" name="{{ $namaSampai }}" value="{{ $tampil($sampai) }}"
                    aria-label="{{ $judul }} sampai" autocomplete="off">
            </label>
        </div>
    </div>
</div>