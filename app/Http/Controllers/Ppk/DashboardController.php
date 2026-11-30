<?php

namespace App\Http\Controllers\Ppk;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Support\Nama;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tz         = 'Asia/Makassar';
        $sekarang   = now($tz);
        $hariIni    = $sekarang->toDateString();
        $batasHonor = (int) config('mitra.batas_honor', config('penugasan.batas_honor', 3500000));

        /* ---------- Bulan yang dilihat (?bulan=YYYY-MM) ---------- */
        $param = $request->query('bulan');
        $param = is_string($param) ? $param : '';

        $bulan = $sekarang->copy()->startOfMonth()->startOfDay();
        if (
            preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $param, $mm)
            && (int) $mm[1] >= 2000 && (int) $mm[1] <= 2100
        ) {
            $bulan = Carbon::create((int) $mm[1], (int) $mm[2], 1, 0, 0, 0, $tz);
        }

        $bulanKey        = $bulan->format('Y-m');
        $bulanSebelumnya = $bulan->copy()->subMonth()->format('Y-m');
        $bulanBerikutnya = $bulan->copy()->addMonth()->format('Y-m');
        $awalBulan       = $bulan->copy()->startOfMonth();
        $akhirBulan      = $bulan->copy()->endOfMonth()->startOfDay();
        $awalStr         = $awalBulan->toDateString();
        $akhirStr        = $akhirBulan->toDateString();

        $bulanIni   = $bulanKey === $sekarang->format('Y-m');
        $bulanLewat = ! $bulanIni && $akhirBulan->lt($sekarang->copy()->startOfDay());

        if ($bulanIni) {
            $acuan       = $hariIni;
            $hariDipilih = $hariIni;
        } elseif ($bulanLewat) {
            $acuan       = $akhirStr;
            $hariDipilih = $akhirStr;
        } else {
            $acuan       = $awalStr;
            $hariDipilih = $awalStr;
        }

        /* ---------- Daftar bulan untuk dropdown ---------- */
        $kunciBulan = collect();
        for ($i = 1; $i <= 12; $i++) {
            $kunciBulan->push(sprintf('%d-%02d', $sekarang->year, $i));
        }
        DB::table('kontrak')->select('periode_tahun', 'periode_bulan')->distinct()->get()
            ->each(fn($r) => $kunciBulan->push(sprintf('%d-%02d', $r->periode_tahun, $r->periode_bulan)));
        $kunciBulan->push($bulanKey);

        $opsiBulan = $kunciBulan->unique()->sort()->values()->map(function ($k) use ($tz, $sekarang) {
            [$y, $m] = array_map('intval', explode('-', $k));
            $d = Carbon::create($y, $m, 1, 0, 0, 0, $tz)->locale('id');

            return ['k' => $k, 't' => $d->translatedFormat('F') . ($y !== $sekarang->year ? ' ' . $y : '')];
        });
        $labelBulan = $opsiBulan->firstWhere('k', $bulanKey)['t'] ?? $bulan->copy()->locale('id')->translatedFormat('F');

        /* ---------- Progres pembayaran & Total Honor bulan terpilih ---------- */
        $bayarBulan = DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->where('k.periode_tahun', $bulan->year)
            ->where('k.periode_bulan', $bulan->month)
            ->selectRaw('coalesce(sum(kp.jumlah), 0) as total,
                         coalesce(sum(case when kp.honor_dibayar = 1 then kp.jumlah else 0 end), 0) as dibayar')
            ->first();

        $totalHonor  = (int) ($bayarBulan->total ?? 0);
        $dibayar     = (int) ($bayarBulan->dibayar ?? 0);
        $persenBayar = $totalHonor > 0 ? (int) round(($dibayar / $totalHonor) * 100) : 0;

        /* ---------- Tren Total Honor (bulan terpilih vs bulan sebelumnya) ---------- */
        $blnSebelum = $bulan->copy()->subMonthNoOverflow();
        $honorLalu  = (int) DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->where('k.periode_tahun', $blnSebelum->year)
            ->where('k.periode_bulan', $blnSebelum->month)
            ->sum('kp.jumlah');

        if ($honorLalu <= 0) {
            $trenHonor = $totalHonor <= 0
                ? ['teks' => 'Tetap 0%', 'kelas' => 'neutral']
                : ['teks' => 'Baru bln ini', 'kelas' => 'lime'];
        } else {
            $diff = (int) round((($totalHonor - $honorLalu) / $honorLalu) * 100);
            if ($diff > 0) {
                $trenHonor = ['teks' => 'Naik ' . $diff . '%', 'kelas' => 'lime'];
            } elseif ($diff < 0) {
                $trenHonor = ['teks' => 'Turun ' . abs($diff) . '%', 'kelas' => 'warn'];
            } else {
                $trenHonor = ['teks' => 'Tetap 0%', 'kelas' => 'neutral'];
            }
        }

        /* ---------- Ringkasan Kontrak & SPJ bulan terpilih ---------- */
        $kontraksBulan = DB::table('kontrak as k')
            ->join('kontrak_pekerjaan as kp', 'kp.kontrak_id', '=', 'k.id')
            ->join('mitra as m', 'm.id', '=', 'k.mitra_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('k.periode_tahun', $bulan->year)
            ->where('k.periode_bulan', $bulan->month)
            ->groupBy('k.id', 'm.id', 'u.name', 'k.nomor_kontrak', 'k.tanggal_spk', 'k.cek_kontrak', 'k.cek_spj')
            ->selectRaw('k.id, m.id as mitra_id, u.name as nama, k.nomor_kontrak, k.tanggal_spk,
                         k.cek_kontrak, k.cek_spj, coalesce(sum(kp.jumlah), 0) as honor')
            ->orderByDesc('honor')
            ->get();

        $totalKontrak = $kontraksBulan->count();
        $sudahNomor   = $kontraksBulan->filter(fn($c) => !empty($c->nomor_kontrak) && !empty($c->tanggal_spk))->count();
        $cekKontrak   = $kontraksBulan->where('cek_kontrak', true)->count();
        $cekSpj       = $kontraksBulan->where('cek_spj', true)->count();
        $spjLengkap   = $kontraksBulan->filter(fn($c) => $c->cek_kontrak && $c->cek_spj)->count();

        $progres          = [];
        $statusKontrak    = collect();
        $mitraPenuh       = 0;
        $hampirPenuh      = 0;

        foreach ($kontraksBulan as $c) {
            $honor = (int) $c->honor;
            $nama  = Nama::rapikan($c->nama);

            if ($batasHonor > 0 && $honor >= $batasHonor) {
                $mitraPenuh++;
            } elseif ($batasHonor > 0 && $honor >= $batasHonor * 0.8) {
                $hampirPenuh++;
            }

            if (empty($c->nomor_kontrak)) {
                $docKey   = 'belum';
                $docLabel = 'Belum Bernomor';
                $badgeCls = 'penuh';
            } elseif (!$c->cek_kontrak) {
                $docKey   = 'belum';
                $docLabel = 'Belum Verif.';
                $badgeCls = 'warn';
            } elseif (!$c->cek_spj) {
                $docKey   = 'menunggu_spj';
                $docLabel = 'Menunggu SPJ';
                $badgeCls = 'bertugas';
            } else {
                $docKey   = 'lengkap';
                $docLabel = 'Lengkap';
                $badgeCls = 'tersedia';
            }

            $progres[] = [
                'id'          => $c->id,
                'nama'        => $nama,
                'label'       => Nama::pendek($nama),
                'status'      => $docKey,
                'status_teks' => $docLabel,
                'total'       => $honor,
            ];

            $statusKontrak->push([
                'nama'        => $nama,
                'nomor'       => $c->nomor_kontrak ?: 'Belum bernomor',
                'status'      => $docLabel,
                'badge_kelas' => $badgeCls,
            ]);
        }

        $statusKontrak = $statusKontrak->take(15)->values();

        /* ---------- Kalender (Senin - Minggu) ---------- */
        $kunci  = "concat_ws('|', uraian_pekerjaan, tanggal_mulai, tanggal_selesai)";
        $hitung = fn() => DB::table('kontrak_pekerjaan')->selectRaw("count(distinct $kunci) as n");

        $calStart = $bulan->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $calEnd   = $bulan->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay();

        $grup = DB::table('kontrak_pekerjaan as kp')
            ->whereNotNull('kp.tanggal_mulai')
            ->whereNotNull('kp.tanggal_selesai')
            ->where('kp.tanggal_mulai', '<=', $calEnd->toDateString())
            ->where('kp.tanggal_selesai', '>=', $calStart->toDateString())
            ->groupBy('kp.uraian_pekerjaan', 'kp.tanggal_mulai', 'kp.tanggal_selesai')
            ->selectRaw('kp.uraian_pekerjaan, kp.tanggal_mulai, kp.tanggal_selesai')
            ->get();

        $formatRentang = function (Carbon $mulai, Carbon $selesai) {
            if ($mulai->year === $selesai->year && $mulai->month === $selesai->month) {
                return $mulai->day . ' sd. ' . $selesai->copy()->locale('id')->translatedFormat('j F');
            }
            if ($mulai->year === $selesai->year) {
                return $mulai->copy()->locale('id')->translatedFormat('j M')
                    . ' sd. ' . $selesai->copy()->locale('id')->translatedFormat('j M');
            }

            return $mulai->copy()->locale('id')->translatedFormat('j M Y')
                . ' sd. ' . $selesai->copy()->locale('id')->translatedFormat('j M Y');
        };

        $tugas = [];
        foreach ($grup as $g) {
            $mulai   = Carbon::parse($g->tanggal_mulai, $tz)->startOfDay();
            $selesai = Carbon::parse($g->tanggal_selesai, $tz)->startOfDay();
            $rentang = $formatRentang($mulai, $selesai);

            $dari   = $mulai->greaterThan($calStart) ? $mulai : $calStart->copy();
            $sampai = $selesai->lessThan($calEnd) ? $selesai : $calEnd->copy();

            for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
                $sisa  = (int) $d->diffInDays($selesai, false);
                $badge = null;
                if ($sisa === 0) {
                    $badge = 'Hari Ini';
                } elseif ($sisa > 0 && $sisa <= 7) {
                    $badge = $sisa . ' Hari Lagi';
                }

                $tugas[$d->toDateString()][] = [
                    'judul'    => $g->uraian_pekerjaan ?: '(tanpa uraian)',
                    'rentang'  => $rentang,
                    'deadline' => $d->isSameDay($selesai),
                    'badge'    => $badge,
                ];
            }
        }
        $tugas = collect($tugas)
            ->map(fn($items) => collect($items)->sortByDesc('deadline')->values()->all())
            ->all();

        /* ---------- Aktivitas penugasan ---------- */
        $aktivitas = DB::table('kontrak_pekerjaan as kp')
            ->whereNotNull('kp.uraian_pekerjaan')
            ->where('kp.tanggal_mulai', '<=', $akhirStr)
            ->where('kp.tanggal_selesai', '>=', $awalStr)
            ->groupBy('kp.uraian_pekerjaan', 'kp.tanggal_mulai', 'kp.tanggal_selesai')
            ->selectRaw('kp.uraian_pekerjaan as judul, kp.tanggal_mulai as mulai, kp.tanggal_selesai as selesai, max(kp.id) as terakhir')
            ->orderByDesc('terakhir')
            ->limit(20)
            ->get()
            ->map(function ($a) use ($tz, $formatRentang) {
                $mulai   = $a->mulai ? Carbon::parse($a->mulai, $tz)->startOfDay() : null;
                $selesai = $a->selesai ? Carbon::parse($a->selesai, $tz)->startOfDay() : null;

                $a->periode = ($mulai && $selesai) ? $formatRentang($mulai, $selesai) : '-';

                return $a;
            });

        /* ---------- Perlu Perhatian PPK ---------- */
        $belumNomor = $totalKontrak - $sudahNomor;
        $belumVerif = $totalKontrak - $spjLengkap;

        $telat = (int) DB::table('kontrak_pekerjaan')
            ->whereBetween('tanggal_selesai', [$awalStr, $akhirStr])
            ->where('tanggal_selesai', '<', $hariIni)
            ->where(fn($w) => $w->where('honor_dibayar', false)->orWhereNull('honor_dibayar'))
            ->count();

        $perhatian = collect([
            ['judul' => $belumNomor . ' Kontrak',  'ket' => 'Belum Bernomor / Tanggal SPK',     'level' => 'merah',  'jumlah' => $belumNomor,  'url' => route('ppk.kontrak', ['status' => 'belum_nomor'])],
            ['judul' => $belumVerif . ' Kontrak',  'ket' => 'Menunggu Verifikasi Kontrak / SPJ', 'level' => 'kuning', 'jumlah' => $belumVerif,  'url' => route('ppk.kontrak', ['status' => 'belum_kontrak'])],
            ['judul' => $telat . ' Tugas',         'ket' => 'Lewat deadline, honor belum dibayar', 'level' => 'merah',  'jumlah' => $telat,       'url' => route('ppk.penugasan', ['status' => 'belum'])],
            ['judul' => $mitraPenuh . ' Mitra',    'ket' => 'Mencapai batas honor bulanan',     'level' => 'merah',  'jumlah' => $mitraPenuh,  'url' => null],
            ['judul' => $hampirPenuh . ' Mitra',   'ket' => 'Mendekati batas honor (80%+)',     'level' => 'kuning', 'jumlah' => $hampirPenuh, 'url' => null],
        ])->filter(fn($p) => $p['jumlah'] > 0)->values();

        /* ---------- Kesiapan Dokumen (bar horizontal kanan bawah) ---------- */
        $dokumenBars = [
            ['label' => 'Bernomor SPK',  'jumlah' => $sudahNomor, 'warna' => '#171412'],
            ['label' => 'Verif Kontrak', 'jumlah' => $cekKontrak, 'warna' => '#C59B27'],
            ['label' => 'SPJ Lengkap',   'jumlah' => $cekSpj,     'warna' => '#E6BE53'],
        ];

        /* ---------- Notifikasi (popover lonceng) ---------- */
        $notifikasi = $perhatian->map(fn($p) => [
            'judul' => $p['judul'],
            'ket'   => $p['ket'],
            'level' => $p['level'],
            'ikon'  => 'warn',
            'url'   => $p['url'],
            'waktu' => null,
        ])->values();

        $notifPenting = $perhatian->count();

        return view('ppk.dashboard', compact(
            'persenBayar',
            'totalHonor',
            'trenHonor',
            'totalKontrak',
            'spjLengkap',
            'batasHonor',
            'progres',
            'statusKontrak',
            'aktivitas',
            'perhatian',
            'dokumenBars',
            'tugas',
            'bulan',
            'bulanKey',
            'bulanSebelumnya',
            'bulanBerikutnya',
            'labelBulan',
            'opsiBulan',
            'hariIni',
            'hariDipilih',
            'calStart',
            'calEnd',
            'notifikasi',
            'notifPenting'
        ));
    }
}
