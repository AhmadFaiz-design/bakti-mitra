@php
    $bulan = $bulan ?? '';
    $daftarBulan = $daftarBulan ?? collect();
    $statusPerMitra = $statusPerMitra ?? [];
@endphp

<x-admin.main>
    {{-- HEADER HALAMAN (tanpa subjudul) --}}
    <x-header judul="Data Mitra" />

    {{-- KARTU STATISTIK --}}
    <section class="stats-mitra stats-mitra-4">
        <div class="card hero">
            <h2>
                <svg>
                    <use href="#i-ring" />
                </svg>
                Presentasi Mitra Bertugas
            </h2>
            <p class="num">{{ $persen }}%</p>
            <div class="progress"><span style="width: {{ $persen }}%"></span></div>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-user" />
                </svg>
                Total Mitra
            </h2>
            <p class="num">{{ $total }}</p>
            <span class="badge">{{ $tersedia }} Tersedia</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-clipboard" />
                </svg>
                Bertugas
            </h2>
            <p class="num">{{ $bertugas }}</p>
            <span class="badge warn">{{ $hampirPenuh }} Hampir Penuh</span>
        </div>

        <div class="card stat">
            <h2>
                <svg>
                    <use href="#i-battery" />
                </svg>
                Penuh
            </h2>
            <p class="num">{{ $penuh }}</p>
        </div>
    </section>

    {{-- PENCARIAN, BULAN, STATUS, FILTER --}}
    <section class="mitra-toolbar">
        {{-- 1. Form Pencarian --}}
        <form method="GET" action="{{ route('admin.datamitra') }}" style="display: contents">
            @if (request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
            @if ($bulan !== '')
                <input type="hidden" name="bulan" value="{{ $bulan }}">
            @endif
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">

            @foreach (['honor_mode', 'honor_jumlah', 'honor_dari', 'honor_sampai', 'wilayah'] as $f)
                @if (request()->filled($f))
                    <input type="hidden" name="{{ $f }}" value="{{ request($f) }}">
                @endif
            @endforeach

            @foreach (array_filter((array) request('tugas', [])) as $t)
                <input type="hidden" name="tugas[]" value="{{ $t }}">
            @endforeach

            <label class="mitra-search">
                <svg>
                    <use href="#i-search" />
                </svg>
                <input id="searchMitra" type="search" name="q" value="{{ $q }}"
                    placeholder="Cari nama, Sobat ID, atau NIK..." autocomplete="off">
            </label>
        </form>


        {{-- 3. Dropdown Status --}}
        <x-admin.status-dropdown :options="[
            'semua' => 'Semua',
            'tersedia' => 'Tersedia',
            'bertugas' => 'Bertugas',
            'penuh' => 'Penuh',
        ]" :current="$status" label="Status" />

        @php
            $tugasDipilih = array_values(array_filter((array) request('tugas', [])));
            $honorMode = request('honor_mode', 'nominal');
            $adaHonor =
                $honorMode === 'nominal'
                    ? request()->filled('honor_jumlah')
                    : request()->filled('honor_dari') || request()->filled('honor_sampai');
            $jumlahFilter =
                (int) $adaHonor + (int) ($bulan !== '') + (int) request()->filled('wilayah') + count($tugasDipilih);
        @endphp

        {{-- 4. Tombol Filter Lanjutan --}}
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

    {{-- TABEL MITRA --}}
    <section class="table-card">
        <div class="table-heading">
            <h2>
                <svg>
                    <use href="#i-table" />
                </svg>
                Tabel Mitra
            </h2>

            <div class="table-heading-actions">
                <button type="button" class="outline-btn" id="exportMitra">
                    <span>Export</span>
                    <svg>
                        <use href="#i-export" />
                    </svg>
                </button>

                <a href="{{ route('admin.tambahmitra') }}" class="dark-pill-btn">
                    <span>Tambah Mitra</span>
                    <svg>
                        <use href="#i-plus-circle" />
                    </svg>
                </a>
            </div>
        </div>

        <x-admin.bulk-delete :action="route('admin.mitra.hapus-massal')" body="mitraTableBody" noun="mitra"
            catatan="Akun yang sudah memiliki data kontrak tidak akan dihapus." />

        <div class="table-scroll">
            <table class="mitra-table">
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" class="check-mitra" id="selectAll" aria-label="Pilih semua mitra">
                        </th>
                        <th>Profile</th>
                        <th>Nama</th>
                        <th>Wilayah</th>
                        <th>Sobat ID</th>
                        <th>NIK</th>
                        <th>Total Honor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="mitraTableBody">
                    @forelse ($daftarMitra as $mitra)
                        <tr data-status="{{ $mitra->user->is_active ? 'active' : 'inactive' }}"
                            data-name="{{ strtolower($mitra->user->name) }}"
                            data-honor="{{ $mitra->pekerjaan_sum_jumlah ?? 0 }}">

                            <td>
                                <input type="checkbox" class="check-mitra row-check" value="{{ $mitra->id }}"
                                    aria-label="Pilih {{ $mitra->user->name }}">
                            </td>

                            <td>
                                <div class="profile-avatar">
                                    {{ strtoupper(substr($mitra->user->name, 0, 1)) }}
                                </div>
                            </td>

                            <td>
                                <span class="profile-name">{{ $mitra->user->name }}</span>
                            </td>

                            <td><span class="profile-name">{{ $mitra->wilayah }}</span></td>

                            <td class="id-cell">{{ $mitra->user->username }}</td>

                            <td class="id-cell">{{ $mitra->nik }}</td>

                            <td class="honor-cell">
                                Rp {{ number_format($mitra->pekerjaan_sum_jumlah ?? 0, 0, ',', '.') }}
                            </td>

                            <td>
                                @php $st = $statusPerMitra[$mitra->id] ?? $mitra->status_ketersediaan; @endphp
                                <span class="status-badge {{ $st['key'] }}">{{ $st['label'] }}</span>
                            </td>

                            @php
                                $tugas = $tugasPerMitra[$mitra->id] ?? [];
                                $urlEdit = Route::has('admin.mitra.edit') ? route('admin.mitra.edit', $mitra->id) : '';
                                $urlHapus = Route::has('admin.mitra.destroy')
                                    ? route('admin.mitra.destroy', $mitra->id)
                                    : '';
                            @endphp

                            <td class="action-cell">
                                <button type="button" class="action-btn" aria-label="Aksi {{ $mitra->user->name }}"
                                    aria-haspopup="true" aria-expanded="false" data-nama="{{ $mitra->user->name }}"
                                    data-sobat="{{ $mitra->user->username }}"
                                    data-honor="Rp {{ number_format($mitra->pekerjaan_sum_jumlah ?? 0, 0, ',', '.') }}"
                                    data-tugas="{{ json_encode($tugas) }}" data-wilayah="{{ $mitra->wilayah }}"
                                    data-edit-url="{{ $urlEdit }}" data-delete-url="{{ $urlHapus }}">
                                    &#8942;
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:24px">
                                @if ($q !== '')
                                    Tidak ada mitra yang cocok dengan "{{ $q }}".
                                @else
                                    Belum ada data mitra pada filter ini.
                                    <a href="{{ route('admin.mitra.import') }}">Import dari Excel</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <div class="table-footer-left">
                @if ($daftarMitra->total() > 0)
                    <span>Menampilkan</span>
                    <x-admin.per-page :current="$perPage" />
                    <span>dari {{ $daftarMitra->total() }} Mitra</span>
                @else
                    <span>Tidak ada data</span>
                @endif
            </div>

            @if ($daftarMitra->hasPages())
                @php
                    $cur = $daftarMitra->currentPage();
                    $last = $daftarMitra->lastPage();
                    $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn($p) => $p >= 1 && $p <= $last)
                        ->unique()
                        ->sort()
                        ->values();
                    $prev = null;
                @endphp

                <nav class="page-nav" aria-label="Navigasi halaman">
                    @if ($daftarMitra->onFirstPage())
                        <span class="page-btn disabled" aria-disabled="true">&lsaquo;</span>
                    @else
                        <a class="page-btn" href="{{ $daftarMitra->previousPageUrl() }}"
                            aria-label="Halaman sebelumnya">&lsaquo;</a>
                    @endif

                    @foreach ($pages as $p)
                        @if ($prev !== null && $p - $prev > 1)
                            <span class="page-dots">...</span>
                        @endif

                        @if ($p === $cur)
                            <span class="page-btn active" aria-current="page">{{ $p }}</span>
                        @else
                            <a class="page-btn" href="{{ $daftarMitra->url($p) }}">{{ $p }}</a>
                        @endif

                        @php $prev = $p; @endphp
                    @endforeach

                    @if ($daftarMitra->hasMorePages())
                        <a class="page-btn" href="{{ $daftarMitra->nextPageUrl() }}"
                            aria-label="Halaman berikutnya">&rsaquo;</a>
                    @else
                        <span class="page-btn disabled" aria-disabled="true">&rsaquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- POPOVER AKSI MITRA --}}
    <div class="mitra-popover" id="mitraPopover" role="dialog" aria-label="Detail mitra">
        <div class="pop-field">
            <span class="pop-label">Name</span>
            <strong class="pop-name" id="popNama"></strong>
        </div>

        <div class="pop-row">
            <div class="pop-field">
                <span class="pop-label">Sobat ID</span>
                <strong class="pop-value" id="popSobat"></strong>
            </div>
            <div class="pop-field">
                <span class="pop-label">Total Honor</span>
                <strong class="pop-value" id="popHonor"></strong>
            </div>
        </div>

        <div class="pop-field">
            <span class="pop-label">Wilayah</span>
            <div class="pop-value" id="popWilayah"></div>
        </div>

        <div class="pop-field">
            <span class="pop-label">Tugas</span>
            <div class="pop-chips" id="popTugas"></div>
        </div>

        <div class="pop-field">
            <span class="pop-label">Aksi</span>
            <div class="pop-actions">
                <button type="button" class="pop-btn pop-btn-del" id="popHapus">
                    Hapus Akun Mitra
                    <svg viewBox="0 0 24 24">
                        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
                    </svg>
                </button>
                <button type="button" class="pop-btn pop-btn-edit" id="popEdit">
                    Edit Akun Mitra
                    <svg viewBox="0 0 24 24">
                        <path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- PANEL FILTER --}}
    <div class="filter-overlay" id="filterOverlay"></div>

    <aside class="filter-panel" id="filterPanel" role="dialog" aria-label="Filter Mitra" aria-hidden="true">
        @php
            $opsiWilayah = $daftarWilayah ?? ['Kota Kendari', 'Kab. Konawe Kepulauan'];
            $opsiTugas = $daftarTugas ?? ['Susenas', 'Seruti'];

            $parseRp = fn($v) => (int) preg_replace('/\D/', '', (string) $v);
            $modeRentang = request('honor_mode') === 'rentang';
            $honorDari = $modeRentang && request()->filled('honor_dari') ? $parseRp(request('honor_dari')) : 0;
            $honorSampai = $modeRentang && request()->filled('honor_sampai') ? $parseRp(request('honor_sampai')) : null;
            $honorBatas = max((int) ($honorMaks ?? 3500000), $honorDari, (int) $honorSampai);
            $honorSampai ??= $honorBatas;
        @endphp

        <form method="GET" action="{{ route('admin.datamitra') }}" id="filterForm" class="filter-form">
            @if (request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="honor_mode" value="rentang" id="honorMode">

            <div class="filter-body">
                <h2 class="filter-title">Filter</h2>

                <x-admin.filter-wilayah :opsi="$opsiWilayah" :dipilih="request('wilayah')" />

                <x-admin.filter-tugas judul="Bulan" placeholder="Pilih Bulan" nama="bulan" :banyak="false"
                    :dropdown="true" :opsi="$daftarBulan" :dipilih="$bulan !== '' ? [$bulan] : []" />

                <x-admin.filter-tugas judul="Pekerjaan" placeholder="Cari Pekerjaan" :opsi="$opsiTugas"
                    :dipilih="$tugasDipilih" />

                <x-admin.filter-range judul="Rentang Honor" :max="$honorBatas" :dari="$honorDari" :sampai="$honorSampai"
                    nama-dari="honor_dari" nama-sampai="honor_sampai" :step="10000" :rupiah="true"
                    mode-id="honorMode" />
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
    <x-admin.export-js button="exportMitra" />

    {{-- MODAL EXPORT --}}
    <div class="modal-overlay" id="exportOverlay"></div>

    <div class="export-modal" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="exportTitle"
        aria-hidden="true">
        <form method="GET" action="{{ route('admin.mitra.export') }}" id="exportForm">
            @if ($bulan !== '')
                <input type="hidden" name="bulan" value="{{ $bulan }}">
            @endif
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            @foreach (['honor_mode', 'honor_jumlah', 'honor_dari', 'honor_sampai', 'wilayah'] as $f)
                @if (request()->filled($f))
                    <input type="hidden" name="{{ $f }}" value="{{ request($f) }}">
                @endif
            @endforeach
            @foreach (array_filter((array) request('tugas', [])) as $t)
                <input type="hidden" name="tugas[]" value="{{ $t }}">
            @endforeach

            <h2 id="exportTitle" class="export-title">Export Data Mitra</h2>
            <p class="export-sub">Data yang diexport berdasarkan hasil filter</p>

            <div class="export-options">
                <label class="export-option">
                    <input type="radio" name="format" value="csv" checked>
                    <svg class="export-icon" viewBox="0 0 32 32">
                        <path d="M8 3h11l7 7v19H8zM19 3v7h7" />
                        <text x="16" y="25" text-anchor="middle" font-size="7" font-weight="600"
                            fill="currentColor" stroke="none">CSV</text>
                    </svg>
                    <span class="export-text">
                        <strong>CSV</strong>
                        <small>Dokumen diekspor dengan format CSV</small>
                    </span>
                    <span class="export-radio"></span>
                </label>

                <label class="export-option">
                    <input type="radio" name="format" value="pdf">
                    <svg class="export-icon" viewBox="0 0 32 32">
                        <path d="M8 3h11l7 7v19H8zM19 3v7h7" />
                        <text x="16" y="25" text-anchor="middle" font-size="7" font-weight="600"
                            fill="currentColor" stroke="none">PDF</text>
                    </svg>
                    <span class="export-text">
                        <strong>PDF</strong>
                        <small>Dokumen diekspor dengan format PDF</small>
                    </span>
                    <span class="export-radio"></span>
                </label>
            </div>

            <div class="export-footer">
                <button type="button" class="btn-cancel" id="exportCancel">Cancel</button>
                <button type="submit" class="btn-apply">Download</button>
            </div>
        </form>
    </div>

    <form id="hapusMitraForm" method="POST" style="display:none">
        @csrf
        @method('DELETE')
    </form>

    @push('scripts')
        <script>
            /* ===== Pencarian otomatis tanpa perlu menekan Enter ===== */
            (function() {
                const input = document.getElementById('searchMitra');
                if (!input || !input.form) return;

                const form = input.form;
                const nilaiAwal = input.value.trim();
                const KUNCI_FOKUS = 'fokusPencarianMitra';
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
            /* Popover aksi mitra */
            (function() {
                const pop = document.getElementById('mitraPopover');
                const tbody = document.getElementById('mitraTableBody');
                const hapusForm = document.getElementById('hapusMitraForm');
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

                function buka(btn) {
                    if (aktif && aktif !== btn) {
                        aktif.setAttribute('aria-expanded', 'false');
                    }

                    document.getElementById('popNama').textContent = btn.dataset.nama;
                    document.getElementById('popWilayah').textContent = btn.dataset.wilayah;
                    document.getElementById('popSobat').textContent = btn.dataset.sobat;
                    document.getElementById('popHonor').textContent = btn.dataset.honor;

                    const wadah = document.getElementById('popTugas');
                    wadah.innerHTML = '';
                    let tugas = [];
                    try {
                        tugas = JSON.parse(btn.dataset.tugas || '[]');
                    } catch (e) {}
                    if (tugas.length === 0) {
                        const kosong = document.createElement('span');
                        kosong.className = 'pop-empty';
                        kosong.textContent = 'Belum ada tugas';
                        wadah.appendChild(kosong);
                    } else {
                        tugas.forEach(t => {
                            const chip = document.createElement('span');
                            chip.className = 'pop-chip';
                            chip.textContent = t;
                            wadah.appendChild(chip);
                        });
                    }

                    aktif = btn;
                    btn.setAttribute('aria-expanded', 'true');
                    pop.classList.add('open');
                    posisi(btn);
                }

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

                document.getElementById('popEdit').addEventListener('click', () => {
                    const url = aktif?.dataset.editUrl;
                    if (url) {
                        window.location = url;
                        return;
                    }
                    tutup();
                    popup({
                        jenis: 'info',
                        judul: 'Belum tersedia',
                        pesan: 'Halaman edit mitra belum dibuat.'
                    });
                });

                document.getElementById('popHapus').addEventListener('click', async e => {
                    e.stopPropagation();

                    const url = aktif?.dataset.deleteUrl;
                    const nama = aktif?.dataset.nama ?? 'mitra ini';

                    tutup();

                    if (!url) {
                        if (typeof popup === 'function') {
                            popup({
                                jenis: 'info',
                                judul: 'Belum tersedia',
                                pesan: 'Fitur hapus mitra belum dibuat.'
                            });
                        } else {
                            alert('Fitur hapus mitra belum dibuat.');
                        }
                        return;
                    }

                    const teks = 'Akun "' + nama + '" akan dihapus permanen dan tidak bisa dikembalikan.';
                    const lanjut = typeof popup === 'function' ?
                        await popup({
                            jenis: 'hapus',
                            judul: 'Hapus akun mitra?',
                            pesan: teks,
                            tombolOk: 'Ya, hapus',
                            tombolBatal: 'Batal'
                        }) :
                        confirm(teks);

                    if (lanjut) {
                        hapusForm.action = url;
                        hapusForm.submit();
                    }
                });
            })();
        </script>
    @endpush

    @if (session('gagal'))
        <div id="popupGagal" role="alertdialog" aria-modal="true" aria-labelledby="popupGagalJudul"
            style="position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:9999;padding:16px">
            <div
                style="background:#fff;color:#17261f;border-radius:16px;max-width:400px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.25)">
                <div
                    style="width:56px;height:56px;margin:0 auto 14px;border-radius:50%;background:#fdecea;color:#b3261e;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700">
                    !</div>
                <h3 id="popupGagalJudul" style="margin:0 0 8px;font-size:18px">Tidak berhasil</h3>
                <p style="margin:0 0 20px;font-size:14px;color:#5f7068">{{ session('gagal') }}</p>
                <button type="button" id="popupGagalTutup"
                    style="padding:10px 28px;font-size:15px;font-weight:600;color:#fff;background:#b3261e;border:0;border-radius:10px;cursor:pointer">
                    OK
                </button>
            </div>
        </div>

        @push('scripts')
            <script>
                (function() {
                    const popup = document.getElementById('popupGagal');
                    const tutup = () => popup && popup.remove();
                    document.getElementById('popupGagalTutup').addEventListener('click', tutup);
                    popup.addEventListener('click', e => {
                        if (e.target === popup) tutup();
                    });
                    document.addEventListener('keydown', e => {
                        if (e.key === 'Escape') tutup();
                    });
                })();
            </script>
        @endpush
    @endif
</x-admin.main>
