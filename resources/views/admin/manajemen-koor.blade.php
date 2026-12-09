@php
    $mitraPerKoordinator = $mitraPerKoordinator ?? [];
    $mulaiPerKoordinator = $mulaiPerKoordinator ?? [];
    $bulan = $bulan ?? '';
    $daftarBulan = $daftarBulan ?? collect();
    $tugasDipilih = array_values(array_filter((array) request('tugas', [])));
    $adaPekerjaan = request()->filled('pekerjaan_min') || request()->filled('pekerjaan_max');
    $adaMitra = request()->filled('mitra_min') || request()->filled('mitra_max');
    $jumlahFilter = (int) ($bulan !== '') + (int) $adaPekerjaan + (int) $adaMitra + count($tugasDipilih);

    // Input tersembunyi untuk meneruskan filter ke form pencarian & export
    $kunciFilter = ['bulan', 'pekerjaan_min', 'pekerjaan_max', 'mitra_min', 'mitra_max'];
    $hiddenFilter = collect($kunciFilter)
        ->filter(fn($k) => request()->filled($k))
        ->values()
        ->map(fn($k) => '<input type="hidden" name="' . $k . '" value="' . e(request($k)) . '">')
        ->merge(collect($tugasDipilih)->map(fn($t) => '<input type="hidden" name="tugas[]" value="' . e($t) . '">'))
        ->implode('');
@endphp

