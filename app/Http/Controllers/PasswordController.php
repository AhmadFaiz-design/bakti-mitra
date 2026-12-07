<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\NotifikasiSistem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    /** Ubah password dari dalam akun (semua role) */
    public function ubahPassword(Request $request)
    {
        /** @var User $user */
        $user = User::findOrFail(Auth::id());

        $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password_lama.required'  => 'Password lama wajib diisi.',
            'password_baru.required'  => 'Password baru wajib diisi.',
            'password_baru.min'       => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password_baru.different' => 'Password baru harus berbeda dengan password lama.',
        ]);

        if (!Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'message' => 'Password lama yang Anda masukkan salah.',
            ], 422);
        }

        $user->forceFill([
            'password' => $request->password_baru,
        ])->save();

        $this->kirimNotifikasiPassword($user, 'ubah');

        return response()->json([
            'message' => 'Password akun Anda berhasil diperbarui.',
        ]);
    }

    /** Ajukan lupa / reset password dari halaman Login */
    public function ajukanReset(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:100',
        ], [
            'username.required' => 'Masukkan Sobat ID atau NIP Anda.',
        ]);

        $user = User::where('username', trim($data['username']))
            ->where('is_active', true)
            ->first();

        if ($user) {
            // Cegah spam notifikasi berulang dalam 15 menit terakhir untuk akun yang sama
            $sudahAda = NotifikasiSistem::where('judul', 'Permintaan Reset Password')
                ->where('ket', 'like', '%(' . $user->username . ' %')
                ->whereNull('dibaca_pada')
                ->where('created_at', '>=', now()->subMinutes(15))
                ->exists();

            if (!$sudahAda) {
                $this->kirimNotifikasiPassword($user, 'reset');
            }
        }

        return back()->with(
            'sukses',
            'Permintaan reset password telah dikirim ke Admin. Silakan hubungi Admin untuk mendapatkan password baru.'
        );
    }

    /** Tandai 1 notifikasi sebagai sudah dibaca */
    public function bacaNotif(NotifikasiSistem $notifikasi)
    {
        abort_if((int) $notifikasi->user_id !== (int) Auth::id(), 403);

        if (!$notifikasi->dibaca_pada) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    /** Tandai semua notifikasi milik user login sebagai sudah dibaca */
    public function bacaSemuaNotif()
    {
        NotifikasiSistem::where('user_id', Auth::id())
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Logika penerima notifikasi berdasarkan role */
    private function kirimNotifikasiPassword(User $pelaku, string $jenis): void
    {
        $role      = strtolower((string) $pelaku->role);
        $roleLabel = match ($role) {
            'admin'       => 'Admin',
            'ppk'         => 'PPK',
            'koordinator' => 'Koordinator / PML',
            default       => 'Mitra',
        };

        $isReset = $jenis === 'reset';
        $judul   = $isReset
            ? 'Permintaan Reset Password'
            : $roleLabel . ' Mengganti Password';
        $ket     = $isReset
            ? "{$pelaku->name} ({$pelaku->username} · {$roleLabel}) meminta reset password akun."
            : "{$pelaku->name} ({$pelaku->username}) baru saja mengganti password akunnya.";
        $level   = $isReset ? 'merah' : 'kuning';

        $adminIds = User::where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $pelaku->id)
            ->pluck('id');

        $urlAdmin = null;
        if ($role === 'mitra') {
            $mitraId  = Mitra::where('user_id', $pelaku->id)->value('id');
            $urlAdmin = $mitraId ? route('admin.mitra.edit', $mitraId) : route('admin.datamitra');
        } elseif ($role === 'koordinator') {
            $urlAdmin = route('admin.koordinator.edit', $pelaku->id);
        }

        $baris = [];
        $now   = now();

        foreach ($adminIds as $aid) {
            $baris[] = [
                'user_id'    => $aid,
                'judul'      => $judul,
                'ket'        => $ket,
                'level'      => $level,
                'ikon'       => 'warn',
                'url'        => $urlAdmin,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Khusus Mitra: kirim juga ke Koordinator/PML yang sedang menugaskan mitra tsb
        if ($role === 'mitra') {
            $tz      = 'Asia/Makassar';
            $skrg    = now($tz);
            $hariIni = $skrg->toDateString();

            $koorIds = DB::table('kontrak_pekerjaan as kp')
                ->join('kontrak as k', 'k.id', '=', 'kp.kontrak_id')
                ->join('mitra as m', 'm.id', '=', 'k.mitra_id')
                ->where('m.user_id', $pelaku->id)
                ->whereNotNull('kp.koordinator_id')
                ->where(function ($w) use ($hariIni, $skrg) {
                    $w->where(function ($d) use ($hariIni) {
                        $d->whereNotNull('kp.tanggal_mulai')
                            ->whereNotNull('kp.tanggal_selesai')
                            ->where('kp.tanggal_mulai', '<=', $hariIni)
                            ->where('kp.tanggal_selesai', '>=', $hariIni);
                    })->orWhere(function ($p) use ($skrg) {
                        $p->where('k.periode_tahun', $skrg->year)
                            ->where('k.periode_bulan', $skrg->month);
                    });
                })
                ->distinct()
                ->pluck('kp.koordinator_id');

            $koorAktif = User::whereIn('id', $koorIds)
                ->where('role', 'koordinator')
                ->where('is_active', true)
                ->pluck('id');

            foreach ($koorAktif as $kid) {
                $baris[] = [
                    'user_id'    => $kid,
                    'judul'      => $judul,
                    'ket'        => $ket,
                    'level'      => $level,
                    'ikon'       => 'warn',
                    'url'        => route('koordinator.datamitra'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($baris) {
            NotifikasiSistem::insert($baris);
        }
    }
}
