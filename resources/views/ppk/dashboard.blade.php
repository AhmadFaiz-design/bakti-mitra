<x-ppk.main>
    <div class="dash ppk-dash">
        <x-header judul="Dashboard" :opsi-bulan="$opsiBulan" :bulan-key="$bulanKey" :label-bulan="$labelBulan" :notifikasi="$notifikasi"
            :notif-penting="$notifPenting" />

        <div class="dash-top">
            <div class="dash-left">
                <section class="stats">
                    <div class="card hero">
                        <h2>
                            <svg>
                                <use href="#i-ring" />
                            </svg>
                            Progres Pembayaran
                        </h2>
                        <p class="num">{{ $persenBayar }}%</p>
                        <div class="progress"><span style="width: {{ $persenBayar }}%"></span></div>
                    </div>

                    <div class="card stat">
                        <h2>
                            <svg>
                                <use href="#i-cash" />
                            </svg>
                            Total Honor
                        </h2>
                        <p class="num kecil">Rp {{ number_format($totalHonor, 0, ',', '.') }}</p>
                        <span class="badge {{ $trenHonor['kelas'] }}" title="Perbandingan bulan ini vs bulan lalu">
                            {{ $trenHonor['teks'] }}
                        </span>
                    </div>

                    <div class="card stat">
                        <h2>
                            <svg>
                                <use href="#i-doc" />
                            </svg>
                            Kontrak Mitra
                        </h2>
                        <p class="num">{{ $totalKontrak }}</p>
                        <span class="badge">{{ $spjLengkap }} Lengkap</span>
                    </div>
                </section>

                {{-- PROGRES HONOR MITRA --}}
                <section class="card chart-card" x-data="progresPpkChart(@js($progres), @js($batasHonor))">
                    <div class="chart-head">
                        <h2>
                            <svg>
                                <use href="#i-chart" />
                            </svg>
                            Progres Honor Mitra
                        </h2>

                        <div class="dropdown" @click.outside="buka = false">
                            <button type="button" class="pill" @click="buka = !buka" :aria-expanded="buka">
                                <span x-text="label"></span>
                                <svg :class="{ 'rotate': buka }">
                                    <use href="#i-down" />
                                </svg>
                            </button>

                            <ul class="dropdown-menu" x-show="buka" x-transition.opacity.duration.150ms x-cloak>
                                <template x-for="o in opsi" :key="o.k">
                                    <li>
                                        <button type="button" :class="{ 'active': pilih === o.k }"
                                            @click="pilih = o.k; buka = false" x-text="o.t"></button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div class="chart" x-ref="chart" :class="{ 'paged': paged }">
                        <div class="axis">
                            <template x-for="(t, i) in ticks" :key="i">
                                <span x-text="t"></span>
                            </template>
                        </div>

                        <div class="bars">
                            <template x-for="m in batang" :key="m.id">
                                <div class="bar-slot">
                                    <div class="bar" :style="`--t:${m.t}%`"
                                        :title="`${m.nama}: ${fmtRp(m.total)} (${m.status_teks})`">
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button type="button" class="chart-nav prev" x-show="paged" x-cloak :disabled="halaman === 0"
                            @click="halaman--" aria-label="Sebelumnya">
                            <svg>
                                <use href="#i-left" />
                            </svg>
                        </button>
                        <button type="button" class="chart-nav next" x-show="paged" x-cloak
                            :disabled="halaman >= jumlahHal - 1" @click="halaman++" aria-label="Berikutnya">
                            <svg class="flip">
                                <use href="#i-left" />
                            </svg>
                        </button>

                        <p class="chart-empty" x-show="terfilter.length === 0" x-cloak>
                            Belum ada kontrak pada filter ini di bulan terpilih.
                        </p>
                    </div>

                    <div class="chart-labels" :class="{ 'paged': paged }">
                        <div class="lbls">
                            <template x-for="m in batang" :key="m.id">
                                <span class="lbl" x-text="m.label" :title="m.nama"></span>
                            </template>
                        </div>
                    </div>
                </section>
            </div>

            {{-- KALENDER --}}
            <aside class="card calendar-card">
                <div class="cal-head">
                    <h2>
                        <svg>
                            <use href="#i-cal" />
                        </svg>
                        Kalender
                    </h2>

                    <div class="cal-nav">
                        <a href="{{ request()->fullUrlWithQuery(['bulan' => $bulanSebelumnya]) }}"
                            aria-label="Bulan sebelumnya">
                            <svg>
                                <use href="#i-left" />
                            </svg>
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['bulan' => $bulanBerikutnya]) }}"
                            aria-label="Bulan berikutnya">
                            <svg class="flip">
                                <use href="#i-left" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="cal-weekdays" aria-hidden="true">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>

                <div class="cal-grid">
                    @for ($d = $calStart->copy(); $d->lte($calEnd); $d->addDay())
                        @php
                            $key = $d->format('Y-m-d');
                            $adaDeadline = collect($tugas[$key] ?? [])->contains('deadline', true);
                        @endphp
                        <button type="button" data-date="{{ $key }}"
                            @class([
                                'cal-day',
                                'other' => $d->month !== $bulan->month,
                                'today' => $key === $hariIni,
                                'selected' => $key === $hariDipilih,
                                'has-deadline' => $adaDeadline,
                            ])>{{ $d->day }}</button>
                    @endfor
                </div>

                <div class="cal-notes scroll">
                    <div id="calNotesList"></div>
                </div>
            </aside>
        </div>

        {{-- BARIS BAWAH: 4 KARTU --}}
        <section class="dash-bottom">
            <div class="pair">
                {{-- STATUS KONTRAK MITRA --}}
                <div class="card">
                    <h2>
                        <svg>
                            <use href="#i-chat" />
                        </svg>
                        Status Kontrak
                    </h2>
                    <ul class="list scroll longgar">
                        @forelse ($statusKontrak as $c)
                            <li>
                                <span class="dot"></span>
                                <span class="info">
                                    <strong class="nama">{{ $c['nama'] }}</strong>
                                    <small>{{ $c['nomor'] }}</small>
                                </span>
                                <span class="kanan">
                                    <span class="badge {{ $c['badge_kelas'] }}">{{ $c['status'] }}</span>
                                </span>
                            </li>
                        @empty
                            <li class="kosong-item">Belum ada kontrak pada bulan ini.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- AKTIVITAS PENUGASAN --}}
                <div class="card">
                    <h2>
                        <svg>
                            <use href="#i-list" />
                        </svg>
                        Aktivitas Penugasan
                    </h2>
                    <ul class="list scroll longgar">
                        @forelse ($aktivitas as $a)
                            <li class="task">
                                <span class="judul" title="{{ $a->judul }}">
                                    <small class="task-date">{{ $a->periode }}</small>
                                    <strong>{{ $a->judul }}</strong>
                                </span>
                            </li>
                        @empty
                            <li class="kosong-item">Belum ada tugas pada bulan ini.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="dash-side">
                {{-- PERLU PERHATIAN --}}
                <div class="card perlu">
                    <h2>
                        <svg>
                            <use href="#i-alarm" />
                        </svg>
                        Perlu Perhatian
                    </h2>

                    <div class="perlu-wrap">
                        <ul class="perhatian-list scroll" id="perhatianList">
                            @forelse ($perhatian as $p)
                                @php $tag = $p['url'] ? 'a' : 'div'; @endphp
                                <li>
                                    <{{ $tag }}
                                        @if ($p['url']) href="{{ $p['url'] }}" @endif
                                        class="perhatian {{ $p['level'] }}">
                                        <span class="p-bar" aria-hidden="true"></span>
                                        <span class="p-teks">
                                            <strong>{{ $p['judul'] }}</strong>
                                            <small>{{ $p['ket'] }}</small>
                                        </span>
                                    </{{ $tag }}>
                                </li>
                            @empty
                                <li class="kosong">Semua kontrak dan pembayaran aman.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                {{-- KESIAPAN DOKUMEN --}}
                <div class="card sebaran">
                    <h2>
                        <svg>
                            <use href="#i-doc" />
                        </svg>
                        Kesiapan Dokumen
                    </h2>

                    @if ($totalKontrak === 0)
                        <p class="seb-kosong">Belum ada kontrak pada bulan ini.</p>
                    @else
                        <ul class="wilayah-bars scroll">
                            @foreach ($dokumenBars as $d)
                                @php $persenDok = round(($d['jumlah'] / max(1, $totalKontrak)) * 100); @endphp
                                <li style="--c: {{ $d['warna'] }}">
                                    <span class="wil-nama">{{ $d['label'] }}</span>
                                    <div class="wil-track"
                                        title="{{ $d['label'] }}: {{ $d['jumlah'] }} dari {{ $totalKontrak }} kontrak ({{ $persenDok }}%)">
                                        <span style="width: {{ $d['jumlah'] > 0 ? max(6, $persenDok) : 0 }}%"></span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <ul class="wilayah-legend">
                            @foreach ($dokumenBars as $d)
                                <li style="--c: {{ $d['warna'] }}" title="{{ $d['label'] }}">
                                    <i></i><span>{{ $d['jumlah'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            /* Grafik honor mitra PPK (Alpine) */
            window.progresPpkChart = function(data, batasHonor) {
                const SLOT = 82;
                const SUMBU = 54;
                const NAV = 76;

                return {
                    data,
                    batasHonor: Number(batasHonor || 0),
                    pilih: 'semua',
                    buka: false,
                    halaman: 0,
                    perHal: 6,
                    paged: false,
                    opsi: [{
                            k: 'semua',
                            t: 'Semua'
                        },
                        {
                            k: 'lengkap',
                            t: 'Lengkap'
                        },
                        {
                            k: 'menunggu_spj',
                            t: 'Menunggu SPJ'
                        },
                        {
                            k: 'belum',
                            t: 'Belum Verif.'
                        },
                    ],
                    init() {
                        this.$nextTick(() => {
                            this.ukur();
                            if ('ResizeObserver' in window) {
                                new ResizeObserver(() => this.ukur()).observe(this.$refs.chart);
                            }
                        });
                        this.$watch('pilih', () => {
                            this.halaman = 0;
                            this.ukur();
                        });
                    },
                    ukur() {
                        const el = this.$refs.chart;
                        if (!el) return;
                        const lebar = Math.max(0, el.clientWidth - SUMBU);
                        const muat = Math.max(1, Math.floor(lebar / SLOT));

                        if (this.terfilter.length <= muat) {
                            this.paged = false;
                            this.perHal = muat;
                        } else {
                            this.paged = true;
                            this.perHal = Math.max(1, Math.floor((lebar - NAV) / SLOT));
                        }
                        this.halaman = Math.min(this.halaman, this.jumlahHal - 1);
                    },
                    get label() {
                        return this.opsi.find(o => o.k === this.pilih).t;
                    },
                    get terfilter() {
                        return this.data.filter(m => this.pilih === 'semua' || m.status === this.pilih);
                    },
                    get jumlahHal() {
                        return Math.max(1, Math.ceil(this.terfilter.length / this.perHal));
                    },
                    get puncak() {
                        const maks = Math.max(0, ...this.terfilter.map(m => m.total));
                        return Math.max(this.batasHonor, maks, 1);
                    },
                    get ticks() {
                        const p = this.puncak;
                        return [0, 0.25, 0.5, 0.75, 1].map(f => this.fmtAxis(p * f));
                    },
                    get batang() {
                        const p = this.puncak;
                        const awal = this.halaman * this.perHal;
                        return this.terfilter.slice(awal, awal + this.perHal).map(m => ({
                            ...m,
                            t: m.total > 0 ? Math.max(8, Math.min(100, (m.total / p) * 100)) : 5,
                        }));
                    },
                    fmtAxis(v) {
                        if (v <= 0) return '0';
                        if (v >= 1000000) {
                            return Number((v / 1000000).toFixed(2)).toLocaleString('id-ID') + ' jt';
                        }
                        if (v >= 1000) {
                            return Math.round(v / 1000).toLocaleString('id-ID') + ' rb';
                        }
                        return String(Math.round(v));
                    },
                    fmtRp(v) {
                        return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
                    },
                };
            };

            /* Kalender */
            (function() {
                const tugas = @json($tugas);
                const dipilih = @json($hariDipilih);
                const days = document.querySelectorAll('.cal-day');
                const list = document.getElementById('calNotesList');

                function tampilkan(key) {
                    list.innerHTML = '';
                    const items = tugas[key] || [];

                    if (!items.length) {
                        const kosong = document.createElement('div');
                        kosong.className = 'note-kosong';
                        kosong.textContent = 'Tidak ada tugas pada tanggal ini.';
                        list.appendChild(kosong);
                        return;
                    }

                    items.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'note';

                        const rentang = document.createElement('small');
                        rentang.className = 'note-rentang';
                        rentang.textContent = item.rentang;

                        const bawah = document.createElement('div');
                        bawah.className = 'note-row';

                        const judul = document.createElement('strong');
                        judul.className = 'note-judul';
                        judul.textContent = item.judul;
                        judul.title = item.judul;
                        bawah.appendChild(judul);

                        if (item.badge) {
                            const badge = document.createElement('span');
                            badge.className = 'note-badge';
                            badge.textContent = item.badge;
                            bawah.appendChild(badge);
                        }

                        row.append(rentang, bawah);
                        list.appendChild(row);
                    });
                }

                days.forEach(btn => {
                    btn.addEventListener('click', () => {
                        days.forEach(d => d.classList.remove('selected'));
                        btn.classList.add('selected');
                        tampilkan(btn.dataset.date);
                    });
                });

                tampilkan(dipilih);
            })();
        </script>
    @endpush
</x-ppk.main>
