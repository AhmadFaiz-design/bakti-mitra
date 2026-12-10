@php
    $hargaSatuan = (int) $penugasan->harga_satuan;
    $honorBulanMitra = $honorBulanMitra ?? [];
    $batasBulanMitra = $batasBulanMitra ?? [];
    $batasExistingMitra = $batasExistingMitra ?? [];
    $pulsaBulanMitra = $pulsaBulanMitra ?? [];
    $roPulsaOtomatis = $roPulsaOtomatis ?? null;
    $daftarRoPulsa = $daftarRoPulsa ?? [];

    $fmtVol = fn(float $v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') ?: '0';

    $targetVolume =
        $penugasan->total_volume !== null && (float) $penugasan->total_volume > 0
            ? round((float) $penugasan->total_volume, 2)
            : null;
    $assignedVolume = round((float) $penugasan->pekerjaan->sum('volume'), 2);
    $sisaVolume = $targetVolume !== null ? round(max(0, $targetVolume - $assignedVolume), 2) : null;

    $mulai = $penugasan->tanggal_mulai ? \Carbon\Carbon::parse($penugasan->tanggal_mulai)->format('d/m/Y') : '-';
    $selesai = $penugasan->tanggal_selesai ? \Carbon\Carbon::parse($penugasan->tanggal_selesai)->format('d/m/Y') : '-';
    $periodeKontrak = $penugasan->tanggal_mulai
        ? \Carbon\Carbon::parse($penugasan->tanggal_mulai)->locale('id')->translatedFormat('F Y')
        : '-';

    $totalPetugas = $penugasan->pekerjaan->count();
    $totalHonor = (int) $penugasan->pekerjaan->sum('jumlah');
    $adaUnlocked = $penugasan->pekerjaan->contains(
        fn($p) => !((bool) $p->honor_dibayar || (bool) ($p->kontrak?->cek_kontrak || $p->kontrak?->cek_spj)),
    );
@endphp

<x-dynamic-component :component="$layout">
    <x-slot:titlex>Assign Petugas</x-slot:titlex>

    <div class="create-page assign-page">
        {{-- HEADER HALAMAN (tanpa subjudul) --}}
        <x-header judul="Assign Petugas" />

        @if ($errors->any())
            <div role="alert" class="form-alert-error">
                <b>Penugasan petugas belum bisa disimpan:</b>
                <ul>
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- RINGKASAN TUGAS --}}
        <section class="form-card">
            <div class="form-card-head">
                <h2 class="form-card-heading">
                    <svg viewBox="0 0 24 24">
                        <rect x="6" y="4" width="12" height="17" rx="2.5" />
                        <path d="M9.5 4V3a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1" />
                        <path d="M9 10h6M9 14h4" />
                    </svg>
                    Detail Tugas
                </h2>
                @if ($penugasan->ro)
                    <span class="status-badge active">RO: {{ $penugasan->ro }}</span>
                @endif
            </div>

            <div class="summary-grid">
                <div class="summary-item">
                    <span>Uraian Pekerjaan</span>
                    <strong>{{ $penugasan->uraian_pekerjaan }}</strong>
                </div>
                <div class="summary-item">
                    <span>Sebagai</span>
                    <strong>{{ $penugasan->sebagai ?: '-' }}</strong>
                </div>
                <div class="summary-item">
                    <span>Ketua Tim</span>
                    <strong>{{ $penugasan->koordinator?->name ?? '-' }}</strong>
                </div>
                <div class="summary-item">
                    <span>Periode</span>
                    <strong>{{ $mulai }} s.d. {{ $selesai }}</strong>
                </div>
                <div class="summary-item">
                    <span>Tarif / Satuan</span>
                    <strong>Rp {{ number_format($hargaSatuan, 0, ',', '.') }} / {{ $penugasan->satuan }}</strong>
                </div>
                <div class="summary-item">
                    <span>KRO &amp; RO Pulsa</span>
                    <strong>{{ $penugasan->kro_ro ?: '-' }} &middot; {{ $roPulsaOtomatis ?: 'Belum diset' }}</strong>
                </div>
                <div class="summary-item">
                    <span>Target Total Volume</span>
                    <strong>
                        {{ $targetVolume !== null ? $fmtVol($targetVolume) . ' ' . $penugasan->satuan : 'Belum ditentukan' }}
                    </strong>
                </div>
                <div class="summary-item">
                    <span>Sudah Diassign &amp; Sisa</span>
                    <strong>
                        {{ $fmtVol($assignedVolume) }} {{ $penugasan->satuan }} ({{ $totalPetugas }} Mitra)
                        @if ($targetVolume !== null)
                            @if (abs($assignedVolume - $targetVolume) <= 0.001)
                                &middot; <span style="color:#166534">Pas</span>
                            @elseif ($assignedVolume < $targetVolume)
                                &middot; <span style="color:#92400E">Kurang
                                    {{ $fmtVol($targetVolume - $assignedVolume) }}</span>
                            @else
                                &middot; <span style="color:#B3261E">Lebih
                                    {{ $fmtVol($assignedVolume - $targetVolume) }}</span>
                            @endif
                        @endif
                    </strong>
                </div>
                <div class="summary-item">
                    <span>Total Honor Terassign</span>
                    <strong>Rp {{ number_format($totalHonor, 0, ',', '.') }}</strong>
                </div>
            </div>
        </section>

        {{-- FORM ASSIGN PETUGAS BARU --}}
        <section class="form-card">
            <h2 class="form-card-heading" style="margin-bottom:6px">
                <svg viewBox="0 0 24 24">
                    <circle cx="10" cy="8" r="3.5" />
                    <path d="M3 20c.8-3.5 3.4-5.2 7-5.2 1.6 0 3 .4 4.1 1" />
                    <path d="M17.5 13v6M14.5 16h6" />
                </svg>
                Tambah / Assign Petugas Baru
            </h2>
            <p class="form-card-sub">
                Centang mitra, pilih penerima paket data/pulsa (maksimal 1x di bulan {{ $periodeKontrak }}), lalu
                isi volume masing-masing.
                @if ($targetVolume !== null)
                    Total volume seluruh petugas harus pas <b>{{ $fmtVol($targetVolume) }}
                        {{ $penugasan->satuan }}</b>.
                @endif
            </p>

            @if ($mitraTersedia->isEmpty())
                <div class="picker">
                    <p class="picker-empty" style="margin:0">
                        @if ($totalPetugas > 0)
                            Semua mitra aktif sudah ditugaskan ke tugas ini.
                        @elseif ($role === 'admin')
                            Belum ada mitra aktif.
                            <a href="{{ route('admin.tambahmitra') }}">Tambah mitra</a> atau
                            <a href="{{ route('admin.mitra.import') }}">import dari Excel</a>.
                        @else
                            Belum ada mitra aktif yang tersedia untuk ditugaskan.
                        @endif
                    </p>
                </div>
                <div class="form-navigation">
                    <a href="{{ route($routes['index']) }}" class="outline-btn btn-link">
                        <svg viewBox="0 0 24 24">
                            <path d="M15 6l-6 6 6 6" />
                        </svg>
                        <span>Kembali</span>
                    </a>
                </div>
            @else
                <form id="assignForm" action="{{ route($routes['assignSimpan'], $penugasan) }}" method="POST">
                    @csrf

                    <div class="ro-pulsa-box">
                        @if ($roPulsaOtomatis)
                            <span>
                                RO Paket Data / Pulsa (otomatis dari KRO <b>{{ $penugasan->kro_ro }}</b>):
                                <strong>{{ $roPulsaOtomatis }}</strong>
                            </span>
                            <input type="hidden" name="ro_paket_data_pulsa" value="{{ $roPulsaOtomatis }}">
                        @else
                            <span>RO Paket Data / Pulsa (KRO belum dipilih / belum cocok otomatis):</span>
                            <select name="ro_paket_data_pulsa" aria-label="Pilih RO Paket Data / Pulsa">
                                <option value="">Pilih RO Pulsa (opsional)</option>
                                @foreach ($daftarRoPulsa as $opsi)
                                    <option value="{{ $opsi }}" @selected(old('ro_paket_data_pulsa') === $opsi)>
                                        {{ $opsi }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    @if ($targetVolume !== null)
                        <div class="vol-quota-bar">
                            <div class="vol-quota-stats">
                                <span>Target Tugas: <strong>{{ $fmtVol($targetVolume) }}
                                        {{ $penugasan->satuan }}</strong></span>
                                <span>Terassign: <strong>{{ $fmtVol($assignedVolume) }}
                                        {{ $penugasan->satuan }}</strong></span>
                                <span>Diinput Baru: <strong id="volBaruPreview">0</strong>
                                    {{ $penugasan->satuan }}</span>
                                <span>Total: <strong id="volTotalPreview">{{ $fmtVol($assignedVolume) }}</strong> /
                                    {{ $fmtVol($targetVolume) }} {{ $penugasan->satuan }}</span>
                            </div>
                            <span class="vol-status-pill kurang" id="volStatusBadge"></span>
                        </div>
                    @endif

                    <div class="picker">
                        <div class="picker-bar">
                            <input type="search" id="cariMitra" placeholder="Cari nama, Sobat ID, atau wilayah..."
                                autocomplete="off">

                            <div class="mass-vol-box" title="Opsional: isi volume sama ke semua baris yang dicentang">
                                <input type="text" id="volumeMassal" inputmode="decimal" placeholder="Vol. default">
                                <button type="button" class="mass-vol-btn" id="terapkanMassal">Terapkan ke
                                    dipilih</button>
                            </div>

                            <label>
                                <input type="checkbox" id="pilihSemuaMitra"> Pilih semua tampil
                            </label>
                            <span id="jumlahDipilih" class="picker-count">0 dipilih</span>
                        </div>

                        <div class="terpilih" id="boxTerpilih" hidden>
                            <div class="terpilih-head">
                                <span>Mitra terpilih (klik &times; untuk membatalkan)</span>
                                <strong id="totalHonorBaru" class="terpilih-total">Total tambahan honor: Rp 0</strong>
                            </div>
                            <div class="terpilih-daftar" id="daftarTerpilih"></div>
                        </div>

                        <div class="picker-list" id="assignList">
                            @foreach ($mitraTersedia as $m)
                                @php
                                    $checkedOld = in_array($m->id, (array) old('mitra_id', []));
                                    $pulsaCheckedOld = in_array($m->id, (array) old('pulsa_mitra_id', []));
                                    $volOld = old('volumes.' . $m->id, '');
                                    $honorSaatIni = (int) ($honorBulanMitra[$m->id] ?? 0);
                                    $batasMitra =
                                        (int) ($batasBulanMitra[$m->id] ??
                                            \App\Support\BatasHonor::untukPeran($m->wilayah, $penugasan->sebagai));
                                    $sisaKuota = max(0, $batasMitra - $honorSaatIni);
                                    $infoPulsa = $pulsaBulanMitra[$m->id] ?? null;
                                @endphp
                                <div class="assign-row {{ $checkedOld ? 'selected' : '' }}"
                                    data-search="{{ strtolower($m->user->name . ' ' . $m->user->username . ' ' . ($m->wilayah ?? '')) }}"
                                    data-nama="{{ $m->user->name }}" data-honor-bulan="{{ $honorSaatIni }}"
                                    data-batas="{{ $batasMitra }}">
                                    <input type="checkbox" id="mitra_{{ $m->id }}" class="assign-check"
                                        name="mitra_id[]" value="{{ $m->id }}" @checked($checkedOld)>

                                    <label for="mitra_{{ $m->id }}" class="assign-mitra-label">
                                        <span>{{ $m->user->name }}</span>
                                        <small>{{ $m->user->username }}@if ($m->wilayah)
                                                &middot; {{ $m->wilayah }}
                                            @endif
                                        </small>
                                        @if ($batasMitra > 0 && $honorSaatIni >= $batasMitra)
                                            <span class="kuota-badge penuh">
                                                Kuota Penuh (Rp {{ number_format($honorSaatIni, 0, ',', '.') }} / Maks
                                                Rp {{ number_format($batasMitra, 0, ',', '.') }})
                                            </span>
                                        @elseif ($honorSaatIni > 0)
                                            <span class="kuota-badge sisa">
                                                Terpakai Rp {{ number_format($honorSaatIni, 0, ',', '.') }} &middot;
                                                Sisa Rp {{ number_format($sisaKuota, 0, ',', '.') }} (Maks Rp
                                                {{ number_format($batasMitra, 0, ',', '.') }})
                                            </span>
                                        @else
                                            <span class="kuota-badge aman">
                                                Maks Batas: Rp {{ number_format($batasMitra, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </label>

                                    <div class="assign-pulsa-wrap">
                                        @if ($infoPulsa)
                                            <span class="pulsa-locked-badge"
                                                title="Sudah mendapat pulsa di tugas: {{ $infoPulsa['uraian'] }}">
                                                Sudah dapat pulsa
                                                <small>{{ \Illuminate\Support\Str::limit($infoPulsa['uraian'], 22) }}</small>
                                            </span>
                                        @else
                                            <label class="pulsa-check-label">
                                                <input type="checkbox" name="pulsa_mitra_id[]"
                                                    value="{{ $m->id }}" class="assign-pulsa-check"
                                                    @checked($pulsaCheckedOld)>
                                                <span>Dapat Pulsa</span>
                                            </label>
                                        @endif
                                    </div>

                                    <div class="assign-vol-wrap">
                                        <input type="text" name="volumes[{{ $m->id }}]"
                                            class="assign-vol-input" inputmode="decimal" placeholder="Volume"
                                            value="{{ $volOld }}"
                                            aria-label="Volume untuk {{ $m->user->name }}">
                                        <span class="assign-satuan">{{ $penugasan->satuan }}</span>
                                    </div>

                                    <div class="assign-honor-wrap">
                                        <div class="assign-honor" data-row-honor>Rp 0</div>
                                        <small class="kuota-warn" data-row-warn hidden></small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div id="assignQuotaWarn" role="status" class="form-alert-warn" hidden></div>
                    <div id="assignErrorClient" role="alert" class="form-alert-error form-alert-inline" hidden>
                    </div>

                    <div class="form-navigation">
                        <a href="{{ route($routes['index']) }}" class="outline-btn btn-link">
                            <svg viewBox="0 0 24 24">
                                <path d="M15 6l-6 6 6 6" />
                            </svg>
                            <span>Kembali</span>
                        </a>

                        @if ($targetVolume !== null)
                            <button type="submit" name="simpan_sementara" value="1" class="outline-btn">
                                <span>Assign Sementara</span>
                            </button>
                        @endif

                        <button type="submit" class="dark-pill-btn">
                            <span>Assign Petugas</span>
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 8.5v7M8.5 12h7" />
                            </svg>
                        </button>
                    </div>
                </form>
            @endif
        </section>

        {{-- DAFTAR PETUGAS YANG SUDAH DITUGASKAN --}}
        <section class="form-card">
            <div class="form-card-head">
                <h2 class="form-card-heading">
                    <svg viewBox="0 0 24 24">
                        <circle cx="9" cy="8" r="3.5" />
                        <path d="M2 20c.6-3.5 3.2-5.5 7-5.5s6.4 2 7 5.5" />
                        <path d="M15.5 4.8a3.5 3.5 0 010 6.4M18 14.8c2 .7 3.6 2.4 4 5.2" />
                    </svg>
                    Petugas yang Sudah Ditugaskan ({{ $totalPetugas }})
                </h2>
            </div>

            {{-- Form massal terpisah di luar tabel agar tidak nested dengan form hapus per baris --}}
            <form method="POST" action="{{ route($routes['petugasUpdateMassal'], $penugasan) }}"
                id="existingPetugasForm" style="display:none">
                @csrf
                @method('PUT')
            </form>

            <div class="table-scroll">
                <table class="mitra-table assign-petugas-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Mitra</th>
                            <th>Pulsa</th>
                            <th>Volume ({{ $penugasan->satuan }})</th>
                            <th>Honor</th>
                            <th>Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penugasan->pekerjaan as $i => $p)
                            @php
                                $mitra = $p->kontrak?->mitra;
                                $user = $mitra?->user;
                                $nama = $user?->name ?? '-';
                                $dibayar = (bool) $p->honor_dibayar;
                                $diverifikasi = (bool) ($p->kontrak?->cek_kontrak || $p->kontrak?->cek_spj);
                                $terkunci = $dibayar || $diverifikasi;
                                $volVal = rtrim(rtrim(number_format((float) $p->volume, 2, '.', ''), '0'), '.');
                                $totalBulanIni = $mitra
                                    ? (int) ($honorBulanMitra[$mitra->id] ?? $p->jumlah)
                                    : (int) $p->jumlah;
                                $batasMitraExisting = $mitra
                                    ? (int) ($batasExistingMitra[$mitra->id] ??
                                        \App\Support\BatasHonor::untukPeran($mitra->wilayah, $penugasan->sebagai))
                                    : \App\Support\BatasHonor::PENDATAAN_KENDARI;
                                $infoPulsaExisting = $mitra ? $pulsaBulanMitra[$mitra->id] ?? null : null;
                                $sudahPulsaLain =
                                    $infoPulsaExisting && (int) $infoPulsaExisting['pekerjaan_id'] !== (int) $p->id;
                            @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <span class="profile-name">{{ $nama }}</span>
                                    <span class="cell-sub">
                                        {{ $user?->username ?? '-' }}@if ($mitra?->wilayah)
                                            &middot; {{ $mitra->wilayah }}
                                        @endif
                                    </span>
                                    @if ($batasMitraExisting > 0 && $totalBulanIni > $batasMitraExisting)
                                        <span class="cell-sub lock-note">
                                            Total bulan ini: Rp {{ number_format($totalBulanIni, 0, ',', '.') }}
                                            (Maks Rp {{ number_format($batasMitraExisting, 0, ',', '.') }})
                                        </span>
                                    @endif
                                    @if ($diverifikasi)
                                        <span class="cell-sub lock-note">Kontrak sudah diverifikasi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sudahPulsaLain)
                                        <span class="pulsa-locked-badge"
                                            title="Sudah menerima pulsa di tugas: {{ $infoPulsaExisting['uraian'] }}">
                                            Sudah di tugas lain
                                            <small>{{ \Illuminate\Support\Str::limit($infoPulsaExisting['uraian'], 20) }}</small>
                                        </span>
                                    @else
                                        <label class="pulsa-check-label">
                                            <input type="checkbox" form="existingPetugasForm"
                                                name="pulsa[{{ $p->id }}]" value="1"
                                                @checked($p->paket_data_pulsa) @disabled($terkunci)>
                                            <span>{{ $p->paket_data_pulsa ? 'Ya' : 'Tidak' }}</span>
                                        </label>
                                        @if ($p->paket_data_pulsa && $p->ro_paket_data_pulsa)
                                            <span class="cell-sub">RO: {{ $p->ro_paket_data_pulsa }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <div class="inline-vol-form">
                                        <input type="text" form="existingPetugasForm"
                                            name="volumes[{{ $p->id }}]" value="{{ $volVal }}"
                                            inputmode="decimal" class="existing-vol-input"
                                            data-target="honor_{{ $p->id }}" data-nama="{{ $nama }}"
                                            @disabled($terkunci) aria-label="Volume {{ $nama }}">
                                    </div>
                                </td>
                                <td class="honor-cell" id="honor_{{ $p->id }}">
                                    Rp {{ number_format($p->jumlah ?? 0, 0, ',', '.') }}
                                </td>
                                <td>
                                    @if ($bisaKelolaBayar)
                                        <label class="inline-bayar">
                                            <input type="checkbox" class="bayar-petugas-check"
                                                data-url="{{ route($routes['pekerjaanBayar'], $p) }}"
                                                @checked($dibayar)>
                                            @if ($dibayar)
                                                <span class="status-badge active">Sudah Dibayar</span>
                                            @else
                                                <span class="status-badge pending">Belum Dibayar</span>
                                            @endif
                                        </label>
                                    @else
                                        @if ($dibayar)
                                            <span class="status-badge active">Sudah Dibayar</span>
                                        @else
                                            <span class="status-badge pending">Belum Dibayar</span>
                                        @endif
                                    @endif

                                    @if ($dibayar && $p->dibayar_pada)
                                        <span class="cell-sub">{{ $p->dibayar_pada->format('d/m/Y H:i') }}</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap">
                                    <form method="POST"
                                        action="{{ route($routes['petugasHapus'], [$penugasan, $p]) }}"
                                        class="hapus-petugas-form" data-nama="{{ $nama }}"
                                        style="display:inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mini-btn del" @disabled($terkunci)
                                            title="{{ $terkunci ? 'Tidak bisa dihapus karena honor sudah dibayar atau kontrak sudah diverifikasi' : 'Keluarkan mitra dari tugas ini' }}">
                                            Keluarkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="picker-empty">
                                        Belum ada petugas yang ditugaskan. Silakan pilih mitra dan isi volumenya pada form
                                        di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($totalPetugas > 0)
                    <div id="existingVolError" role="alert" class="form-alert-error form-alert-inline" hidden></div>

                    <div class="existing-footer-bar">
                        <div class="vol-quota-stats">
                            <span>Total Volume Terdaftar: <strong
                                    id="existingTotalVol">{{ $fmtVol($assignedVolume) }}</strong>
                                @if ($targetVolume !== null)
                                    / {{ $fmtVol($targetVolume) }}
                                @endif
                                {{ $penugasan->satuan }}
                            </span>
                            @if ($targetVolume !== null)
                                <span class="vol-status-pill pas" id="existingVolStatus"></span>
                            @endif
                        </div>

                        @if ($adaUnlocked)
                            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                                @if ($targetVolume !== null)
                                    <button type="submit" form="existingPetugasForm" name="simpan_sementara"
                                        value="1" class="outline-btn">
                                        <span>Simpan Sementara</span>
                                    </button>
                                @endif

                                <button type="submit" form="existingPetugasForm" class="dark-pill-btn">
                                    <span>Simpan Perubahan Petugas</span>
                                    <svg viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M8.5 12.5l2.5 2.5 4.5-5" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        </div>

        @push('scripts')
            <script>
                (function() {
                    const HARGA_SATUAN = @json($hargaSatuan);
                    const SATUAN = @json($penugasan->satuan);
                    const TARGET_VOL = @json($targetVolume);
                    const EXISTING_VOL = @json($assignedVolume);
                    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}';

                    const formatRp = n => 'Rp ' + String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    const parseNum = v => parseFloat(String(v || '0').replace(',', '.')) || 0;
                    const fmtVol = n => Number(Number(n).toFixed(2)).toLocaleString('id-ID');

                    function updateStatusPill(pillEl, totalSaatIni) {
                        if (!pillEl || TARGET_VOL === null || TARGET_VOL <= 0) return;

                        const selisih = Math.round((TARGET_VOL - totalSaatIni) * 100) / 100;
                        pillEl.classList.remove('pas', 'kurang', 'lebih');

                        if (Math.abs(selisih) <= 0.001) {
                            pillEl.classList.add('pas');
                            pillEl.textContent = 'Pas (' + fmtVol(totalSaatIni) + ' / ' + fmtVol(TARGET_VOL) + ' ' + SATUAN +
                                ')';
                        } else if (selisih > 0) {
                            pillEl.classList.add('kurang');
                            pillEl.textContent = 'Kurang ' + fmtVol(selisih) + ' ' + SATUAN;
                        } else {
                            pillEl.classList.add('lebih');
                            pillEl.textContent = 'Lebih ' + fmtVol(Math.abs(selisih)) + ' ' + SATUAN;
                        }
                    }

                    /* ===== Picker Assign Baru ===== */
                    const assignForm = document.getElementById('assignForm');
                    if (assignForm) {
                        const cari = document.getElementById('cariMitra');
                        const semua = document.getElementById('pilihSemuaMitra');
                        const rows = Array.from(document.querySelectorAll('#assignList .assign-row'));
                        const jumlahDipilih = document.getElementById('jumlahDipilih');
                        const boxTerpilih = document.getElementById('boxTerpilih');
                        const daftarTerpilih = document.getElementById('daftarTerpilih');
                        const totalHonorBaru = document.getElementById('totalHonorBaru');
                        const volMassal = document.getElementById('volumeMassal');
                        const btnMassal = document.getElementById('terapkanMassal');
                        const warnQuota = document.getElementById('assignQuotaWarn');
                        const errClient = document.getElementById('assignErrorClient');
                        const volBaruPreview = document.getElementById('volBaruPreview');
                        const volTotalPreview = document.getElementById('volTotalPreview');
                        const volStatusBadge = document.getElementById('volStatusBadge');

                        function updateRowHonor(row) {
                            const cb = row.querySelector('.assign-check');
                            const volInput = row.querySelector('.assign-vol-input');
                            const honorEl = row.querySelector('[data-row-honor]');
                            const warnEl = row.querySelector('[data-row-warn]');
                            const honorBulan = parseInt(row.dataset.honorBulan || '0', 10);
                            const batasMitra = parseInt(row.dataset.batas || '0', 10);
                            const vol = parseNum(volInput.value);
                            const honor = vol > 0 ? Math.round(vol * HARGA_SATUAN) : 0;
                            const totalBaru = honorBulan + honor;
                            const over = batasMitra > 0 && cb.checked && honor > 0 && totalBaru > batasMitra;

                            honorEl.textContent = formatRp(honor);
                            row.classList.toggle('selected', cb.checked);
                            row.classList.toggle('row-over-quota', over);

                            if (over) {
                                warnEl.textContent = 'Total jadi ' + formatRp(totalBaru) + ' (maks ' + formatRp(batasMitra) +
                                    ')';
                                warnEl.hidden = false;
                            } else {
                                warnEl.textContent = '';
                                warnEl.hidden = true;
                            }

                            if (cb.checked && vol > 0) {
                                row.classList.remove('row-invalid');
                            }
                        }

                        function segarkanTerpilih() {
                            const dipilih = rows.filter(r => r.querySelector('.assign-check').checked);
                            jumlahDipilih.textContent = dipilih.length + ' dipilih';

                            daftarTerpilih.innerHTML = '';
                            let totalHonor = 0;
                            let totalVolBaru = 0;
                            const overList = [];

                            dipilih.forEach(row => {
                                const cb = row.querySelector('.assign-check');
                                const pulsaCb = row.querySelector('.assign-pulsa-check');
                                const volInput = row.querySelector('.assign-vol-input');
                                const nama = row.dataset.nama;
                                const honorBulan = parseInt(row.dataset.honorBulan || '0', 10);
                                const batasMitra = parseInt(row.dataset.batas || '0', 10);
                                const vol = parseNum(volInput.value);
                                const honor = vol > 0 ? Math.round(vol * HARGA_SATUAN) : 0;
                                const dapatPulsa = Boolean(pulsaCb && pulsaCb.checked);
                                totalHonor += honor;
                                if (vol > 0) totalVolBaru += vol;

                                if (batasMitra > 0 && honor > 0 && (honorBulan + honor) > batasMitra) {
                                    overList.push(nama + ' (' + formatRp(honorBulan + honor) + ' / Maks ' + formatRp(
                                        batasMitra) + ')');
                                }

                                const chip = document.createElement('span');
                                chip.className = 'chip';

                                const teks = document.createElement('span');
                                const infoVol = vol > 0 ? ' (' + vol + ' ' + SATUAN + ' · ' + formatRp(honor) + ')' :
                                    ' (vol. belum diisi)';
                                teks.textContent = nama + infoVol + (dapatPulsa ? ' + Pulsa' : '');

                                const hapus = document.createElement('button');
                                hapus.type = 'button';
                                hapus.setAttribute('aria-label', 'Batalkan ' + nama);
                                hapus.innerHTML = '&times;';
                                hapus.addEventListener('click', () => {
                                    cb.checked = false;
                                    if (pulsaCb) pulsaCb.checked = false;
                                    row.classList.remove('row-invalid');
                                    updateRowHonor(row);
                                    segarkanTerpilih();
                                });

                                chip.append(teks, hapus);
                                daftarTerpilih.appendChild(chip);
                            });

                            totalHonorBaru.textContent = 'Total tambahan honor: ' + formatRp(totalHonor);
                            boxTerpilih.hidden = dipilih.length === 0;

                            if (volBaruPreview) volBaruPreview.textContent = fmtVol(totalVolBaru);
                            const totalGabung = Math.round((EXISTING_VOL + totalVolBaru) * 100) / 100;
                            if (volTotalPreview) volTotalPreview.textContent = fmtVol(totalGabung);
                            updateStatusPill(volStatusBadge, totalGabung);

                            if (overList.length > 0) {
                                warnQuota.innerHTML = '<b>Perhatian batas honor:</b> ' +
                                    overList.join(', ') + ' akan melebihi batas honor bulanan.';
                                warnQuota.hidden = false;
                            } else {
                                warnQuota.hidden = true;
                            }
                        }

                        rows.forEach(row => {
                            const cb = row.querySelector('.assign-check');
                            const pulsaCb = row.querySelector('.assign-pulsa-check');
                            const volInput = row.querySelector('.assign-vol-input');

                            cb.addEventListener('change', () => {
                                if (cb.checked && volInput.value.trim() === '') {
                                    volInput.focus();
                                }
                                if (!cb.checked) {
                                    if (pulsaCb) pulsaCb.checked = false;
                                    row.classList.remove('row-invalid');
                                }
                                updateRowHonor(row);
                                segarkanTerpilih();
                            });

                            if (pulsaCb) {
                                pulsaCb.addEventListener('change', () => {
                                    if (pulsaCb.checked && !cb.checked) {
                                        cb.checked = true;
                                    }
                                    updateRowHonor(row);
                                    segarkanTerpilih();
                                });
                            }

                            volInput.addEventListener('input', () => {
                                const vol = parseNum(volInput.value);
                                if (vol > 0 && !cb.checked) {
                                    cb.checked = true;
                                }
                                updateRowHonor(row);
                                segarkanTerpilih();
                            });

                            updateRowHonor(row);
                        });

                        cari.addEventListener('input', () => {
                            const kata = cari.value.trim().toLowerCase();
                            rows.forEach(r => {
                                r.hidden = kata !== '' && !r.dataset.search.includes(kata);
                            });
                        });

                        semua.addEventListener('change', () => {
                            rows.forEach(r => {
                                if (!r.hidden) {
                                    r.querySelector('.assign-check').checked = semua.checked;
                                    if (!semua.checked) {
                                        const pCb = r.querySelector('.assign-pulsa-check');
                                        if (pCb) pCb.checked = false;
                                        r.classList.remove('row-invalid');
                                    }
                                    updateRowHonor(r);
                                }
                            });
                            segarkanTerpilih();
                        });

                        btnMassal.addEventListener('click', () => {
                            const val = volMassal.value.trim();
                            if (parseNum(val) <= 0) {
                                volMassal.focus();
                                return;
                            }
                            rows.forEach(r => {
                                if (r.querySelector('.assign-check').checked) {
                                    r.querySelector('.assign-vol-input').value = val;
                                    updateRowHonor(r);
                                }
                            });
                            segarkanTerpilih();
                        });

                        assignForm.addEventListener('submit', e => {
                            errClient.hidden = true;
                            const dipilih = rows.filter(r => r.querySelector('.assign-check').checked);

                            if (dipilih.length === 0) {
                                e.preventDefault();
                                errClient.textContent = 'Pilih minimal satu mitra terlebih dahulu.';
                                errClient.hidden = false;
                                return;
                            }

                            const kurang = [];
                            let sumBaru = 0;
                            rows.forEach(r => r.classList.remove('row-invalid'));

                            dipilih.forEach(r => {
                                const vol = parseNum(r.querySelector('.assign-vol-input').value);
                                if (vol <= 0) {
                                    r.classList.add('row-invalid');
                                    kurang.push(r.dataset.nama);
                                } else {
                                    sumBaru += vol;
                                }
                            });

                            if (kurang.length > 0) {
                                e.preventDefault();
                                errClient.textContent = 'Masukkan volume lebih dari 0 untuk: ' + kurang.join(', ');
                                errClient.hidden = false;
                                rows.find(r => r.classList.contains('row-invalid'))?.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                                return;
                            }

                            const isSementara = e.submitter?.name === 'simpan_sementara';

                            if (TARGET_VOL !== null && TARGET_VOL > 0) {
                                const totalGabung = Math.round((EXISTING_VOL + sumBaru) * 100) / 100;
                                const selisih = Math.round((TARGET_VOL - totalGabung) * 100) / 100;

                                if (isSementara) {
                                    if (selisih < -0.001) {
                                        e.preventDefault();
                                        errClient.textContent =
                                            'Assign sementara tidak boleh melebihi Total Volume tugas (' +
                                            fmtVol(TARGET_VOL) + ' ' + SATUAN + '). Saat ini lebih ' +
                                            fmtVol(Math.abs(selisih)) + ' ' + SATUAN + '.';
                                        errClient.hidden = false;
                                        return;
                                    }
                                } else if (Math.abs(selisih) > 0.001) {
                                    e.preventDefault();
                                    const ket = selisih > 0 ?
                                        'kurang ' + fmtVol(selisih) + ' ' + SATUAN :
                                        'lebih ' + fmtVol(Math.abs(selisih)) + ' ' + SATUAN;
                                    errClient.textContent = 'Total volume seluruh petugas (' + fmtVol(totalGabung) +
                                        ' ' + SATUAN +
                                        ') harus sama persis dengan Total Volume tugas (' + fmtVol(TARGET_VOL) +
                                        ' ' + SATUAN +
                                        '). Saat ini ' + ket +
                                        '. Gunakan "Assign Sementara" untuk menyimpan sebagian dulu.';
                                    errClient.hidden = false;
                                    return;
                                }
                            }

                            rows.forEach(r => {
                                if (!r.querySelector('.assign-check').checked) {
                                    r.querySelector('.assign-vol-input').disabled = true;
                                }
                            });
                        });

                        segarkanTerpilih();
                    }

                    /* ===== Preview honor & validasi total volume petugas terdaftar ===== */
                    const existingForm = document.getElementById('existingPetugasForm');
                    const existingInputs = Array.from(document.querySelectorAll('.existing-vol-input'));
                    const existingTotalEl = document.getElementById('existingTotalVol');
                    const existingStatusEl = document.getElementById('existingVolStatus');
                    const existingErrEl = document.getElementById('existingVolError');

                    function hitungExistingVol() {
                        let sum = 0;
                        existingInputs.forEach(input => {
                            const vol = parseNum(input.value);
                            if (vol > 0) sum += vol;
                            const target = document.getElementById(input.dataset.target);
                            if (target) target.textContent = formatRp(vol > 0 ? vol * HARGA_SATUAN : 0);
                        });
                        sum = Math.round(sum * 100) / 100;
                        if (existingTotalEl) existingTotalEl.textContent = fmtVol(sum);
                        updateStatusPill(existingStatusEl, sum);
                        return sum;
                    }

                    existingInputs.forEach(input => input.addEventListener('input', hitungExistingVol));
                    hitungExistingVol();

                    if (existingForm) {
                        existingForm.addEventListener('submit', e => {
                            if (existingErrEl) existingErrEl.hidden = true;

                            const kosong = existingInputs.filter(i => !i.disabled && parseNum(i.value) <= 0);
                            if (kosong.length > 0) {
                                e.preventDefault();
                                if (existingErrEl) {
                                    existingErrEl.textContent = 'Volume harus lebih dari 0 untuk: ' +
                                        kosong.map(i => i.dataset.nama).join(', ');
                                    existingErrEl.hidden = false;
                                }
                                return;
                            }

                            const isSementara = e.submitter?.name === 'simpan_sementara';
                            const sum = hitungExistingVol();

                            if (TARGET_VOL !== null && TARGET_VOL > 0) {
                                const selisih = Math.round((TARGET_VOL - sum) * 100) / 100;

                                if (isSementara) {
                                    if (selisih < -0.001 && existingErrEl) {
                                        e.preventDefault();
                                        existingErrEl.textContent =
                                            'Simpan sementara tidak boleh melebihi Total Volume tugas (' +
                                            fmtVol(TARGET_VOL) + ' ' + SATUAN + '). Saat ini lebih ' +
                                            fmtVol(Math.abs(selisih)) + ' ' + SATUAN + '.';
                                        existingErrEl.hidden = false;
                                    }
                                } else if (Math.abs(selisih) > 0.001 && existingErrEl) {
                                    e.preventDefault();
                                    const ket = selisih > 0 ?
                                        'kurang ' + fmtVol(selisih) + ' ' + SATUAN :
                                        'lebih ' + fmtVol(Math.abs(selisih)) + ' ' + SATUAN;
                                    existingErrEl.textContent = 'Total volume petugas terdaftar (' + fmtVol(sum) +
                                        ' ' + SATUAN +
                                        ') harus sama persis dengan Total Volume tugas (' + fmtVol(TARGET_VOL) +
                                        ' ' + SATUAN +
                                        '). Saat ini ' + ket +
                                        '. Gunakan "Simpan Sementara" jika masih akan ditambah lagi.';
                                    existingErrEl.hidden = false;
                                }
                            }
                        });
                    }

                    /* ===== Toggle pembayaran per mitra ===== */
                    document.querySelectorAll('.bayar-petugas-check').forEach(cb => {
                        cb.addEventListener('change', async () => {
                            const dibayar = cb.checked;
                            cb.disabled = true;

                            try {
                                const res = await fetch(cb.dataset.url, {
                                    method: 'PATCH',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': token,
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: JSON.stringify({
                                        dibayar
                                    })
                                });
                                if (!res.ok) throw new Error('HTTP ' + res.status);
                                window.location.reload();
                            } catch (e) {
                                cb.checked = !dibayar;
                                cb.disabled = false;
                                if (typeof popup === 'function') {
                                    popup({
                                        jenis: 'gagal',
                                        judul: 'Tidak berhasil',
                                        pesan: 'Status pembayaran gagal diperbarui.'
                                    });
                                } else {
                                    alert('Status pembayaran gagal diperbarui.');
                                }
                            }
                        });
                    });

                    /* ===== Konfirmasi keluarkan mitra ===== */
                    document.querySelectorAll('.hapus-petugas-form').forEach(form => {
                        form.addEventListener('submit', async e => {
                            e.preventDefault();
                            const teks = 'Keluarkan ' + form.dataset.nama + ' dari tugas ini?';
                            const lanjut = typeof popup === 'function' ?
                                await popup({
                                    jenis: 'hapus',
                                    judul: 'Keluarkan petugas?',
                                    pesan: teks,
                                    tombolOk: 'Ya, keluarkan',
                                    tombolBatal: 'Batal'
                                }) :
                                confirm(teks);

                            if (lanjut) form.submit();
                        });
                    });
                })();
            </script>
        @endpush
    </x-dynamic-component>