<x-admin.main>
    {{-- HEADER HALAMAN (tanpa subjudul) --}}
    <x-header judul="Data Ketua Tim" />

    {{-- KARTU STATISTIK --}}
    <section class="stats-mitra stats-mitra-4">
        <div class="card hero">
            <h2>
                <svg>
                    <use href="#i-ring" />
                </svg>
                Presentasi Ketua Tim Aktif
            </h2>
            <p class="num">{{ $persenAktif }}%</p>
            <div class="progress"><span style="width: {{ $persenAktif }}%"></span></div>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-koor" />
                </svg>
                Total Ketua Tim
            </h2>
            <p class="num">{{ $total }}</p>
            <span class="badge">{{ $aktif }} Aktif</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-user" />
                </svg>
                Partisipan Mitra
            </h2>
            <p class="num">{{ $partisipanMitra }}</p>
            <span class="badge">{{ $mitraTersedia }} Tersedia</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-briefcase" />
                </svg>
                Jumlah Pekerjaan
            </h2>
            <p class="num">{{ $jumlahPekerjaan }}</p>
        </div>
    </section>

    {{-- PENCARIAN, STATUS, FILTER --}}
    <section class="mitra-toolbar">
        @if (request()->filled('per_page'))
            <input type="hidden" name="per_page" value="{{ $perPage }}">
        @endif

        <form id="formKoor" method="GET" action="{{ route('admin.datakoor') }}" style="display: contents">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            {!! $hiddenFilter !!}
            <label class="mitra-search">
                <svg>
                    <use href="#i-search" />
                </svg>
                <input id="searchKoor" type="search" name="q" value="{{ $q }}"
                    placeholder="Cari nama, NIP, jabatan, atau nama tim..." autocomplete="off">
            </label>
        </form>

        <x-admin.status-dropdown :options="['semua' => 'Semua', 'active' => 'Active', 'inactive' => 'Inactive']" :current="$status" label="Status" />

        <button type="button" class="outline-btn" id="filterToggle" aria-expanded="false" aria-controls="filterPanel">
            <svg>
                <use href="#i-filter" />
            </svg>
            Filter
            @if ($jumlahFilter > 0)
                <span class="filter-count">{{ $jumlahFilter }}</span>
            @endif
        </button>
    </section>

    {{-- TABEL KOORDINATOR --}}
    <section class="table-card">
        <div class="table-heading">
            <h2>
                <svg>
                    <use href="#i-table" />
                </svg>
                Tabel Ketua Tim
            </h2>

            <div class="table-heading-actions">
                <button type="button" class="outline-btn" id="exportKoor">
                    <span>Export</span>
                    <svg>
                        <use href="#i-export" />
                    </svg>
                </button>

                <a href="{{ route('admin.tambahkoor') }}" class="dark-pill-btn">
                    <span>Tambah Ketua Tim</span>
                    <svg>
                        <use href="#i-plus-circle" />
                    </svg>
                </a>
            </div>
        </div>

        <x-admin.bulk-delete :action="route('admin.koordinator.hapus-massal')" body="koorTableBody" noun="Ketua Tim"
            catatan="Ketua Tim yang sudah pernah memberi tugas tidak akan dihapus." />

        <div class="table-scroll">
            <table class="mitra-table">
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" class="check-mitra" id="selectAll"
                                aria-label="Pilih semua Ketua Tim">
                        </th>
                        <th>Profile</th>
                        <th>Nama</th>
                        <th>NIP / ID</th>
                        <th>Jabatan &amp; Tim</th>
                        <th>Jumlah Pekerjaan</th>
                        <th>Jumlah Mitra</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="koorTableBody">
                    @forelse ($daftarKoordinator as $k)
                        @php
                            $jumlahPekerjaanBaris = (int) $k->jumlah_pekerjaan;
                            $jumlahMitraBaris = (int) $k->jumlah_mitra;
                            $tugas = $pekerjaanPerKoordinator[$k->id] ?? [];
                            $daftarMitraKoor = $mitraPerKoordinator[$k->id] ?? [];
                            $awalMulai = $mulaiPerKoordinator[$k->id] ?? null;
                            $mulaiTeks = $awalMulai
                                ? 'Mulai ' . \Carbon\Carbon::parse($awalMulai)->locale('id')->translatedFormat('j F')
                                : 'Belum ada tugas';

                            $profilKoor = $k->profilKoordinator ?? $k->koordinator;
                            $jabatanKoor = trim((string) ($profilKoor?->jabatan ?? ''));
                            $timKoor = trim(
                                (string) ($profilKoor?->nama_tim ??
                                    ($profilKoor?->tim ?? ($profilKoor?->tim_kerja ?? ''))),
                            );
                            $subInfo =
                                collect([$jabatanKoor, $timKoor])
                                    ->filter()
                                    ->implode('/') ?:
                                'Ketua Tim';
                        @endphp
                        <tr>
                            <td>
                                <input type="checkbox" class="check-mitra row-check" value="{{ $k->id }}"
                                    aria-label="Pilih {{ $k->name }}">
                            </td>

                            <td>
                                <div class="profile-avatar">
                                    {{ strtoupper(substr($k->name, 0, 1)) }}
                                </div>
                            </td>

                            <td>
                                <span class="profile-name">{{ $k->name }}</span>
                            </td>

                            <td class="id-cell">{{ $k->username }}</td>

                            <td>
                                @if ($jabatanKoor !== '' || $timKoor !== '')
                                    <span class="profile-name">{{ $jabatanKoor ?: '-' }}</span>
                                    @if ($timKoor !== '')
                                        <span class="cell-sub">{{ $timKoor }}</span>
                                    @endif
                                @else
                                    <span class="cell-sub">-</span>
                                @endif
                            </td>

                            <td>
                                <span class="profile-name">{{ $jumlahPekerjaanBaris }} pekerjaan</span>
                            </td>

                            <td>
                                <span class="profile-name">{{ $jumlahMitraBaris }} mitra</span>
                            </td>

                            <td>
                                @if ($k->is_active)
                                    <span class="status-badge active">Aktif</span>
                                @else
                                    <span class="status-badge inactive">Tidak Aktif</span>
                                @endif
                            </td>

                            <td class="action-cell">
                                <button type="button" class="action-btn" aria-label="Detail {{ $k->name }}"
                                    aria-haspopup="true" aria-expanded="false" data-nama="{{ $k->name }}"
                                    data-sub="{{ $subInfo }}" data-username="{{ $k->username }}"
                                    data-pekerjaan="{{ $jumlahPekerjaanBaris }}" data-mitra="{{ $jumlahMitraBaris }}"
                                    data-mulai="{{ $mulaiTeks }}" data-tugas="{{ json_encode($tugas) }}"
                                    data-mitra-list="{{ json_encode($daftarMitraKoor) }}"
                                    data-edit-url="{{ Route::has('admin.koordinator.edit') ? route('admin.koordinator.edit', $k->id) : '' }}"
                                    data-delete-url="{{ route('admin.koordinator.destroy', $k->id) }}">
                                    &#8942;
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:24px">
                                @if ($q !== '')
                                    Tidak ada Ketua Tim yang cocok dengan "{{ $q }}".
                                @else
                                    Belum ada Ketua Tim pada status ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <div class="table-footer-left">
                @if ($daftarKoordinator->total() > 0)
                    <span>Menampilkan</span>
                    <x-admin.per-page :current="$perPage" />
                    <span>dari {{ $daftarKoordinator->total() }} Ketua Tim</span>
                @else
                    <span>Tidak ada data</span>
                @endif
            </div>

            @if ($daftarKoordinator->hasPages())
                @php
                    $cur = $daftarKoordinator->currentPage();
                    $last = $daftarKoordinator->lastPage();
                    $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn($p) => $p >= 1 && $p <= $last)
                        ->unique()
                        ->sort()
                        ->values();
                    $prev = null;
                @endphp

                <nav class="page-nav" aria-label="Navigasi halaman">
                    @if ($daftarKoordinator->onFirstPage())
                        <span class="page-btn disabled" aria-disabled="true">&lsaquo;</span>
                    @else
                        <a class="page-btn" href="{{ $daftarKoordinator->previousPageUrl() }}"
                            aria-label="Halaman sebelumnya">&lsaquo;</a>
                    @endif

                    @foreach ($pages as $p)
                        @if ($prev !== null && $p - $prev > 1)
                            <span class="page-dots">...</span>
                        @endif

                        @if ($p === $cur)
                            <span class="page-btn active" aria-current="page">{{ $p }}</span>
                        @else
                            <a class="page-btn" href="{{ $daftarKoordinator->url($p) }}">{{ $p }}</a>
                        @endif

                        @php $prev = $p; @endphp
                    @endforeach

                    @if ($daftarKoordinator->hasMorePages())
                        <a class="page-btn" href="{{ $daftarKoordinator->nextPageUrl() }}"
                            aria-label="Halaman berikutnya">&rsaquo;</a>
                    @else
                        <span class="page-btn disabled" aria-disabled="true">&rsaquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- POPOVER DETAIL KOORDINATOR --}}
    <div class="mitra-popover" id="koorPopover" role="dialog" aria-label="Detail koordinator">
        <div class="pop-hero-card">
            <strong class="pop-hero-name" id="popNama"></strong>

            <div class="pop-hero-sub-row">
                <span class="pop-hero-meta" id="popSubInfo"></span>
                <span class="pop-hero-id" id="popUsername"></span>
            </div>

            <div class="pop-task-wrap">
                <button type="button" class="pop-task-toggle" id="popKoorTaskToggle">
                    <span id="popKoorTaskText">0 Tugas</span>
                    <svg id="popKoorTaskChev" viewBox="0 0 24 24">
                        <path d="M9 6l6 6-6 6" />
                    </svg>
                </button>
                <div class="pop-chips-dark" id="popTugas" hidden title="Klik untuk tutup daftar tugas"></div>
            </div>

            <div class="pop-task-wrap">
                <button type="button" class="pop-task-toggle" id="popKoorMitraToggle">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 21c1-4 4-6 8-6s7 2 8 6" />
                    </svg>
                    <span id="popKoorMitraText">0 Mitra</span>
                    <svg id="popKoorMitraChev" viewBox="0 0 24 24">
                        <path d="M9 6l6 6-6 6" />
                    </svg>
                </button>

                <div class="pop-mitra-box" id="popKoorMitraBox" hidden title="Klik untuk tutup daftar mitra">
                    <div class="pop-mitra-head">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 21c1-4 4-6 8-6s7 2 8 6" />
                        </svg>
                        <span id="popKoorMitraHeadText">0 Mitra</span>
                    </div>
                    <div class="pop-mitra-grid" id="popKoorMitraGrid"></div>
                </div>
            </div>
        </div>

        <div class="pop-bottom-bar">
            <span class="pop-since" id="popMulai"></span>
            <div class="pop-bottom-actions">
                <button type="button" class="pop-circle-del" id="popHapus" title="Hapus Akun"
                    aria-label="Hapus Akun">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
                    </svg>
                </button>
                <button type="button" class="pop-pill-edit" id="popEdit">
                    <span>Edit Akun</span>
                    <svg viewBox="0 0 24 24">
                        <path d="M12 5H7a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5" />
                        <path d="M18.5 3.5a2.1 2.1 0 0 1 3 3L12 16l-4 1 1-4z" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- PANEL FILTER --}}
    <div class="filter-overlay" id="filterOverlay"></div>

    <aside class="filter-panel" id="filterPanel" role="dialog" aria-label="Filter Koordinator" aria-hidden="true">
        @php
            $maksPekerjaan = max(
                (int) ($maksPekerjaan ?? 10),
                (int) request('pekerjaan_min'),
                (int) request('pekerjaan_max'),
            );
            $maksMitra = max((int) ($maksMitra ?? 50), (int) request('mitra_min'), (int) request('mitra_max'));

            $pekerjaanDari = (int) request('pekerjaan_min', 0);
            $pekerjaanSampai = request()->filled('pekerjaan_max') ? (int) request('pekerjaan_max') : $maksPekerjaan;
            $mitraDari = (int) request('mitra_min', 0);
            $mitraSampai = request()->filled('mitra_max') ? (int) request('mitra_max') : $maksMitra;
        @endphp

        <form method="GET" action="{{ route('admin.datakoor') }}" id="filterForm" class="filter-form">
            @if (request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">

            <div class="filter-body">
                <h2 class="filter-title">Filter</h2>

                <x-admin.filter-tugas judul="Bulan" placeholder="Pilih Bulan" nama="bulan" :banyak="false"
                    :dropdown="true" :opsi="$daftarBulan" :dipilih="$bulan !== '' ? [$bulan] : []" />

                <x-admin.filter-tugas judul="Pekerjaan" placeholder="Cari Pekerjaan" :opsi="$daftarTugas"
                    :dipilih="$tugasDipilih" />

                <x-admin.filter-range judul="Rentang Pekerjaan" :max="$maksPekerjaan" :dari="$pekerjaanDari"
                    :sampai="$pekerjaanSampai" nama-dari="pekerjaan_min" nama-sampai="pekerjaan_max" />

                <x-admin.filter-range judul="Rentang Mitra" :max="$maksMitra" :dari="$mitraDari" :sampai="$mitraSampai"
                    nama-dari="mitra_min" nama-sampai="mitra_max" />
            </div>

            <div class="filter-footer">
                <button type="button" class="filter-reset-circle" id="filterReset" title="Reset Filter"
                    aria-label="Reset Filter">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5" />
                    </svg>
                </button>
                <button type="button" class="outline-btn filter-cancel-btn" id="filterCancel">Batal</button>
                <button type="submit" class="dark-pill-btn filter-apply-btn">
                    <span>Terapkan</span>
                    <svg viewBox="0 0 24 24">
                        <path d="M5 12.5l4.5 4.5L19 7.5" />
                    </svg>
                </button>
            </div>
        </form>
    </aside>

    <x-admin.filter-js />
    <x-admin.export-js button="exportKoor" />

    <div class="modal-overlay" id="exportOverlay"></div>

    <div class="export-modal" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="exportTitle"
        aria-hidden="true">
        <form method="GET" action="{{ route('admin.koordinator.export') }}" id="exportForm">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            {!! $hiddenFilter !!}

            <h2 id="exportTitle" class="export-title">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <path d="M17 8l-5-5-5 5" />
                    <path d="M12 3v12" />
                </svg>
                <span>Export Data</span>
            </h2>

            <div class="export-options">
                <label class="export-option">
                    <input type="radio" name="format" value="csv" checked>
                    <span class="export-text">
                        <strong>CSV</strong>
                        <small>Dokumen diekspor dengan format csv</small>
                    </span>
                </label>

                <label class="export-option">
                    <input type="radio" name="format" value="pdf">
                    <span class="export-text">
                        <strong>PDF</strong>
                        <small>Dokumen diekspor dengan format pdf</small>
                    </span>
                </label>
            </div>

            <div class="export-footer">
                <button type="button" class="outline-btn" id="exportCancel">Batal</button>
                <button type="submit" class="dark-pill-btn">Download</button>
            </div>
        </form>
    </div>

    <form id="hapusKoorForm" method="POST" style="display:none">
        @csrf
        @method('DELETE')
    </form>

    @push('scripts')
        <script>
            /* ===== Pencarian otomatis tanpa perlu menekan Enter ===== */
            (function() {
                const input = document.getElementById('searchKoor');
                if (!input || !input.form) return;

                const form = input.form;
                const nilaiAwal = input.value.trim();
                const KUNCI_FOKUS = 'fokusPencarianKoor';
                let timer = null;

                // Kembalikan fokus & posisi kursor setelah reload
                try {
                    if (sessionStorage.getItem(KUNCI_FOKUS) === '1') {
                        sessionStorage.removeItem(KUNCI_FOKUS);
                        input.focus({
                            preventScroll: true
                        });
                        const len = input.value.length;
                        input.setSelectionRange(len, len);
                    }
                } catch (e) {}

                function kirim() {
                    clearTimeout(timer);
                    if (input.value.trim() === nilaiAwal) return;

                    try {
                        sessionStorage.setItem(KUNCI_FOKUS, '1');
                    } catch (e) {}
                    form.submit();
                }

                input.addEventListener('input', () => {
                    clearTimeout(timer);
                    const jeda = input.value.trim() === '' ? 150 : 450;
                    timer = setTimeout(kirim, jeda);
                });

                form.addEventListener('submit', () => {
                    clearTimeout(timer);
                    try {
                        sessionStorage.setItem(KUNCI_FOKUS, '1');
                    } catch (e) {}
                });
            })();

            /* Popover detail koordinator */
            (function() {
                const pop = document.getElementById('koorPopover');
                const tbody = document.getElementById('koorTableBody');
                const toggleTugas = document.getElementById('popKoorTaskToggle');
                const toggleTeks = document.getElementById('popKoorTaskText');
                const toggleChev = document.getElementById('popKoorTaskChev');
                const wadahTugas = document.getElementById('popTugas');

                const toggleMitra = document.getElementById('popKoorMitraToggle');
                const mitraTeks = document.getElementById('popKoorMitraText');
                const mitraChev = document.getElementById('popKoorMitraChev');
                const mitraBox = document.getElementById('popKoorMitraBox');
                const mitraHeadTeks = document.getElementById('popKoorMitraHeadText');
                const mitraGrid = document.getElementById('popKoorMitraGrid');

                let aktif = null;

                function tutup() {
                    pop.classList.remove('open');
                    if (aktif) aktif.setAttribute('aria-expanded', 'false');
                    aktif = null;
                }

                function posisi(btn) {
                    const r = btn.getBoundingClientRect();
                    const gap = 8,
                        margin = 8;
                    const w = pop.offsetWidth,
                        h = pop.offsetHeight;

                    let left = r.left - w - gap;
                    if (left < margin) left = r.right + gap;
                    left = Math.min(left, window.innerWidth - w - margin);
                    left = Math.max(left, margin);

                    let top = r.top;
                    top = Math.min(top, window.innerHeight - h - margin);
                    top = Math.max(top, margin);

                    pop.style.left = left + 'px';
                    pop.style.top = top + 'px';
                }

                function setExpandTugas(bukaDaftar) {
                    toggleTugas.hidden = bukaDaftar;
                    wadahTugas.hidden = !bukaDaftar;
                    if (aktif) posisi(aktif);
                }

                function setExpandMitra(bukaDaftar) {
                    toggleMitra.hidden = bukaDaftar;
                    mitraBox.hidden = !bukaDaftar;
                    if (aktif) posisi(aktif);
                }

                function buka(btn) {
                    if (aktif && aktif !== btn) aktif.setAttribute('aria-expanded', 'false');

                    document.getElementById('popNama').textContent = btn.dataset.nama;
                    document.getElementById('popSubInfo').textContent = btn.dataset.sub || 'Ketua Tim';
                    document.getElementById('popUsername').textContent = btn.dataset.username;
                    document.getElementById('popMulai').textContent = btn.dataset.mulai || 'Belum ada tugas';

                    // Daftar Tugas
                    wadahTugas.innerHTML = '';
                    let tugas = [];
                    try {
                        tugas = JSON.parse(btn.dataset.tugas || '[]');
                    } catch (e) {}

                    if (tugas.length === 0) {
                        toggleTeks.textContent = 'Belum ada tugas';
                        toggleTugas.disabled = true;
                        toggleChev.style.display = 'none';
                    } else {
                        toggleTeks.textContent = '+' + tugas.length + ' Tugas';
                        toggleTugas.disabled = false;
                        toggleChev.style.display = '';
                        tugas.forEach(t => {
                            const chip = document.createElement('span');
                            chip.className = 'pop-chip-dark';
                            chip.textContent = t;
                            wadahTugas.appendChild(chip);
                        });
                    }

                    // Daftar Mitra (grid 2 kolom)
                    mitraGrid.innerHTML = '';
                    let daftarMitra = [];
                    try {
                        daftarMitra = JSON.parse(btn.dataset.mitraList || '[]');
                    } catch (e) {}

                    const jmlMitra = daftarMitra.length || Number(btn.dataset.mitra || 0);
                    if (daftarMitra.length === 0) {
                        mitraTeks.textContent = jmlMitra > 0 ? jmlMitra + ' Mitra' : 'Belum ada mitra';
                        toggleMitra.disabled = true;
                        mitraChev.style.display = 'none';
                    } else {
                        const labelMitra = daftarMitra.length + ' Mitra';
                        mitraTeks.textContent = labelMitra;
                        mitraHeadTeks.textContent = labelMitra;
                        toggleMitra.disabled = false;
                        mitraChev.style.display = '';
                        daftarMitra.forEach(nama => {
                            const span = document.createElement('span');
                            span.className = 'pop-mitra-name';
                            span.textContent = nama;
                            span.title = nama;
                            mitraGrid.appendChild(span);
                        });
                    }

                    aktif = btn;
                    btn.setAttribute('aria-expanded', 'true');
                    pop.classList.add('open');
                    setExpandTugas(false);
                    setExpandMitra(false);
                }

                toggleTugas.addEventListener('click', () => {
                    if (!toggleTugas.disabled) setExpandTugas(true);
                });
                wadahTugas.addEventListener('click', () => setExpandTugas(false));

                toggleMitra.addEventListener('click', () => {
                    if (!toggleMitra.disabled) setExpandMitra(true);
                });
                mitraBox.addEventListener('click', () => setExpandMitra(false));

                tbody.addEventListener('click', e => {
                    const btn = e.target.closest('.action-btn');
                    if (!btn) return;
                    e.stopPropagation();
                    (aktif === btn) ? tutup(): buka(btn);
                });

                document.addEventListener('click', e => {
                    if (aktif && !pop.contains(e.target)) tutup();
                });
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') tutup();
                });
                window.addEventListener('resize', tutup);
                window.addEventListener('scroll', e => {
                    if (aktif && !pop.contains(e.target)) tutup();
                }, true);

                /* Tombol edit & hapus */
                const hapusForm = document.getElementById('hapusKoorForm');

                document.getElementById('popEdit').addEventListener('click', () => {
                    const url = aktif?.dataset.editUrl;
                    if (url) window.location = url;
                });

                document.getElementById('popHapus').addEventListener('click', async () => {
                    const url = aktif?.dataset.deleteUrl;
                    const nama = aktif?.dataset.nama;

                    tutup();
                    if (!url) return;

                    const lanjut = await popup({
                        jenis: 'hapus',
                        judul: 'Hapus akun Ketua Tim?',
                        pesan: 'Akun "' + nama + '" akan dihapus permanen dan tidak bisa dikembalikan.',
                        tombolOk: 'Ya, hapus',
                        tombolBatal: 'Batal'
                    });

                    if (lanjut) {
                        hapusForm.action = url;
                        hapusForm.submit();
                    }
                });
            })();
        </script>
    @endpush
</x-admin.main>
