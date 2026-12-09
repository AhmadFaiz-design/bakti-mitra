<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Kontrak;
use App\Models\KontrakPekerjaan;
use App\Models\Mitra;
use App\Models\Penugasan;
use App\Models\User;
use App\Support\BatasHonor;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\ReferensiPenugasan;

abstract class BasePenugasanController extends Controller
{
    protected string $role = 'admin';
    protected string $layout = 'admin.main';
    protected string $indexRoute = 'admin.penugasan';
    protected string $routePrefix = 'admin';
    protected string $exportView = 'admin.export-penugasan';
    protected bool $hanyaTugasSendiri = false;
    protected bool $bisaPilihKoordinator = true;
    protected bool $bisaKelolaBayar = true;

    /** Daftar tugas (1 baris = 1 penugasan, tidak duplikat meski banyak mitra) */
    public function index(Request $request)
    {
        $sessionKey = 'penugasan_filter_' . $this->role;
        $filterKeys = [
            'q',
            'status',
            'bulan',
            'wilayah',
            'koordinator',
            'tugas',
            'honor_mode',
            'honor_dari',
            'honor_sampai',
            'honor_jumlah',
            'per_page',
        ];

        // 1. Jika klik Reset semua filter (?reset_filter=1)
        if ($request->boolean('reset_filter')) {
            session()->forget($sessionKey);

            return redirect()->route($this->indexRoute);
        }

        // 2. Jika datang tanpa query param (dari sidebar / kembali dari tambah/edit/assign)
        //    dan ada filter tersimpan di session -> pulihkan otomatis
        if (empty($request->query())) {
            $saved = session($sessionKey, []);
            if (!empty($saved)) {
                session()->reflash(); // jaga flash 'sukses'/'gagal' agar tetap tampil setelah redirect

                return redirect()->route($this->indexRoute, $saved);
            }
        } elseif ($request->hasAny($filterKeys)) {
            // 3. Jika ada query filter/search/status baru -> perbarui session
            $toSave = collect($request->only($filterKeys))
                ->filter(fn($v) => is_array($v) ? count(array_filter($v)) > 0 : ($v !== null && $v !== ''))
                ->all();

            if (!empty($toSave)) {
                session([$sessionKey => $toSave]);
            } else {
                session()->forget($sessionKey);
            }
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        [$bulan, $bulanTahun, $bulanAngka] = $this->parseBulan($request);

        $maxQuery = DB::table('kontrak_pekerjaan as kp')
            ->join('penugasan as p', 'p.id', '=', 'kp.penugasan_id')
            ->when($this->hanyaTugasSendiri, fn($q) => $q->where('p.koordinator_id', Auth::id()))
            ->when($bulanTahun && $bulanAngka, fn($q) => $q
                ->whereYear('p.tanggal_mulai', $bulanTahun)
                ->whereMonth('p.tanggal_mulai', $bulanAngka))
            ->selectRaw('COALESCE(SUM(kp.jumlah), 0) as total')
            ->groupBy('kp.penugasan_id')
            ->orderByDesc('total');

        $maxTotalPerTugas = (int) ($maxQuery->value('total') ?? 0);
        $honorMaks = max(100000, (int) (ceil($maxTotalPerTugas / 100000) * 100000));

        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['kosong', 'belum', 'lunas'], true)
            ? $request->query('status')
            : 'semua';

        $query = $this->filterQuery($request);

        $penugasanIdsSub = (clone $query)->select('penugasan.id');
        $ringkasanQuery = KontrakPekerjaan::whereIn('penugasan_id', $penugasanIdsSub);

        $ringkasan = [
            'total'   => (int) (clone $ringkasanQuery)->sum('jumlah'),
            'dibayar' => (int) (clone $ringkasanQuery)->where('honor_dibayar', true)->sum('jumlah'),
        ];
        $ringkasan['belum'] = $ringkasan['total'] - $ringkasan['dibayar'];

        /* ---------- Tren bulan terpilih/berjalan vs bulan sebelumnya untuk badge kartu ---------- */
        $blnIni = ($bulanTahun && $bulanAngka)
            ? Carbon::create($bulanTahun, $bulanAngka, 1, 0, 0, 0, 'Asia/Makassar')
            : now('Asia/Makassar');
        $blnLalu = $blnIni->copy()->subMonthNoOverflow();

        $ambilRingkasanBulan = function (Carbon $tgl) {
            $row = DB::table('kontrak_pekerjaan as kp')
                ->join('kontrak as k', 'k.id', '=', 'kp.kontrak_id')
                ->where('k.periode_tahun', $tgl->year)
                ->where('k.periode_bulan', $tgl->month)
                ->when($this->hanyaTugasSendiri, fn($q) => $q->where('kp.koordinator_id', Auth::id()))
                ->selectRaw('COALESCE(SUM(kp.jumlah), 0) as total,
                             COALESCE(SUM(CASE WHEN kp.honor_dibayar = 1 THEN kp.jumlah ELSE 0 END), 0) as dibayar')
                ->first();

            $total   = (int) ($row->total ?? 0);
            $dibayar = (int) ($row->dibayar ?? 0);

            return [
                'total'   => $total,
                'dibayar' => $dibayar,
                'belum'   => $total - $dibayar,
            ];
        };

        $dataBlnIni  = $ambilRingkasanBulan($blnIni);
        $dataBlnLalu = $ambilRingkasanBulan($blnLalu);

        $hitungTren = function (int $sekarang, int $lalu, bool $balikWarna = false): array {
            if ($lalu <= 0) {
                if ($sekarang <= 0) {
                    return ['teks' => 'Tetap 0%', 'kelas' => 'neutral'];
                }

                return ['teks' => 'Baru bulan ini', 'kelas' => $balikWarna ? 'warn' : 'lime'];
            }

            $diff = (int) round((($sekarang - $lalu) / $lalu) * 100);

            if ($diff > 0) {
                return ['teks' => 'Naik ' . $diff . '%', 'kelas' => $balikWarna ? 'warn' : 'lime'];
            }
            if ($diff < 0) {
                return ['teks' => 'Turun ' . abs($diff) . '%', 'kelas' => $balikWarna ? 'lime' : 'warn'];
            }

            return ['teks' => 'Tetap 0%', 'kelas' => 'neutral'];
        };

        $tren = [
            'total'   => $hitungTren($dataBlnIni['total'], $dataBlnLalu['total']),
            'dibayar' => $hitungTren($dataBlnIni['dibayar'], $dataBlnLalu['dibayar']),
            'belum'   => $hitungTren($dataBlnIni['belum'], $dataBlnLalu['belum'], true),
        ];

        $daftar = $query
            ->with([
                'koordinator:id,name,username',
                'pekerjaan' => fn($p) => $p
                    ->with([
                        'kontrak:id,mitra_id,cek_kontrak,cek_spj',
                        'kontrak.mitra:id,user_id,wilayah',
                        'kontrak.mitra.user:id,name,username',
                    ])
                    ->orderBy('id'),
            ])
            ->withCount('pekerjaan')
            ->withCount(['pekerjaan as pekerjaan_dibayar_count' => fn($p) => $p->where('honor_dibayar', true)])
            ->withSum('pekerjaan as assigned_volume', 'volume')
            ->withSum('pekerjaan as total_honor', 'jumlah')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        if ($daftar->isEmpty() && $daftar->currentPage() > 1) {
            return redirect()->to($request->fullUrlWithQuery(['page' => $daftar->lastPage()]));
        }

        $sekarang   = now('Asia/Makassar');
        $kunciBulan = DB::table('penugasan')
            ->when($this->hanyaTugasSendiri, fn($q) => $q->where('koordinator_id', Auth::id()))
            ->whereNotNull('tanggal_mulai')
            ->selectRaw('YEAR(tanggal_mulai) as th, MONTH(tanggal_mulai) as bl')
            ->distinct()
            ->get()
            ->map(fn($r) => sprintf('%04d-%02d', $r->th, $r->bl))
            ->push($sekarang->format('Y-m'))
            ->unique()
            ->sortDesc()
            ->values();
        $daftarBulan = $kunciBulan->map(function ($k) {
            [$y, $m] = array_map('intval', explode('-', $k));

            return [
                'v' => $k,
                't' => Carbon::create($y, $m, 1)->locale('id')->translatedFormat('F Y'),
            ];
        });

        $daftarWilayah = Mitra::whereNotNull('wilayah')
            ->distinct()->orderBy('wilayah')->pluck('wilayah');

        $daftarTugas = Penugasan::whereNotNull('uraian_pekerjaan')
            ->when($this->hanyaTugasSendiri, fn($q) => $q->where('koordinator_id', Auth::id()))
            ->when($bulanTahun && $bulanAngka, fn($q) => $q
                ->whereYear('tanggal_mulai', $bulanTahun)
                ->whereMonth('tanggal_mulai', $bulanAngka))
            ->distinct()->orderBy('uraian_pekerjaan')->pluck('uraian_pekerjaan');

        $daftarKoordinator = $this->bisaPilihKoordinator
            ? User::where('role', 'koordinator')->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('shared.penugasan.index', $this->sharedData() + compact(
            'daftar',
            'q',
            'bulan',
            'status',
            'ringkasan',
            'tren',
            'honorMaks',
            'daftarBulan',
            'daftarWilayah',
            'daftarTugas',
            'daftarKoordinator',
            'perPage'
        ));
    }

    /** Form buat tugas baru (tanpa volume, tanpa pilih mitra, dan tanpa pulsa) */
    public function create()
    {
        return view('shared.penugasan.create', $this->sharedData() + [
            'koordinator'    => $this->bisaPilihKoordinator ? $this->daftarKoordinator() : collect(),
            'daftarKro'      => ReferensiPenugasan::daftar('kro'),
            'daftarKomponen' => ReferensiPenugasan::daftar('komponen'),
            'daftarSatuan'   => ReferensiPenugasan::daftar('satuan'),
        ]);
    }

    /** Simpan tugas induk baru */
    public function store(Request $request)
    {
        $this->rapikanInput($request);
        $data = $request->validate($this->aturanTugas(), $this->pesanTugas());

        $koordinatorId = $this->bisaPilihKoordinator
            ? (int) $data['koordinator_id']
            : (int) Auth::id();

        $ro = $this->gabungRo($data);

        try {
            $penugasan = Penugasan::create([
                'koordinator_id'      => $koordinatorId,
                'uraian_pekerjaan'    => $data['uraian_pekerjaan'],
                'sebagai'             => $data['sebagai'],
                'total_volume'        => (float) $data['total_volume'],
                'ro'                  => $ro,
                'kro_ro'              => $data['kro_ro'] ?? null,
                'komponen'            => $data['komponen'] ?? null,
                'satuan'              => $data['satuan'],
                'harga_satuan'        => (int) $data['harga_satuan'],
                'paket_data_pulsa'    => false,
                'ro_paket_data_pulsa' => null,
                'tanggal_mulai'       => $data['tanggal_mulai'],
                'tanggal_selesai'     => $data['tanggal_selesai'],
                'dibuat_oleh'         => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('gagal', 'Gagal menyimpan tugas: ' . $e->getMessage());
        }

        if ($request->boolean('lanjut_assign')) {
            return redirect()
                ->route($this->routeMap()['assign'], $penugasan)
                ->with('sukses', 'Tugas "' . $penugasan->uraian_pekerjaan . '" berhasil dibuat. Silakan assign petugas dan volumenya.');
        }

        return redirect()
            ->route($this->indexRoute)
            ->with('sukses', 'Tugas "' . $penugasan->uraian_pekerjaan . '" berhasil dibuat. Klik "Assign Petugas" untuk menambahkan mitra.');
    }

    /** Halaman Assign Petugas (pilih mitra, volume, & cek pulsa bulanan) */
    public function assignForm(Penugasan $penugasan)
    {
        $this->otorisasiTugas($penugasan);

        $penugasan->load([
            'koordinator:id,name,username',
            'pekerjaan' => fn($q) => $q->with([
                'kontrak:id,mitra_id,cek_kontrak,cek_spj',
                'kontrak.mitra:id,user_id,wilayah',
                'kontrak.mitra.user:id,name,username',
            ])->orderBy('id'),
        ]);

        $sudahAssignMitraIds = $penugasan->pekerjaan
            ->pluck('kontrak.mitra_id')
            ->filter()
            ->values()
            ->all();

        $mitraTersedia = Mitra::with('user:id,name,username,is_active')
            ->whereHas('user', fn($u) => $u->where('is_active', true))
            ->when($sudahAssignMitraIds, fn($q) => $q->whereNotIn('id', $sudahAssignMitraIds))
            ->get()
            ->sortBy(fn($m) => strtolower($m->user->name))
            ->values();

        $tanggal = Carbon::parse($penugasan->tanggal_mulai);

        // Total honor setiap mitra pada bulan & tahun tugas ini
        $honorBulanMitra = DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->where('k.periode_tahun', $tanggal->year)
            ->where('k.periode_bulan', $tanggal->month)
            ->groupBy('k.mitra_id')
            ->selectRaw('k.mitra_id, COALESCE(SUM(kp.jumlah), 0) as total')
            ->pluck('total', 'mitra_id')
            ->map(fn($v) => (int) $v)
            ->all();

        // Daftar peran (Pendata/Pengolah) yang sudah dimiliki setiap mitra di bulan tersebut
        $peranBulanMitra = DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->where('k.periode_tahun', $tanggal->year)
            ->where('k.periode_bulan', $tanggal->month)
            ->whereNotNull('kp.sebagai')
            ->select('k.mitra_id', 'kp.sebagai')
            ->distinct()
            ->get()
            ->groupBy('mitra_id')
            ->map(fn($rows) => $rows->pluck('sebagai')->all())
            ->all();

        // Daftar mitra yang SUDAH menerima pulsa pada bulan & tahun ini (dari tugas manapun)
        $pulsaBulanMitra = DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->where('k.periode_tahun', $tanggal->year)
            ->where('k.periode_bulan', $tanggal->month)
            ->where('kp.paket_data_pulsa', true)
            ->select('k.mitra_id', 'kp.id as pekerjaan_id', 'kp.uraian_pekerjaan', 'kp.ro_paket_data_pulsa')
            ->get()
            ->keyBy('mitra_id')
            ->map(fn($r) => [
                'pekerjaan_id' => (int) $r->pekerjaan_id,
                'uraian'       => $r->uraian_pekerjaan ?: '-',
                'ro'           => $r->ro_paket_data_pulsa,
            ])
            ->all();

        // Batas efektif untuk calon mitra
        $batasBulanMitra = [];
        foreach ($mitraTersedia as $m) {
            $peranGabung = array_merge($peranBulanMitra[$m->id] ?? [], [$penugasan->sebagai]);
            $batasBulanMitra[$m->id] = BatasHonor::untukMitra($m->wilayah, $peranGabung);
        }

        // Batas efektif untuk mitra yang sudah ditugaskan
        $batasExistingMitra = [];
        foreach ($penugasan->pekerjaan as $p) {
            $m = $p->kontrak?->mitra;
            if ($m) {
                $batasExistingMitra[$m->id] = BatasHonor::untukMitra(
                    $m->wilayah,
                    $peranBulanMitra[$m->id] ?? [$penugasan->sebagai]
                );
            }
        }

        $roPulsaOtomatis = $this->resolveRoPulsa($penugasan->kro_ro);
        $daftarRoPulsa = ReferensiPenugasan::daftar('ro_pulsa');

        return view('shared.penugasan.assign', $this->sharedData() + compact(
            'penugasan',
            'mitraTersedia',
            'honorBulanMitra',
            'batasBulanMitra',
            'batasExistingMitra',
            'pulsaBulanMitra',
            'roPulsaOtomatis',
            'daftarRoPulsa'
        ));
    }

    /** Simpan assign beberapa mitra beserta volume dan pulsa masing-masing */
    public function assignStore(Request $request, Penugasan $penugasan)
    {
        $this->otorisasiTugas($penugasan);

        $volumes = collect((array) $request->input('volumes', []))
            ->map(fn($v) => is_string($v) ? str_replace(',', '.', trim($v)) : $v)
            ->all();
        $request->merge(['volumes' => $volumes]);

        $roPulsaOtomatis = $this->resolveRoPulsa($penugasan->kro_ro);

        $data = $request->validate(
            [
                'mitra_id'            => 'required|array|min:1',
                'mitra_id.*'          => 'integer|exists:mitra,id',
                'volumes'             => 'required|array',
                'pulsa_mitra_id'      => 'nullable|array',
                'pulsa_mitra_id.*'    => 'integer|exists:mitra,id',
                'ro_paket_data_pulsa' => ['nullable', Rule::in(ReferensiPenugasan::daftar('ro_pulsa'))],
            ],
            [
                'mitra_id.required'       => 'Pilih minimal satu mitra yang akan ditugaskan.',
                'mitra_id.min'            => 'Pilih minimal satu mitra yang akan ditugaskan.',
                'ro_paket_data_pulsa.in'  => 'Pilihan RO paket data / pulsa tidak valid.',
            ]
        );

        $errors = [];
        foreach ($data['mitra_id'] as $mitraId) {
            $vol = $volumes[$mitraId] ?? null;
            if ($vol === null || $vol === '' || !is_numeric($vol) || (float) $vol <= 0 || (float) $vol > 99999999) {
                $errors["volumes.$mitraId"] = 'Volume untuk setiap mitra yang dipilih harus berupa angka lebih dari 0.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $pulsaMitraIds = collect((array) ($data['pulsa_mitra_id'] ?? []))
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();

        $roPulsaDipakai = $roPulsaOtomatis ?: ($data['ro_paket_data_pulsa'] ?? null);

        $sementara = $request->boolean('simpan_sementara');

        $tanggal     = Carbon::parse($penugasan->tanggal_mulai);
        $hargaSatuan = (int) $penugasan->harga_satuan;

        $dibuat       = 0;
        $dilewati     = [];
        $terkunci     = [];
        $lewatBatas   = [];
        $pulsaDitolak = [];

        try {
            DB::transaction(function () use (
                $penugasan,
                $data,
                $volumes,
                $pulsaMitraIds,
                $roPulsaDipakai,
                $tanggal,
                $hargaSatuan,
                &$dibuat,
                &$dilewati,
                &$terkunci,
                &$lewatBatas,
                &$pulsaDitolak,
                $sementara
            ) {
                $daftar = Mitra::with('user')
                    ->whereIn('id', $data['mitra_id'])
                    ->whereHas('user', fn($u) => $u->where('is_active', true))
                    ->get();

                foreach ($daftar as $mitra) {
                    $sudahDiTugasIni = $penugasan->pekerjaan()
                        ->whereHas('kontrak', fn($k) => $k->where('mitra_id', $mitra->id))
                        ->exists();

                    if ($sudahDiTugasIni) {
                        $dilewati[] = $mitra->user->name;
                        continue;
                    }

                    $kontrak = Kontrak::firstOrCreate(
                        [
                            'mitra_id'      => $mitra->id,
                            'periode_tahun' => $tanggal->year,
                            'periode_bulan' => $tanggal->month,
                        ],
                        ['dibuat_oleh' => Auth::id()]
                    );

                    if ($kontrak->cek_kontrak || $kontrak->cek_spj) {
                        $terkunci[] = $mitra->user->name;
                        continue;
                    }

                    $kembarPadaKontrak = $kontrak->pekerjaan()
                        ->where('uraian_pekerjaan', $penugasan->uraian_pekerjaan)
                        ->where('sebagai', $penugasan->sebagai)
                        ->exists();

                    if ($kembarPadaKontrak) {
                        $dilewati[] = $mitra->user->name;
                        continue;
                    }

                    $honorSaatIni = (int) $kontrak->pekerjaan()->sum('jumlah');
                    $peranAda     = $kontrak->pekerjaan()->whereNotNull('sebagai')->pluck('sebagai')->all();
                    $batasMitra   = BatasHonor::untukMitra($mitra->wilayah, array_merge($peranAda, [$penugasan->sebagai]));
                    $vol          = (float) $volumes[$mitra->id];
                    $jumlah       = (int) round($vol * $hargaSatuan);

                    if ($batasMitra > 0 && ($honorSaatIni + $jumlah) > $batasMitra) {
                        $lewatBatas[] = $mitra->user->name . ' (Maks Rp ' . number_format($batasMitra, 0, ',', '.') . ')';
                    }

                    // Aturan pulsa: maksimal 1x per mitra dalam bulan kontrak yang sama
                    $mintaPulsa = in_array((int) $mitra->id, $pulsaMitraIds, true);
                    $beriPulsa  = false;

                    if ($mintaPulsa) {
                        $sudahDapatPulsa = $kontrak->pekerjaan()
                            ->where('paket_data_pulsa', true)
                            ->exists();

                        if ($sudahDapatPulsa) {
                            $pulsaDitolak[] = $mitra->user->name;
                        } else {
                            $beriPulsa = true;
                        }
                    }

                    $kontrak->pekerjaan()->create([
                        'penugasan_id'        => $penugasan->id,
                        'koordinator_id'      => $penugasan->koordinator_id,
                        'urutan'              => (int) $kontrak->pekerjaan()->max('urutan') + 1,
                        'uraian_pekerjaan'    => $penugasan->uraian_pekerjaan,
                        'sebagai'             => $penugasan->sebagai,
                        'ro'                  => $penugasan->ro,
                        'kro_ro'              => $penugasan->kro_ro,
                        'komponen'            => $penugasan->komponen,
                        'volume'              => $vol,
                        'satuan'              => $penugasan->satuan,
                        'harga_satuan'        => $hargaSatuan,
                        'jumlah'              => $jumlah,
                        'paket_data_pulsa'    => $beriPulsa,
                        'ro_paket_data_pulsa' => $beriPulsa ? $roPulsaDipakai : null,
                        'tanggal_mulai'       => $penugasan->tanggal_mulai,
                        'tanggal_selesai'     => $penugasan->tanggal_selesai,
                    ]);

                    $dibuat++;
                }

                // === TARUH DI SINI (masih di dalam DB::transaction, setelah foreach selesai) ===
                if ($dibuat > 0 && $penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
                    $targetVol = round((float) $penugasan->total_volume, 2);
                    $finalVol  = round((float) $penugasan->pekerjaan()->sum('volume'), 2);

                    if ($dibuat > 0 && $penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
                        $targetVol = round((float) $penugasan->total_volume, 2);
                        $finalVol  = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
                        $selisih   = round($targetVol - $finalVol, 2);

                        if ($sementara) {
                            if ($finalVol - $targetVol > 0.001) {
                                throw ValidationException::withMessages([
                                    'volumes' => 'Total volume seluruh petugas (' . $this->fmtVol($finalVol) . ' ' . $penugasan->satuan
                                        . ') tidak boleh melebihi Total Volume tugas (' . $this->fmtVol($targetVol) . ' ' . $penugasan->satuan
                                        . '). Saat ini lebih ' . $this->fmtVol(abs($selisih)) . ' ' . $penugasan->satuan . '.',
                                ]);
                            }
                        } elseif (abs($selisih) > 0.001) {
                            $ket = $selisih > 0
                                ? 'kurang ' . $this->fmtVol($selisih) . ' ' . $penugasan->satuan
                                : 'lebih ' . $this->fmtVol(abs($selisih)) . ' ' . $penugasan->satuan;

                            throw ValidationException::withMessages([
                                'volumes' => 'Total volume seluruh petugas (' . $this->fmtVol($finalVol) . ' ' . $penugasan->satuan
                                    . ') harus sama persis dengan Total Volume tugas (' . $this->fmtVol($targetVol) . ' ' . $penugasan->satuan
                                    . '). Saat ini ' . $ket . '. Gunakan "Assign Sementara" jika ingin menyimpan sebagian dulu.',
                            ]);
                        }
                    }
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('gagal', 'Gagal mengassign petugas: ' . $e->getMessage());
        }

        if ($dibuat === 0) {
            $detail = [];
            if ($dilewati) {
                $detail[] = count($dilewati) . ' mitra sudah punya tugas yang sama pada bulan tersebut';
            }
            if ($terkunci) {
                $detail[] = count($terkunci) . ' mitra kontraknya sudah diverifikasi';
            }

            return back()->withInput()->with(
                'gagal',
                'Tidak ada petugas yang berhasil diassign' . ($detail ? ' (' . implode('; ', $detail) . ').' : '.')
            );
        }

        $pesan = $dibuat . ' mitra berhasil ditugaskan.';
        if ($dilewati) {
            $pesan .= ' ' . count($dilewati) . ' mitra dilewati karena sudah memiliki tugas yang sama.';
        }
        if ($terkunci) {
            $pesan .= ' ' . count($terkunci) . ' mitra dilewati karena kontrak bulan tersebut sudah diverifikasi.';
        }
        if ($pulsaDitolak) {
            $pesan .= ' Pulsa dilewati untuk ' . implode(', ', $pulsaDitolak) . ' karena sudah menerima pulsa di tugas lain pada bulan yang sama.';
        }
        if ($lewatBatas) {
            $pesan .= ' Perhatian: total honor bulan ini melebihi batas untuk ' . implode(', ', $lewatBatas) . '.';
        }

        if ($sementara && $penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
            $terassign = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
            $sisa      = round(max(0, (float) $penugasan->total_volume - $terassign), 2);
            if ($sisa > 0) {
                $pesan .= ' (Assign Sementara — sisa volume belum terisi: ' . $this->fmtVol($sisa) . ' ' . $penugasan->satuan . ').';
            }
        }

        return redirect()
            ->route($this->routeMap()['assign'], $penugasan)
            ->with('sukses', $pesan);
    }

    /** Ubah volume & pulsa 1 mitra pada halaman Assign Petugas */
    public function updatePetugas(Request $request, Penugasan $penugasan, KontrakPekerjaan $pekerjaan)
    {
        $this->otorisasiTugas($penugasan);
        abort_if((int) $pekerjaan->penugasan_id !== (int) $penugasan->id, 404);

        $pekerjaan->load('kontrak.mitra.user');
        if ($alasan = $this->alasanTerkunci($pekerjaan, 'diubah')) {
            return back()->with('gagal', $alasan);
        }

        $request->merge([
            'volume' => str_replace(',', '.', trim((string) $request->input('volume'))),
        ]);

        $data = $request->validate([
            'volume'              => 'required|numeric|gt:0|max:99999999',
            'paket_data_pulsa'    => 'nullable|boolean',
            'ro_paket_data_pulsa' => ['nullable', Rule::in(ReferensiPenugasan::daftar('ro_pulsa'))],
        ], [
            'volume.required' => 'Volume wajib diisi.',
            'volume.numeric'  => 'Volume harus berupa angka.',
            'volume.gt'       => 'Volume harus lebih dari 0.',
        ]);

        $kontrak   = $pekerjaan->kontrak;
        $nama      = $kontrak?->mitra?->user?->name ?? 'mitra';
        $mintaPulsa = $request->boolean('paket_data_pulsa');
        $beriPulsa  = $mintaPulsa;
        $pesanExtra = '';

        if ($mintaPulsa && $kontrak) {
            $sudahDiTugasLain = $kontrak->pekerjaan()
                ->where('paket_data_pulsa', true)
                ->where('id', '!=', $pekerjaan->id)
                ->exists();

            if ($sudahDiTugasLain) {
                $beriPulsa  = false;
                $pesanExtra = ' Pulsa tidak dapat ditambahkan karena ' . $nama . ' sudah mendapat pulsa di tugas lain pada bulan ini.';
            }
        }

        $roPulsa = $beriPulsa
            ? ($this->resolveRoPulsa($penugasan->kro_ro) ?: $pekerjaan->ro_paket_data_pulsa ?: ($data['ro_paket_data_pulsa'] ?? null))
            : null;

        $vol    = (float) $data['volume'];
        $jumlah = (int) round($vol * (int) $pekerjaan->harga_satuan);

        $pekerjaan->update([
            'volume'              => $vol,
            'jumlah'              => $jumlah,
            'paket_data_pulsa'    => $beriPulsa,
            'ro_paket_data_pulsa' => $roPulsa,
        ]);

        $peranAda   = $kontrak ? $kontrak->pekerjaan()->whereNotNull('sebagai')->pluck('sebagai')->all() : [];
        $batasMitra = BatasHonor::untukMitra($kontrak?->mitra?->wilayah, $peranAda ?: [$pekerjaan->sebagai]);
        $totalBulan = (int) ($kontrak?->pekerjaan()->sum('jumlah') ?? 0);
        $pesan      = 'Data ' . $nama . ' berhasil diperbarui.' . $pesanExtra;

        if ($batasMitra > 0 && $totalBulan > $batasMitra) {
            $pesan .= ' Perhatian: total honor bulan ini untuk ' . $nama . ' melebihi batas (Maks Rp '
                . number_format($batasMitra, 0, ',', '.') . ').';
        }

        return redirect()
            ->route($this->routeMap()['assign'], $penugasan)
            ->with('sukses', $pesan);
    }

    /** Hapus / keluarkan 1 mitra dari tugas & bersihkan kontrak jika kosong */
    public function hapusPetugas(Penugasan $penugasan, KontrakPekerjaan $pekerjaan)
    {
        $this->otorisasiTugas($penugasan);
        abort_if((int) $pekerjaan->penugasan_id !== (int) $penugasan->id, 404);

        $pekerjaan->load('kontrak.mitra.user');
        if ($alasan = $this->alasanTerkunci($pekerjaan, 'dihapus')) {
            return back()->with('gagal', $alasan);
        }

        $nama    = $pekerjaan->kontrak?->mitra?->user?->name ?? 'mitra';
        $kontrak = $pekerjaan->kontrak;

        DB::transaction(function () use ($pekerjaan, $kontrak) {
            $pekerjaan->delete();
            $this->bersihkanKontrakKosong($kontrak);
        });

        $sisaText = '';
        if ($penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
            $terassign = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
            $sisa      = round(max(0, (float) $penugasan->total_volume - $terassign), 2);
            if ($sisa > 0) {
                $sisaText = ' Sisa volume yang perlu diisi kembali: ' . $this->fmtVol($sisa) . ' ' . $penugasan->satuan . '.';
            }
        }

        return redirect()
            ->route($this->routeMap()['assign'], $penugasan)
            ->with('sukses', $nama . ' berhasil dikeluarkan dari tugas.' . $sisaText);
    }

    /** Toggle bayar honor untuk 1 mitra (hanya jika $bisaKelolaBayar = true) */
    public function ubahStatusBayarPekerjaan(Request $request, KontrakPekerjaan $pekerjaan)
    {
        abort_unless($this->bisaKelolaBayar, 403);
        if ($this->hanyaTugasSendiri && (int) $pekerjaan->koordinator_id !== (int) Auth::id()) {
            abort(403);
        }

        $dibayar = $request->boolean('dibayar');

        $pekerjaan->update([
            'honor_dibayar' => $dibayar,
            'dibayar_pada'  => $dibayar ? now() : null,
            'dibayar_oleh'  => $dibayar ? Auth::id() : null,
        ]);

        return response()->json([
            'dibayar'      => $dibayar,
            'dibayar_pada' => $pekerjaan->dibayar_pada?->format('d/m/Y H:i'),
        ]);
    }

    /** Toggle bayar seluruh mitra pada 1 Penugasan (hanya jika $bisaKelolaBayar = true) */
    public function ubahStatusBayar(Request $request, Penugasan $penugasan)
    {
        abort_unless($this->bisaKelolaBayar, 403);
        $this->otorisasiTugas($penugasan);

        if ($penugasan->pekerjaan()->count() === 0) {
            return response()->json([
                'message' => 'Belum ada petugas yang diassign pada tugas ini.',
            ], 422);
        }

        $dibayar = $request->boolean('dibayar');

        $penugasan->pekerjaan()
            ->where('honor_dibayar', !$dibayar)
            ->update([
                'honor_dibayar' => $dibayar,
                'dibayar_pada'  => $dibayar ? now() : null,
                'dibayar_oleh'  => $dibayar ? Auth::id() : null,
            ]);

        return response()->json([
            'dibayar'      => $dibayar,
            'dibayar_pada' => $dibayar ? now()->format('d/m/Y H:i') : null,
        ]);
    }

    /** Form edit tugas induk */
    public function edit(Penugasan $penugasan)
    {
        $this->otorisasiTugas($penugasan);
        $penugasan->load('pekerjaan.kontrak');

        if ($alasan = $this->alasanTugasTerkunci($penugasan, 'diubah')) {
            return redirect()->route($this->indexRoute)->with('gagal', $alasan);
        }

        return view('shared.penugasan.edit', $this->sharedData() + [
            'penugasan'      => $penugasan,
            'koordinator'    => $this->bisaPilihKoordinator ? $this->daftarKoordinator() : collect(),
            'daftarKro'      => ReferensiPenugasan::daftarUntukEdit('kro', $penugasan->kro_ro),
            'daftarKomponen' => ReferensiPenugasan::daftarUntukEdit('komponen', $penugasan->komponen),
            'daftarSatuan'   => ReferensiPenugasan::daftarUntukEdit('satuan', $penugasan->satuan),
        ]);
    }

    /** Simpan perubahan tugas induk dan sinkronkan ke seluruh mitra */
    public function update(Request $request, Penugasan $penugasan)
    {
        $this->otorisasiTugas($penugasan);
        $penugasan->load('pekerjaan.kontrak.mitra.user');

        if ($alasan = $this->alasanTugasTerkunci($penugasan, 'diubah')) {
            return redirect()->route($this->indexRoute)->with('gagal', $alasan);
        }

        $this->rapikanInput($request);
        $data = $request->validate($this->aturanTugas($penugasan), $this->pesanTugas());

        $koordinatorId = $this->bisaPilihKoordinator
            ? (int) $data['koordinator_id']
            : (int) $penugasan->koordinator_id;

        $tanggal        = Carbon::parse($data['tanggal_mulai']);
        $ro             = $this->gabungRo($data);
        $roPulsaTerbaru = $this->resolveRoPulsa($data['kro_ro'] ?? null);
        $hargaSatuan    = (int) $data['harga_satuan'];

        try {
            DB::transaction(function () use ($penugasan, $data, $koordinatorId, $tanggal, $ro, $roPulsaTerbaru, $hargaSatuan) {
                $penugasan->update([
                    'koordinator_id'      => $koordinatorId,
                    'uraian_pekerjaan'    => $data['uraian_pekerjaan'],
                    'sebagai'             => $data['sebagai'],
                    'total_volume'        => (float) $data['total_volume'],
                    'ro'                  => $ro,
                    'kro_ro'              => $data['kro_ro'] ?? null,
                    'komponen'            => $data['komponen'] ?? null,
                    'satuan'              => $data['satuan'],
                    'harga_satuan'        => $hargaSatuan,
                    'tanggal_mulai'       => $data['tanggal_mulai'],
                    'tanggal_selesai'     => $data['tanggal_selesai'],
                ]);

                foreach ($penugasan->pekerjaan as $pekerjaan) {
                    $kontrakLama = $pekerjaan->kontrak;

                    $kontrak = Kontrak::firstOrCreate(
                        [
                            'mitra_id'      => $kontrakLama->mitra_id,
                            'periode_tahun' => $tanggal->year,
                            'periode_bulan' => $tanggal->month,
                        ],
                        ['dibuat_oleh' => Auth::id()]
                    );

                    $pindah = $kontrak->getKey() !== $kontrakLama->getKey();

                    if ($pindah && ($kontrak->cek_kontrak || $kontrak->cek_spj)) {
                        $namaMitra = $kontrakLama->mitra?->user?->name ?? 'mitra';
                        throw ValidationException::withMessages([
                            'tanggal_mulai' => 'Kontrak ' . $namaMitra . ' pada bulan '
                                . $tanggal->translatedFormat('F Y')
                                . ' sudah diverifikasi, tugas tidak bisa dipindahkan ke sana.',
                        ]);
                    }

                    $kembar = $kontrak->pekerjaan()
                        ->where('uraian_pekerjaan', $data['uraian_pekerjaan'])
                        ->where('sebagai', $data['sebagai'])
                        ->where('id', '!=', $pekerjaan->id)
                        ->exists();

                    if ($kembar) {
                        $namaMitra = $kontrakLama->mitra?->user?->name ?? 'mitra';
                        throw ValidationException::withMessages([
                            'uraian_pekerjaan' => $namaMitra . ' sudah memiliki tugas dengan uraian yang sama pada bulan tersebut.',
                        ]);
                    }

                    if ($pindah) {
                        $pekerjaan->kontrak()->associate($kontrak);
                        $pekerjaan->urutan = (int) $kontrak->pekerjaan()->max('urutan') + 1;
                    }

                    $pekerjaan->forceFill([
                        'koordinator_id'      => $koordinatorId,
                        'uraian_pekerjaan'    => $data['uraian_pekerjaan'],
                        'sebagai'             => $data['sebagai'],
                        'ro'                  => $ro,
                        'kro_ro'              => $data['kro_ro'] ?? null,
                        'komponen'            => $data['komponen'] ?? null,
                        'satuan'              => $data['satuan'],
                        'harga_satuan'        => $hargaSatuan,
                        'jumlah'              => (int) round(((float) $pekerjaan->volume) * $hargaSatuan),
                        'ro_paket_data_pulsa' => $pekerjaan->paket_data_pulsa
                            ? ($roPulsaTerbaru ?: $pekerjaan->ro_paket_data_pulsa)
                            : null,
                        'tanggal_mulai'       => $data['tanggal_mulai'],
                        'tanggal_selesai'     => $data['tanggal_selesai'],
                    ])->save();
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('gagal', 'Gagal menyimpan perubahan: ' . $e->getMessage());
        }

        $assignedVol = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
        $targetVol   = round((float) $data['total_volume'], 2);
        $pesan       = 'Tugas "' . $data['uraian_pekerjaan'] . '" berhasil diperbarui.';

        if ($assignedVol > 0 && abs($assignedVol - $targetVol) > 0.001) {
            $pesan .= ' Perhatian: volume terassign saat ini (' . $this->fmtVol($assignedVol) . ' ' . $data['satuan']
                . ') belum sama dengan Total Volume baru (' . $this->fmtVol($targetVol) . ' ' . $data['satuan']
                . '). Silakan sesuaikan di Assign Petugas.';
        }

        if ($request->boolean('lanjut_assign')) {
            return redirect()
                ->route($this->routeMap()['assign'], $penugasan)
                ->with('sukses', $pesan);
        }

        return redirect()->route($this->indexRoute)->with('sukses', $pesan);
    }

    /** Hapus 1 tugas beserta seluruh penugasan mitranya */
    public function destroy(Penugasan $penugasan)
    {
        $this->otorisasiTugas($penugasan);
        $penugasan->load('pekerjaan.kontrak');

        if ($alasan = $this->alasanTugasTerkunci($penugasan, 'dihapus')) {
            return back()->with('gagal', $alasan);
        }

        $nama = $penugasan->uraian_pekerjaan;

        DB::transaction(function () use ($penugasan) {
            $kontraks = $penugasan->pekerjaan->pluck('kontrak')->filter()->unique('id');
            $penugasan->pekerjaan()->delete();
            $penugasan->delete();

            foreach ($kontraks as $kontrak) {
                $this->bersihkanKontrakKosong($kontrak);
            }
        });

        return redirect()
            ->route($this->indexRoute)
            ->with('sukses', 'Tugas "' . $nama . '" berhasil dihapus.');
    }

    /** Query penugasan induk dengan filter role, pencarian, status, dan panel filter */
    protected function filterQuery(Request $request): Builder
    {
        [$bulan, $bulanTahun, $bulanAngka] = $this->parseBulan($request);
        $q      = trim((string) $request->input('q', ''));
        $status = $request->input('status');

        $query = Penugasan::query()
            ->when($this->hanyaTugasSendiri, fn($query) => $query->where('koordinator_id', Auth::id()))
            ->when($bulanTahun && $bulanAngka, fn($query) => $query
                ->whereYear('tanggal_mulai', $bulanTahun)
                ->whereMonth('tanggal_mulai', $bulanAngka))
            ->when($q !== '', fn($query) => $query->where(function ($w) use ($q) {
                $w->where('uraian_pekerjaan', 'like', "%{$q}%")
                    ->orWhere('sebagai', 'like', "%{$q}%")
                    ->orWhere('ro', 'like', "%{$q}%")
                    ->orWhereHas('koordinator', fn($k) => $k
                        ->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%"))
                    ->orWhereHas('pekerjaan.kontrak.mitra.user', fn($u) => $u
                        ->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%"));
            }))
            ->when($status === 'kosong', fn($query) => $query->doesntHave('pekerjaan'))
            ->when($status === 'lunas', fn($query) => $query
                ->has('pekerjaan')
                ->whereDoesntHave('pekerjaan', fn($p) => $p->where('honor_dibayar', false)))
            ->when($status === 'belum', fn($query) => $query
                ->whereHas('pekerjaan', fn($p) => $p->where('honor_dibayar', false)));

        $parse = fn($v) => (int) preg_replace('/\D/', '', (string) $v);
        $min = $max = null;

        if ($request->input('honor_mode') === 'rentang') {
            if ($request->filled('honor_dari'))   $min = $parse($request->input('honor_dari'));
            if ($request->filled('honor_sampai')) $max = $parse($request->input('honor_sampai'));
        } elseif ($request->filled('honor_jumlah')) {
            $min = $max = $parse($request->input('honor_jumlah'));
        }

        if ($min !== null) {
            $query->whereRaw(
                '(SELECT COALESCE(SUM(jumlah), 0) FROM kontrak_pekerjaan WHERE kontrak_pekerjaan.penugasan_id = penugasan.id) >= ?',
                [$min]
            );
        }
        if ($max !== null) {
            $query->whereRaw(
                '(SELECT COALESCE(SUM(jumlah), 0) FROM kontrak_pekerjaan WHERE kontrak_pekerjaan.penugasan_id = penugasan.id) <= ?',
                [$max]
            );
        }

        if ($request->filled('wilayah')) {
            $query->whereHas('pekerjaan.kontrak.mitra', fn($m) => $m->where('wilayah', $request->input('wilayah')));
        }

        if ($this->bisaPilihKoordinator && $request->filled('koordinator')) {
            $query->where('koordinator_id', (int) $request->input('koordinator'));
        }

        $tugas = array_values(array_filter((array) $request->input('tugas', [])));
        if ($tugas) {
            $query->whereIn('uraian_pekerjaan', $tugas);
        }

        return $query;
    }

    /** Bayar massal (hanya jika $bisaKelolaBayar = true) */
    public function bayarMassal(Request $request)
    {
        abort_unless($this->bisaKelolaBayar, 403);

        $request->validate([
            'aksi'  => 'required|in:bayar,batal',
            'ids'   => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $dibayar = $request->input('aksi') === 'bayar';

        $penugasanIds = $request->boolean('semua_hasil')
            ? $this->filterQuery($request)->pluck('penugasan.id')
            : Penugasan::query()
            ->when($this->hanyaTugasSendiri, fn($q) => $q->where('koordinator_id', Auth::id()))
            ->whereIn('id', collect((array) $request->input('ids', []))->filter()->values())
            ->pluck('id');

        if ($penugasanIds->isEmpty()) {
            return back()->with('gagal', 'Belum ada tugas yang dipilih.');
        }

        $jumlah = KontrakPekerjaan::whereIn('penugasan_id', $penugasanIds)
            ->where('honor_dibayar', !$dibayar)
            ->update([
                'honor_dibayar' => $dibayar,
                'dibayar_pada'  => $dibayar ? now() : null,
                'dibayar_oleh'  => $dibayar ? Auth::id() : null,
            ]);

        if ($jumlah === 0) {
            return back()->with('gagal', 'Tidak ada data honor petugas yang berubah (belum ada petugas atau semua sudah berstatus '
                . ($dibayar ? 'dibayar).' : 'belum dibayar).'));
        }

        return back()->with('sukses', $jumlah . ' penugasan mitra berhasil ditandai '
            . ($dibayar ? 'sudah dibayar.' : 'belum dibayar.'));
    }

    /** Hapus banyak tugas sekaligus */
    public function hapusMassal(Request $request)
    {
        $request->validate([
            'ids'   => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $ids = $request->boolean('semua_hasil')
            ? $this->filterQuery($request)->pluck('penugasan.id')
            : Penugasan::query()
            ->when($this->hanyaTugasSendiri, fn($q) => $q->where('koordinator_id', Auth::id()))
            ->whereIn('id', collect((array) $request->input('ids', []))->filter()->values())
            ->pluck('id');

        if ($ids->isEmpty()) {
            return back()->with('gagal', 'Belum ada tugas yang dipilih.');
        }

        $dihapus  = 0;
        $dilewati = 0;

        Penugasan::with('pekerjaan.kontrak')
            ->whereIn('id', $ids)
            ->chunkById(100, function ($kelompok) use (&$dihapus, &$dilewati) {
                foreach ($kelompok as $penugasan) {
                    if ($this->alasanTugasTerkunci($penugasan, 'dihapus')) {
                        $dilewati++;
                        continue;
                    }

                    DB::transaction(function () use ($penugasan) {
                        $kontraks = $penugasan->pekerjaan->pluck('kontrak')->filter()->unique('id');
                        $penugasan->pekerjaan()->delete();
                        $penugasan->delete();

                        foreach ($kontraks as $kontrak) {
                            $this->bersihkanKontrakKosong($kontrak);
                        }
                    });
                    $dihapus++;
                }
            });

        if ($dihapus === 0) {
            return back()->with(
                'gagal',
                'Tidak ada tugas yang dihapus. Semua tugas yang dipilih memiliki honor sudah dibayar atau kontrak sudah diverifikasi.'
            );
        }

        $pesan = $dihapus . ' tugas berhasil dihapus.';
        if ($dilewati > 0) {
            $pesan .= ' ' . $dilewati . ' tugas dilewati karena memiliki petugas yang honornya sudah dibayar atau kontraknya sudah diverifikasi.';
        }

        return back()->with('sukses', $pesan);
    }

    /** Export hasil filter ke CSV atau PDF */
    public function export(Request $request)
    {
        [$bulan, $bulanTahun, $bulanAngka] = $this->parseBulan($request);

        $format       = $request->input('format') === 'pdf' ? 'pdf' : 'csv';
        $penugasanIds = $this->filterQuery($request)->pluck('penugasan.id');

        $daftar = KontrakPekerjaan::whereIn('penugasan_id', $penugasanIds)
            ->with('kontrak.mitra.user', 'koordinator')
            ->latest('id')
            ->get();

        $namaFile = 'penugasan-mitra-' . ($bulan !== '' ? $bulan . '-' : '') . now()->format('Ymd-His');
        $tgl = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '-';

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($daftar, $tgl) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");

                fputcsv($out, [
                    'No',
                    'Nama Mitra',
                    'Sobat ID',
                    'Uraian Pekerjaan',
                    'RO',
                    'Koordinator',
                    'Tanggal Mulai',
                    'Tanggal Selesai',
                    'Volume',
                    'Satuan',
                    'Honor',
                    'Status Pembayaran',
                    'Dibayar Pada',
                ], ';', '"', '');

                foreach ($daftar as $i => $p) {
                    $user = $p->kontrak?->mitra?->user;
                    fputcsv($out, [
                        $i + 1,
                        $user?->name,
                        '="' . $user?->username . '"',
                        $p->uraian_pekerjaan,
                        $p->ro,
                        $p->koordinator?->name,
                        $tgl($p->tanggal_mulai),
                        $tgl($p->tanggal_selesai),
                        $p->volume,
                        $p->satuan,
                        (int) ($p->jumlah ?? 0),
                        $p->honor_dibayar ? 'Sudah Dibayar' : 'Belum Dibayar',
                        $p->honor_dibayar ? ($p->dibayar_pada?->format('d/m/Y H:i') ?? '') : '',
                    ], ';', '"', '');
                }
                fclose($out);
            }, $namaFile . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $statusLabel = [
            'kosong' => 'Belum Ada Petugas',
            'lunas'  => 'Sudah Dibayar',
            'belum'  => 'Belum Dibayar',
        ][$request->input('status')] ?? 'Semua';

        $keterangan = ['Status: ' . $statusLabel];

        if ($bulanTahun && $bulanAngka) {
            $keterangan[] = 'Bulan: ' . Carbon::create($bulanTahun, $bulanAngka, 1)->locale('id')->translatedFormat('F Y');
        }

        if (trim((string) $request->input('q')) !== '') {
            $keterangan[] = 'Pencarian: "' . trim($request->input('q')) . '"';
        }
        if ($request->filled('wilayah')) {
            $keterangan[] = 'Wilayah: ' . $request->input('wilayah');
        }
        if ($this->bisaPilihKoordinator && $request->filled('koordinator')) {
            $keterangan[] = 'Koordinator: ' . (User::find($request->input('koordinator'))?->name ?? '-');
        }
        $tugas = array_filter((array) $request->input('tugas', []));
        if ($tugas) {
            $keterangan[] = 'Tugas: ' . implode(', ', $tugas);
        }

        $html = view($this->exportView, [
            'daftar'     => $daftar,
            'keterangan' => $keterangan,
            'tanggal'    => now()->translatedFormat('d F Y H:i'),
            'totalHonor' => (int) $daftar->sum('jumlah'),
        ])->render();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '.pdf"',
        ]);
    }

    /* ===================== Shared Context & Helper ===================== */

    /** Cocokkan RO Pulsa secara otomatis berdasarkan KRO pekerjaan */
    protected function resolveRoPulsa(?string $kro): ?string
    {
        $kro = trim((string) $kro);
        if ($kro === '') {
            return null;
        }

        $map = (array) config('penugasan.ro_pulsa_by_kro', []);
        if (!empty($map[$kro])) {
            return (string) $map[$kro];
        }

        $daftar = ReferensiPenugasan::daftar('ro_pulsa');
        foreach ($daftar as $roPulsa) {
            if (str_starts_with((string) $roPulsa, $kro . '.') || str_contains((string) $roPulsa, $kro)) {
                return (string) $roPulsa;
            }
        }

        $segmen = explode('.', $kro)[0] ?? '';
        if ($segmen !== '') {
            foreach ($daftar as $roPulsa) {
                if (str_starts_with((string) $roPulsa, $segmen)) {
                    return (string) $roPulsa;
                }
            }
        }

        return null;
    }

    private function parseBulan(Request $request): array
    {
        $bulan = (string) $request->input('bulan', '');
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan, $m)) {
            return [$bulan, (int) $m[1], (int) $m[2]];
        }

        return ['', null, null];
    }

    protected function bersihkanKontrakKosong(?Kontrak $kontrak): void
    {
        if (!$kontrak) {
            return;
        }

        $kosong        = $kontrak->pekerjaan()->doesntExist();
        $belumBernomor = empty($kontrak->nomor_kontrak) && empty($kontrak->nomor_urut_kontrak);

        if ($kosong && $belumBernomor && !$kontrak->cek_kontrak && !$kontrak->cek_spj) {
            $kontrak->delete();
        }
    }

    protected function routeMap(): array
    {
        return [
            'index'          => $this->indexRoute,
            'buat'           => $this->routePrefix . '.penugasan.buat',
            'simpan'         => $this->routePrefix . '.penugasan.simpan',
            'edit'           => $this->routePrefix . '.penugasan.edit',
            'update'         => $this->routePrefix . '.penugasan.update',
            'hapus'          => $this->routePrefix . '.penugasan.hapus',
            'bayar'          => $this->routePrefix . '.penugasan.bayar',
            'assign'         => $this->routePrefix . '.penugasan.assign',
            'assignSimpan'   => $this->routePrefix . '.penugasan.assign.simpan',
            'petugasUpdate'  => $this->routePrefix . '.penugasan.petugas.update',
            'petugasUpdateMassal' => $this->routePrefix . '.penugasan.petugas.update-massal',
            'petugasHapus'   => $this->routePrefix . '.penugasan.petugas.hapus',
            'pekerjaanBayar' => $this->routePrefix . '.penugasan.pekerjaan.bayar',
            'export'         => $this->routePrefix . '.penugasan.export',
            'bayarMassal'    => $this->routePrefix . '.penugasan.bayar-massal',
            'hapusMassal'    => $this->routePrefix . '.penugasan.hapus-massal',
        ];
    }

    private function fmtVol(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') ?: '0';
    }

    protected function sharedData(): array
    {
        return [
            'role'                 => $this->role,
            'layout'               => $this->layout,
            'routes'               => $this->routeMap(),
            'bisaPilihKoordinator' => $this->bisaPilihKoordinator,
            'bisaKelolaBayar'      => $this->bisaKelolaBayar,
        ];
    }

    protected function otorisasiTugas(Penugasan $penugasan): void
    {
        if ($this->hanyaTugasSendiri && (int) $penugasan->koordinator_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke tugas ini.');
        }
    }

    private function daftarKoordinator()
    {
        return User::where('role', 'koordinator')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'username']);
    }

    private function rapikanInput(Request $request): void
    {
        $merge = [
            'harga_satuan' => preg_replace('/\D/', '', (string) $request->input('harga_satuan')),
        ];

        if ($request->has('total_volume')) {
            $merge['total_volume'] = str_replace(',', '.', trim((string) $request->input('total_volume')));
        }

        $request->merge($merge);
    }

    private function gabungRo(array $data): ?string
    {
        return (!empty($data['kro_ro']) && !empty($data['komponen']))
            ? $data['kro_ro'] . '.' . $data['komponen']
            : null;
    }

    private function alasanTerkunci(KontrakPekerjaan $pekerjaan, string $kataKerja): ?string
    {
        if ($pekerjaan->honor_dibayar) {
            return 'Data ini tidak bisa ' . $kataKerja
                . ' karena honornya sudah ditandai dibayar.';
        }

        $kontrak = $pekerjaan->kontrak;
        if ($kontrak && ($kontrak->cek_kontrak || $kontrak->cek_spj)) {
            return 'Data ini tidak bisa ' . $kataKerja . ' karena kontraknya sudah diverifikasi.';
        }

        return null;
    }

    private function alasanTugasTerkunci(Penugasan $penugasan, string $kataKerja): ?string
    {
        foreach ($penugasan->pekerjaan as $p) {
            if ($p->honor_dibayar) {
                return 'Tugas ini tidak bisa ' . $kataKerja
                    . ' karena sudah ada petugas yang honornya dibayar.';
            }

            $kontrak = $p->kontrak;
            if ($kontrak && ($kontrak->cek_kontrak || $kontrak->cek_spj)) {
                return 'Tugas ini tidak bisa ' . $kataKerja
                    . ' karena kontrak salah satu petugas pada tugas ini sudah diverifikasi.';
            }
        }

        return null;
    }

    private function aturanTugas(?Penugasan $penugasan = null): array
    {
        $daftarKro      = ReferensiPenugasan::daftarUntukEdit('kro', $penugasan?->kro_ro);
        $daftarKomponen = ReferensiPenugasan::daftarUntukEdit('komponen', $penugasan?->komponen);
        $daftarSatuan   = ReferensiPenugasan::daftarUntukEdit('satuan', $penugasan?->satuan);

        $aturan = [
            'uraian_pekerjaan' => 'required|string|max:255',
            'sebagai'          => ['required', Rule::in(['Pengolah', 'Pendata'])],
            'kro_ro'           => ['nullable', 'required_with:komponen', Rule::in($daftarKro)],
            'komponen'         => ['nullable', 'required_with:kro_ro', Rule::in($daftarKomponen)],
            'satuan'           => ['required', Rule::in($daftarSatuan)],
            'harga_satuan'     => 'required|integer|min:1',
            'total_volume'     => 'required|numeric|gt:0|max:99999999',
            'tanggal_mulai'    => 'required|date',
            'tanggal_selesai'  => [
                'required',
                'date',
                'after_or_equal:tanggal_mulai',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $mulaiRaw = request()->input('tanggal_mulai');
                    if (!$mulaiRaw || !$value) {
                        return;
                    }

                    try {
                        $mulai   = Carbon::parse($mulaiRaw);
                        $selesai = Carbon::parse($value);

                        if ($mulai->year !== $selesai->year || $mulai->month !== $selesai->month) {
                            $fail('Tanggal mulai dan tanggal selesai tidak boleh berada di bulan yang berbeda.');
                        }
                    } catch (\Throwable $e) {
                        // Format tanggal tidak valid akan ditangani rule 'date'
                    }
                },
            ],
        ];

        if ($this->bisaPilihKoordinator) {
            $aturan['koordinator_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'koordinator')->where('is_active', true),
            ];
        }

        return $aturan;
    }

    /** Simpan perubahan volume & pulsa semua petugas terdaftar sekaligus (memastikan total volume tetap pas) */
    public function updatePetugasMassal(Request $request, Penugasan $penugasan)
    {
        $sementara = $request->boolean('simpan_sementara');

        $this->otorisasiTugas($penugasan);

        $daftarPekerjaan = $penugasan->pekerjaan()
            ->with('kontrak.mitra.user')
            ->orderBy('id')
            ->get();

        if ($daftarPekerjaan->isEmpty()) {
            return back()->with('gagal', 'Belum ada petugas pada tugas ini.');
        }

        $volumesInput = collect((array) $request->input('volumes', []))
            ->map(fn($v) => is_string($v) ? str_replace(',', '.', trim($v)) : $v)
            ->all();

        $pulsaInput = array_map('intval', array_keys((array) $request->input('pulsa', [])));
        $roPulsaOtomatis = $this->resolveRoPulsa($penugasan->kro_ro);

        $errors = [];
        foreach ($daftarPekerjaan as $p) {
            if ($this->alasanTerkunci($p, 'diubah')) {
                continue;
            }
            $vol = $volumesInput[$p->id] ?? null;
            if ($vol === null || $vol === '' || !is_numeric($vol) || (float) $vol <= 0 || (float) $vol > 99999999) {
                $nama = $p->kontrak?->mitra?->user?->name ?? ('petugas #' . $p->id);
                $errors["volumes.{$p->id}"] = 'Volume untuk ' . $nama . ' wajib berupa angka lebih dari 0.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $pulsaDitolak = [];
        $lewatBatas   = [];

        try {
            DB::transaction(function () use (
                $penugasan,
                $daftarPekerjaan,
                $volumesInput,
                $pulsaInput,
                $roPulsaOtomatis,
                &$pulsaDitolak,
                &$lewatBatas,
                $sementara
            ) {
                foreach ($daftarPekerjaan as $p) {
                    if ($this->alasanTerkunci($p, 'diubah')) {
                        continue;
                    }

                    $kontrak    = $p->kontrak;
                    $mitra      = $kontrak?->mitra;
                    $nama       = $mitra?->user?->name ?? 'mitra';
                    $vol        = (float) $volumesInput[$p->id];
                    $jumlah     = (int) round($vol * (int) $p->harga_satuan);
                    $mintaPulsa = in_array((int) $p->id, $pulsaInput, true);
                    $beriPulsa  = $mintaPulsa;

                    if ($mintaPulsa && $kontrak) {
                        $sudahDiTugasLain = $kontrak->pekerjaan()
                            ->where('paket_data_pulsa', true)
                            ->where('id', '!=', $p->id)
                            ->exists();

                        if ($sudahDiTugasLain) {
                            $beriPulsa      = false;
                            $pulsaDitolak[] = $nama;
                        }
                    }

                    $roPulsa = $beriPulsa
                        ? ($roPulsaOtomatis ?: $p->ro_paket_data_pulsa)
                        : null;

                    $p->update([
                        'volume'              => $vol,
                        'jumlah'              => $jumlah,
                        'paket_data_pulsa'    => $beriPulsa,
                        'ro_paket_data_pulsa' => $roPulsa,
                    ]);
                }

                if ($penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
                    $targetVol = round((float) $penugasan->total_volume, 2);
                    $finalVol  = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
                    $selisih   = round($targetVol - $finalVol, 2);

                    if ($sementara) {
                        if ($finalVol - $targetVol > 0.001) {
                            throw ValidationException::withMessages([
                                'volumes' => 'Total volume seluruh petugas (' . $this->fmtVol($finalVol) . ' ' . $penugasan->satuan
                                    . ') tidak boleh melebihi Total Volume tugas (' . $this->fmtVol($targetVol) . ' ' . $penugasan->satuan
                                    . '). Saat ini lebih ' . $this->fmtVol(abs($selisih)) . ' ' . $penugasan->satuan . '.',
                            ]);
                        }
                    } elseif (abs($selisih) > 0.001) {
                        $ket = $selisih > 0
                            ? 'kurang ' . $this->fmtVol($selisih) . ' ' . $penugasan->satuan
                            : 'lebih ' . $this->fmtVol(abs($selisih)) . ' ' . $penugasan->satuan;

                        throw ValidationException::withMessages([
                            'volumes' => 'Total volume petugas terdaftar (' . $this->fmtVol($finalVol) . ' ' . $penugasan->satuan
                                . ') harus sama persis dengan Total Volume tugas (' . $this->fmtVol($targetVol) . ' ' . $penugasan->satuan
                                . '). Saat ini ' . $ket . '. Gunakan "Simpan Sementara" jika masih akan ditambah lagi.',
                        ]);
                    }
                }

                // Cek peringatan batas honor setelah update
                foreach ($daftarPekerjaan->groupBy('kontrak_id') as $kontrakGroup) {
                    $k = $kontrakGroup->first()->kontrak;
                    $m = $k?->mitra;
                    if (!$k || !$m) {
                        continue;
                    }
                    $peranAda   = $k->pekerjaan()->whereNotNull('sebagai')->pluck('sebagai')->all();
                    $batasMitra = BatasHonor::untukMitra($m->wilayah, $peranAda ?: [$penugasan->sebagai]);
                    $totalBulan = (int) $k->pekerjaan()->sum('jumlah');

                    if ($batasMitra > 0 && $totalBulan > $batasMitra) {
                        $lewatBatas[] = ($m->user?->name ?? 'Mitra') . ' (Maks Rp ' . number_format($batasMitra, 0, ',', '.') . ')';
                    }
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->with('gagal', 'Gagal menyimpan perubahan: ' . $e->getMessage());
        }

        $pesan = 'Pembagian volume & pulsa petugas berhasil disimpan.';
        if ($pulsaDitolak) {
            $pesan .= ' Pulsa dilewati untuk ' . implode(', ', $pulsaDitolak) . ' karena sudah mendapat pulsa di tugas lain bulan ini.';
        }
        if ($lewatBatas) {
            $pesan .= ' Perhatian: total honor bulan ini melebihi batas untuk ' . implode(', ', $lewatBatas) . '.';
        }
        if ($sementara && $penugasan->total_volume !== null && (float) $penugasan->total_volume > 0) {
            $terassign = round((float) $penugasan->pekerjaan()->sum('volume'), 2);
            $sisa      = round(max(0, (float) $penugasan->total_volume - $terassign), 2);
            if ($sisa > 0) {
                $pesan .= ' (Simpan Sementara — sisa volume belum terisi: ' . $this->fmtVol($sisa) . ' ' . $penugasan->satuan . ').';
            }
        }

        return redirect()
            ->route($this->routeMap()['assign'], $penugasan)
            ->with('sukses', $pesan);
    }

    private function pesanTugas(): array
    {
        return [
            'uraian_pekerjaan.required'      => 'Uraian pekerjaan wajib diisi.',
            'sebagai.required'               => 'Pilih peran tugas (Pengolah atau Pendata).',
            'sebagai.in'                     => 'Pilihan peran tidak valid.',
            'total_volume.required'          => 'Total volume tugas wajib diisi.',
            'total_volume.numeric'           => 'Total volume tugas harus berupa angka.',
            'total_volume.gt'                => 'Total volume tugas harus lebih dari 0.',
            'koordinator_id.required'        => 'Pilih koordinator yang memegang tugas.',
            'koordinator_id.exists'          => 'Koordinator yang dipilih tidak valid atau tidak aktif.',
            'kro_ro.in'                      => 'Pilihan KRO tidak valid.',
            'kro_ro.required_with'           => 'KRO wajib dipilih jika Komponen diisi.',
            'komponen.in'                    => 'Pilihan komponen tidak valid.',
            'komponen.required_with'         => 'Komponen wajib dipilih jika KRO diisi.',
            'satuan.required'                => 'Satuan wajib dipilih.',
            'satuan.in'                      => 'Pilihan satuan tidak valid.',
            'harga_satuan.required'          => 'Harga satuan wajib diisi.',
            'harga_satuan.min'               => 'Harga satuan harus lebih dari 0.',
            'tanggal_mulai.required'         => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required'       => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
