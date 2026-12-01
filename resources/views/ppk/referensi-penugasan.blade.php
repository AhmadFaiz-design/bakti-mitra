@php
    $persenAktif = $ringkasan['total'] > 0
        ? (int) round(($ringkasan['aktif'] / $ringkasan['total']) * 100)
        : 0;

    $opsiTabs = ['semua' => 'Semua'] + $daftarJenis;
@endphp

<x-ppk.main>
    <x-slot:titlex>Referensi Penugasan</x-slot:titlex>

    {{-- HEADER HALAMAN --}}
    <x-header judul="Referensi Penugasan" />

    @if ($errors->any())
        <div role="alert" class="form-alert-error">
            <b>Referensi belum bisa disimpan:</b>
            <ul>
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KARTU STATISTIK --}}
    <section class="stats-mitra stats-mitra-4">
        <div class="card hero">
            <h2>
                <svg>
                    <use href="#i-ring" />
                </svg>
                Referensi Aktif
            </h2>
            <p class="num">{{ $ringkasan['aktif'] }}</p>
            <div class="progress"><span style="width: {{ $persenAktif }}%"></span></div>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-briefcase" />
                </svg>
                KRO Aktif
            </h2>
            <p class="num">{{ $ringkasan['kro'] }}</p>
            <span class="badge">Kode KRO</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-list" />
                </svg>
                Komponen Aktif
            </h2>
            <p class="num">{{ $ringkasan['komponen'] }}</p>
            <span class="badge">Kode Komponen</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-doc" />
                </svg>
                Satuan Aktif
            </h2>
            <p class="num">{{ $ringkasan['satuan'] }}</p>
            <span class="badge lime">{{ $ringkasan['ro_pulsa'] }} RO Pulsa</span>
        </div>
    </section>

    {{-- PENCARIAN & STATUS --}}
    <section class="mitra-toolbar">
        <form method="GET" action="{{ route('ppk.referensi') }}" style="display: contents">
            @if (request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
            @if ($jenis !== 'semua')
                <input type="hidden" name="jenis" value="{{ $jenis }}">
            @endif
            <input type="hidden" name="status" value="{{ $status }}">

            <label class="mitra-search">
                <svg>
                    <use href="#i-search" />
                </svg>
                <input id="searchReferensi" type="search" name="q" value="{{ $q }}"
                    placeholder="Cari kode KRO, komponen, satuan, atau keterangan..." autocomplete="off">
            </label>
        </form>

        <x-admin.status-dropdown :options="[
            'semua' => 'Semua',
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
        ]" :current="$status" label="Status" />
    </section>

    {{-- TABEL REFERENSI --}}
    <section class="table-card">
        <div class="table-heading">
            <h2>
                <svg>
                    <use href="#i-table" />
                </svg>
                Daftar KRO, Komponen, Satuan &amp; RO Pulsa
            </h2>

            <div class="table-heading-actions">
                <button type="button" class="dark-pill-btn" id="bukaTambahRef">
                    <span>Tambah Referensi</span>
                    <svg>
                        <use href="#i-plus-circle" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Tab Kategori --}}
        <div class="ref-tabs" role="tablist" aria-label="Kategori referensi">
            @foreach ($opsiTabs as $keyTab => $labelTab)
                @php
                    $urlTab = route('ppk.referensi', array_filter([
                        'jenis'    => $keyTab === 'semua' ? null : $keyTab,
                        'status'   => $status === 'semua' ? null : $status,
                        'q'        => $q !== '' ? $q : null,
                        'per_page' => request()->filled('per_page') ? $perPage : null,
                    ]));
                @endphp
                <a href="{{ $urlTab }}" class="ref-tab {{ $jenis === $keyTab ? 'active' : '' }}">
                    {{ $labelTab }}
                </a>
            @endforeach
        </div>

        <div class="table-scroll">
            <table class="mitra-table ref-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Jenis</th>
                        <th>Kode / Nama Isian</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th style="text-align:right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="refBody">
                    @forelse ($daftar as $r)
                        @php
                            $labelJenis = $daftarJenis[$r->jenis] ?? strtoupper($r->jenis);
                            $info = [
                                'jenisLabel' => $labelJenis,
                                'kode'       => $r->kode,
                                'keterangan' => $r->keterangan ?: '-',
                                'ketRaw'     => $r->keterangan ?? '',
                                'aktif'      => (bool) $r->aktif,
                                'updateUrl'  => route('ppk.referensi.update', $r),
                                'toggleUrl'  => route('ppk.referensi.toggle', $r),
                                'hapusUrl'   => route('ppk.referensi.hapus', $r),
                            ];
                        @endphp
                        <tr>
                            <td>{{ $daftar->firstItem() + $loop->index }}</td>
                            <td>
                                <span class="jenis-badge {{ $r->jenis }}">{{ $labelJenis }}</span>
                            </td>
                            <td class="cell-wrap">
                                <span class="profile-name">{{ $r->kode }}</span>
                            </td>
                            <td class="cell-wrap">
                                {{ $r->keterangan ?: '-' }}
                            </td>
                            <td>
                                @if ($r->aktif)
                                    <span class="status-badge active">Aktif</span>
                                @else
                                    <span class="status-badge inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td class="action-cell">
                                <button type="button" class="action-btn" aria-label="Aksi {{ $r->kode }}"
                                    aria-haspopup="true" aria-expanded="false" data-info="{{ json_encode($info) }}">
                                    &#8942;
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:24px">
                                Belum ada data referensi pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <div class="table-footer-left">
                @if ($daftar->total() > 0)
                    <span>Menampilkan</span>
                    <x-admin.per-page :current="$perPage" />
                    <span>dari {{ $daftar->total() }} Referensi</span>
                @else
                    <span>Tidak ada data</span>
                @endif
            </div>

            @if ($daftar->hasPages())
                @php
                    $cur = $daftar->currentPage();
                    $last = $daftar->lastPage();
                    $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn($p) => $p >= 1 && $p <= $last)
                        ->unique()
                        ->sort()
                        ->values();
                    $prev = null;
                @endphp

                <nav class="page-nav" aria-label="Navigasi halaman">
                    @if ($daftar->onFirstPage())
                        <span class="page-btn disabled" aria-disabled="true">&lsaquo;</span>
                    @else
                        <a class="page-btn" href="{{ $daftar->previousPageUrl() }}"
                            aria-label="Halaman sebelumnya">&lsaquo;</a>
                    @endif

                    @foreach ($pages as $p)
                        @if ($prev !== null && $p - $prev > 1)
                            <span class="page-dots">...</span>
                        @endif

                        @if ($p === $cur)
                            <span class="page-btn active" aria-current="page">{{ $p }}</span>
                        @else
                            <a class="page-btn" href="{{ $daftar->url($p) }}">{{ $p }}</a>
                        @endif

                        @php $prev = $p; @endphp
                    @endforeach

                    @if ($daftar->hasMorePages())
                        <a class="page-btn" href="{{ $daftar->nextPageUrl() }}"
                            aria-label="Halaman berikutnya">&rsaquo;</a>
                    @else
                        <span class="page-btn disabled" aria-disabled="true">&rsaquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- POPOVER AKSI --}}
    <div class="mitra-popover" id="refPopover" role="dialog" aria-label="Detail referensi">
        <div class="pop-field">
            <span class="pop-label">Jenis</span>
            <strong class="pop-value" id="popRefJenis"></strong>
        </div>

        <div class="pop-field">
            <span class="pop-label">Kode / Nama Isian</span>
            <strong class="pop-name" id="popRefKode"></strong>
        </div>

        <div class="pop-field">
            <span class="pop-label">Keterangan</span>
            <div class="pop-text" id="popRefKet"></div>
        </div>

        <div class="pop-field">
            <span class="pop-label">Status Tampil di Dropdown</span>
            <label class="pop-check">
                <input type="checkbox" id="popRefAktif">
                <span id="popRefAktifTeks">Aktif</span>
            </label>
        </div>

        <div class="pop-field">
            <span class="pop-label">Aksi</span>
            <div class="pop-actions">
                <button type="button" class="pop-btn pop-btn-del" id="popRefHapus">
                    Hapus
                    <svg viewBox="0 0 24 24">
                        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
                    </svg>
                </button>
                <button type="button" class="pop-btn pop-btn-edit" id="popRefEdit">
                    Edit
                    <svg viewBox="0 0 24 24">
                        <path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH & EDIT REFERENSI --}}
    <div class="modal-overlay" id="refOverlay"></div>

    <div class="kontrak-modal" id="tambahRefModal" role="dialog" aria-modal="true"
        aria-labelledby="tambahRefTitle" aria-hidden="true">
        <div class="kontrak-modal-head">
            <h2 id="tambahRefTitle">Tambah Referensi Penugasan</h2>
            <button type="button" class="outline-btn kontrak-modal-close" id="tambahRefClose">&times;</button>
        </div>

        <form method="POST" action="{{ route('ppk.referensi.simpan') }}">
            @csrf
            <div class="kontrak-modal-grid">
                <div class="kontrak-field full">
                    <label for="addRefJenis">Jenis Referensi</label>
                    <select id="addRefJenis" name="jenis" required>
                        @foreach ($daftarJenis as $kJ => $lJ)
                            <option value="{{ $kJ }}"
                                @selected(old('jenis', $jenis !== 'semua' ? $jenis : 'kro') === $kJ)>
                                {{ $lJ }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kontrak-field full">
                    <label for="addRefKode">Kode / Nama Isian</label>
                    <input type="text" id="addRefKode" name="kode" value="{{ old('kode') }}"
                        placeholder="Contoh KRO: 054.01.GG.2911.BMA.001 / Satuan: Paket" required>
                </div>

                <div class="kontrak-field full">
                    <label for="addRefKet">Keterangan (opsional)</label>
                    <input type="text" id="addRefKet" name="keterangan" value="{{ old('keterangan') }}"
                        placeholder="Catatan singkat (opsional)">
                </div>
            </div>

            <div class="kontrak-modal-footer">
                <button type="button" class="btn-cancel" id="tambahRefCancel">Batal</button>
                <button type="submit" class="btn-apply">Simpan</button>
            </div>
        </form>
    </div>

    <div class="kontrak-modal" id="editRefModal" role="dialog" aria-modal="true"
        aria-labelledby="editRefTitle" aria-hidden="true">
        <div class="kontrak-modal-head">
            <h2 id="editRefTitle">Edit Referensi Penugasan</h2>
            <button type="button" class="outline-btn kontrak-modal-close" id="editRefClose">&times;</button>
        </div>

        <form method="POST" id="editRefForm">
            @csrf
            @method('PUT')
            <p id="editRefInfo" class="kontrak-modal-sub"></p>

            <div class="kontrak-modal-grid">
                <div class="kontrak-field full">
                    <label for="editRefKode">Kode / Nama Isian</label>
                    <input type="text" id="editRefKode" name="kode" required>
                </div>

                <div class="kontrak-field full">
                    <label for="editRefKet">Keterangan (opsional)</label>
                    <input type="text" id="editRefKet" name="keterangan" placeholder="Catatan singkat (opsional)">
                </div>
            </div>

            <div class="kontrak-modal-footer">
                <button type="button" class="btn-cancel" id="editRefCancel">Batal</button>
                <button type="submit" class="btn-apply">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <form id="hapusRefForm" method="POST" style="display:none">
        @csrf
        @method('DELETE')
    </form>

    @push('scripts')
        <script>
            (function() {
                const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}';

                /* ===== Auto-search tanpa Enter ===== */
                const searchInput = document.getElementById('searchReferensi');
                if (searchInput && searchInput.form) {
                    const searchForm = searchInput.form;
                    const nilaiAwal = searchInput.value.trim();
                    const KUNCI_FOKUS = 'fokus_search_referensi';
                    let searchTimer = null;

                    try {
                        if (sessionStorage.getItem(KUNCI_FOKUS) === '1') {
                            sessionStorage.removeItem(KUNCI_FOKUS);
                            searchInput.focus({ preventScroll: true });
                            const len = searchInput.value.length;
                            searchInput.setSelectionRange(len, len);
                        }
                    } catch (e) {}

                    function kirimCari() {
                        clearTimeout(searchTimer);
                        if (searchInput.value.trim() === nilaiAwal) return;
                        try {
                            sessionStorage.setItem(KUNCI_FOKUS, '1');
                        } catch (e) {}
                        searchForm.submit();
                    }

                    searchInput.addEventListener('input', () => {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(kirimCari, searchInput.value.trim() === '' ? 150 : 450);
                    });

                    searchForm.addEventListener('submit', () => {
                        clearTimeout(searchTimer);
                        try {
                            sessionStorage.setItem(KUNCI_FOKUS, '1');
                        } catch (e) {}
                    });
                }

                /* ===== Modal Tambah & Edit ===== */
                const overlay = document.getElementById('refOverlay');
                const tambahModal = document.getElementById('tambahRefModal');
                const editModal = document.getElementById('editRefModal');

                function tutupModal() {
                    [tambahModal, editModal].forEach(m => {
                        m.classList.remove('open');
                        m.setAttribute('aria-hidden', 'true');
                    });
                    overlay.classList.remove('open');
                }

                function bukaModal(modal) {
                    tutupModal();
                    modal.classList.add('open');
                    overlay.classList.add('open');
                    modal.setAttribute('aria-hidden', 'false');
                }

                document.getElementById('bukaTambahRef').addEventListener('click', () => {
                    tutupPopover();
                    bukaModal(tambahModal);
                    document.getElementById('addRefKode').focus();
                });

                document.getElementById('tambahRefClose').addEventListener('click', tutupModal);
                document.getElementById('tambahRefCancel').addEventListener('click', tutupModal);
                document.getElementById('editRefClose').addEventListener('click', tutupModal);
                document.getElementById('editRefCancel').addEventListener('click', tutupModal);
                overlay.addEventListener('click', tutupModal);

                /* ===== Popover Aksi ===== */
                const pop = document.getElementById('refPopover');
                const tbody = document.getElementById('refBody');
                const popAktif = document.getElementById('popRefAktif');
                const hapusForm = document.getElementById('hapusRefForm');
                let aktifBtn = null;
                let info = null;

                function tutupPopover() {
                    pop.classList.remove('open');
                    if (aktifBtn) aktifBtn.setAttribute('aria-expanded', 'false');
                    aktifBtn = null;
                }

                function posisiPopover(btn) {
                    const r = btn.getBoundingClientRect();
                    const gap = 8,
                        margin = 8;
                    const w = pop.offsetWidth,
                        h = pop.offsetHeight;

                    let left = r.left - w - gap;
                    if (left < margin) left = r.right + gap;
                    left = Math.max(margin, Math.min(left, window.innerWidth - w - margin));

                    const top = Math.max(margin, Math.min(r.top, window.innerHeight - h - margin));
                    pop.style.left = left + 'px';
                    pop.style.top = top + 'px';
                }

                function bukaPopover(btn) {
                    if (aktifBtn && aktifBtn !== btn) aktifBtn.setAttribute('aria-expanded', 'false');

                    try {
                        info = JSON.parse(btn.dataset.info);
                    } catch (e) {
                        return;
                    }

                    document.getElementById('popRefJenis').textContent = info.jenisLabel;
                    document.getElementById('popRefKode').textContent = info.kode;
                    document.getElementById('popRefKet').textContent = info.keterangan;

                    popAktif.checked = !!info.aktif;
                    popAktif.disabled = false;
                    document.getElementById('popRefAktifTeks').textContent =
                        info.aktif ? 'Aktif (tampil di dropdown)' : 'Nonaktif (disembunyikan)';

                    aktifBtn = btn;
                    btn.setAttribute('aria-expanded', 'true');
                    pop.classList.add('open');
                    posisiPopover(btn);
                }

                tbody.addEventListener('click', e => {
                    const btn = e.target.closest('.action-btn');
                    if (!btn) return;
                    e.stopPropagation();
                    (aktifBtn === btn) ? tutupPopover(): bukaPopover(btn);
                });

                document.addEventListener('click', e => {
                    if (aktifBtn && !pop.contains(e.target)) tutupPopover();
                });
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') {
                        tutupPopover();
                        tutupModal();
                    }
                });
                window.addEventListener('resize', tutupPopover);
                window.addEventListener('scroll', e => {
                    if (aktifBtn && !pop.contains(e.target)) tutupPopover();
                }, true);

                popAktif.addEventListener('change', async () => {
                    if (!info) return;
                    const aktif = popAktif.checked;
                    popAktif.disabled = true;

                    try {
                        const res = await fetch(info.toggleUrl, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                aktif: aktif ? 1 : 0
                            })
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        window.location.reload();
                    } catch (e) {
                        popAktif.checked = !aktif;
                        popAktif.disabled = false;
                        if (typeof popup === 'function') {
                            popup({
                                jenis: 'gagal',
                                judul: 'Tidak berhasil',
                                pesan: 'Status gagal diubah.'
                            });
                        } else {
                            alert('Status gagal diubah.');
                        }
                    }
                });

                document.getElementById('popRefEdit').addEventListener('click', () => {
                    if (!info) return;
                    const d = info;
                    tutupPopover();
                    document.getElementById('editRefForm').action = d.updateUrl;
                    document.getElementById('editRefInfo').textContent = 'Kategori: ' + d.jenisLabel;
                    document.getElementById('editRefKode').value = d.kode;
                    document.getElementById('editRefKet').value = d.ketRaw;
                    bukaModal(editModal);
                });

                document.getElementById('popRefHapus').addEventListener('click', async () => {
                    if (!info) return;
                    const d = info;
                    tutupPopover();

                    const teks = 'Hapus "' + d.kode + '" dari daftar ' + d.jenisLabel + '?';
                    const lanjut = typeof popup === 'function' ?
                        await popup({
                            jenis: 'hapus',
                            judul: 'Hapus referensi?',
                            pesan: teks,
                            tombolOk: 'Ya, hapus',
                            tombolBatal: 'Batal'
                        }) :
                        confirm(teks);

                    if (lanjut) {
                        hapusForm.action = d.hapusUrl;
                        hapusForm.submit();
                    }
                });
            })();
        </script>
    @endpush
</x-ppk.main>
