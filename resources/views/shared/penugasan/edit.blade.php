@php
    $totalVolVal =
        $penugasan->total_volume !== null
            ? rtrim(rtrim(number_format((float) $penugasan->total_volume, 2, '.', ''), '0'), '.')
            : '';
    $terassignVol = (float) $penugasan->pekerjaan->sum('volume');
    $terassignText = rtrim(rtrim(number_format($terassignVol, 2, ',', '.'), '0'), ',') ?: '0';
@endphp

<x-dynamic-component :component="$layout">
    <x-slot:titlex>Edit Tugas</x-slot:titlex>

    <div class="create-page">
        {{-- HEADER HALAMAN (tanpa subjudul) --}}
        <x-header judul="Edit Tugas" />

        <form action="{{ route($routes['update'], $penugasan) }}" method="POST">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div role="alert" class="form-alert-error">
                    <b>Perubahan belum bisa disimpan:</b>
                    <ul>
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="form-card">
                <h2 class="form-card-heading">
                    <svg viewBox="0 0 24 24">
                        <rect x="6" y="4" width="12" height="17" rx="2.5" />
                        <path d="M9.5 4V3a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1" />
                        <path d="M9 10h6M9 14h4" />
                    </svg>
                    Detail Pekerjaan
                </h2>

                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="uraian_pekerjaan">Uraian Pekerjaan</label>
                        <input type="text" id="uraian_pekerjaan" name="uraian_pekerjaan"
                            value="{{ old('uraian_pekerjaan', $penugasan->uraian_pekerjaan) }}"
                            placeholder="Masukkan uraian pekerjaan" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="sebagai">Sebagai</label>
                        <select id="sebagai" name="sebagai" required>
                            <option value="" disabled @selected(!old('sebagai', $penugasan->sebagai))>Pilih Sebagai (Pengolah /
                                Pendata)</option>
                            <option value="Pengolah" @selected(old('sebagai', $penugasan->sebagai) === 'Pengolah')>Pengolah</option>
                            <option value="Pendata" @selected(old('sebagai', $penugasan->sebagai) === 'Pendata')>Pendata</option>
                        </select>
                    </div>

                    @if ($bisaPilihKoordinator)
                        <div class="form-group full-width">
                            <label for="koordinator_id">Ketua Tim</label>
                            <select id="koordinator_id" name="koordinator_id" required>
                                <option value="" disabled>Pilih Ketua Tim</option>
                                @foreach ($koordinator as $k)
                                    <option value="{{ $k->id }}" @selected((string) old('koordinator_id', $penugasan->koordinator_id) === (string) $k->id)>
                                        {{ $k->name }} ({{ $k->username }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="satuan">Satuan</label>
                        <select id="satuan" name="satuan" required>
                            @foreach ($daftarSatuan as $opsi)
                                <option value="{{ $opsi }}" @selected(old('satuan', $penugasan->satuan) === $opsi)>{{ $opsi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="harga_satuan">Harga Satuan (Rp)</label>
                        <input type="text" id="harga_satuan" name="harga_satuan"
                            value="{{ old('harga_satuan', $penugasan->harga_satuan) }}" placeholder="0"
                            inputmode="numeric" required>
                    </div>

                    <div class="form-group">
                        <label for="total_volume">Total Volume Tugas</label>
                        <input type="text" id="total_volume" name="total_volume"
                            value="{{ old('total_volume', $totalVolVal) }}" inputmode="decimal"
                            placeholder="Contoh: 100" required>
                        @if ($terassignVol > 0)
                            <small class="catatan" style="margin-top:4px">
                                Volume sudah diassign ke petugas saat ini: <b>{{ $terassignText }}
                                    {{ $penugasan->satuan }}</b>
                            </small>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="previewTotalHonor">Estimasi Total Honor Tugas</label>
                        <input type="text" id="previewTotalHonor" value="Rp 0" readonly tabindex="-1">
                    </div>

                    <div class="form-group">
                        <label for="tanggal_mulai">Tanggal Mulai</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                            value="{{ old('tanggal_mulai', $penugasan->tanggal_mulai?->format('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group" id="grupTanggalSelesai">
                        <label for="tanggal_selesai">Tanggal Selesai</label>
                        <div class="date-field-wrap">
                            <div class="date-warn-popover" id="popTanggalWarn" role="alert" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 3l10 18H2L12 3zM12 10v4M12 17.5v.01" />
                                </svg>
                                <span id="popTanggalWarnTeks"></span>
                            </div>

                            <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                                value="{{ old('tanggal_selesai', $penugasan->tanggal_selesai?->format('Y-m-d')) }}"
                                required>
                        </div>
                        <small id="errTanggalSelesai" class="field-error" hidden></small>
                    </div>
                </div>

                <p class="catatan">
                    Untuk menambah mitra, mengubah pembagian volume, atau mengatur paket data/pulsa per mitra, gunakan
                    menu
                    <a href="{{ route($routes['assign'], $penugasan) }}">Assign Petugas</a>.
                </p>
            </section>

            <section class="form-card">
                <h2 class="form-card-heading">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="6" width="18" height="12" rx="2.5" />
                        <path d="M3 10h18M7 14h4" />
                    </svg>
                    Informasi Anggaran (opsional)
                </h2>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="kro_ro">KRO</label>
                        <select id="kro_ro" name="kro_ro">
                            <option value="">Pilih KRO</option>
                            @foreach ($daftarKro as $opsi)
                                <option value="{{ $opsi }}" @selected(old('kro_ro', $penugasan->kro_ro) === $opsi)>{{ $opsi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="komponen">Komponen</label>
                        <select id="komponen" name="komponen">
                            <option value="">Pilih Komponen</option>
                            @foreach ($daftarKomponen as $opsi)
                                <option value="{{ $opsi }}" @selected(old('komponen', $penugasan->komponen) === $opsi)>{{ $opsi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="previewRo">RO (gabungan KRO + Komponen)</label>
                        <input type="text" id="previewRo" value=""
                            placeholder="Otomatis terisi dari KRO + Komponen" readonly tabindex="-1">
                    </div>
                </div>

                <p class="catatan">
                    Jika KRO diubah, RO Paket Data / Pulsa pada mitra yang mendapat pulsa di tugas ini akan otomatis
                    disinkronkan.
                </p>

                <div class="form-navigation">
                    <a href="{{ route($routes['index']) }}" class="outline-btn btn-link">
                        <svg viewBox="0 0 24 24">
                            <path d="M15 6l-6 6 6 6" />
                        </svg>
                        <span>Batal</span>
                    </a>

                    <button type="submit" class="outline-btn">
                        <span>Simpan Perubahan</span>
                    </button>

                    <button type="submit" name="lanjut_assign" value="1" class="dark-pill-btn">
                        <span>Simpan &amp; Assign Petugas</span>
                        <svg viewBox="0 0 24 24">
                            <path d="M9 6l6 6-6 6" />
                        </svg>
                    </button>
                </div>
            </section>
        </form>
    </div>

    @push('scripts')
        <script>
            (function() {
                const harga = document.getElementById('harga_satuan');
                const totalVol = document.getElementById('total_volume');
                const previewTotalHonor = document.getElementById('previewTotalHonor');
                const formatRp = v => v.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                function hitungEstimasi() {
                    const v = parseFloat((totalVol.value || '0').replace(',', '.')) || 0;
                    const h = parseInt(harga.value.replace(/\D/g, ''), 10) || 0;
                    previewTotalHonor.value = 'Rp ' + formatRp(String(Math.round(v * h)));
                }

                harga.addEventListener('input', () => {
                    harga.value = formatRp(harga.value);
                    hitungEstimasi();
                });
                totalVol.addEventListener('input', hitungEstimasi);
                harga.value = formatRp(harga.value);
                hitungEstimasi();

                const kro = document.getElementById('kro_ro');
                const komp = document.getElementById('komponen');
                const previewRo = document.getElementById('previewRo');
                const aturRo = () => {
                    previewRo.value = (kro.value && komp.value) ? kro.value + '.' + komp.value : '';
                };
                kro.addEventListener('change', aturRo);
                komp.addEventListener('change', aturRo);
                aturRo();

                const tglMulai = document.getElementById('tanggal_mulai');
                const tglSelesai = document.getElementById('tanggal_selesai');
                const grupSelesai = document.getElementById('grupTanggalSelesai');
                const popWarn = document.getElementById('popTanggalWarn');
                const popWarnTeks = document.getElementById('popTanggalWarnTeks');
                const errTanggal = document.getElementById('errTanggalSelesai');

                function aturBatasTanggal() {
                    const m = tglMulai.value;
                    const s = tglSelesai.value;

                    if (m) {
                        const [tahun, bulan] = m.split('-').map(Number);
                        const akhirBulan = new Date(tahun, bulan, 0).getDate();
                        const maxStr = `${tahun}-${String(bulan).padStart(2, '0')}-${String(akhirBulan).padStart(2, '0')}`;

                        tglSelesai.min = m;
                        tglSelesai.max = maxStr;
                    } else {
                        tglSelesai.removeAttribute('min');
                        tglSelesai.removeAttribute('max');
                    }

                    let pesan = '';
                    if (m.length === 10 && s.length === 10) {
                        if (m.slice(0, 7) !== s.slice(0, 7)) {
                            pesan = 'Tanggal mulai dan tanggal selesai tidak boleh berada di bulan yang berbeda.';
                        } else if (s < m) {
                            pesan = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                        }
                    }

                    tglSelesai.setCustomValidity(pesan);
                    grupSelesai?.classList.toggle('date-invalid', Boolean(pesan));

                    if (popWarn && popWarnTeks) {
                        popWarnTeks.textContent = pesan;
                        popWarn.hidden = !pesan;
                    }
                    if (errTanggal) {
                        errTanggal.textContent = pesan;
                        errTanggal.hidden = !pesan;
                    }
                }

                tglMulai.addEventListener('change', aturBatasTanggal);
                tglMulai.addEventListener('input', aturBatasTanggal);
                tglSelesai.addEventListener('change', aturBatasTanggal);
                tglSelesai.addEventListener('input', aturBatasTanggal);
                aturBatasTanggal();
            })();
        </script>
    @endpush
</x-dynamic-component>
