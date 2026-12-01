<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferensiPenugasan extends Model
{
    protected $table = 'referensi_penugasan';

    protected $fillable = [
        'jenis',
        'kode',
        'keterangan',
        'aktif',
        'urutan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'aktif'  => 'boolean',
        'urutan' => 'integer',
    ];

    public const JENIS_LABEL = [
        'kro'      => 'KRO',
        'komponen' => 'Komponen',
        'satuan'   => 'Satuan',
        'ro_pulsa' => 'RO Pulsa',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Ambil daftar kode aktif dari database (fallback ke config jika belum ada data di DB) */
    public static function daftar(string $jenis): array
    {
        if (!static::where('jenis', $jenis)->exists()) {
            return array_values((array) config('penugasan.' . $jenis, []));
        }

        return static::where('jenis', $jenis)
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->pluck('kode')
            ->all();
    }

    /** Pastikan nilai lama pada tugas yang sedang diedit tetap muncul walau sudah dinonaktifkan */
    public static function daftarUntukEdit(string $jenis, ?string $nilaiSaatIni): array
    {
        $daftar = static::daftar($jenis);
        $nilai  = trim((string) $nilaiSaatIni);

        if ($nilai !== '' && !in_array($nilai, $daftar, true)) {
            $daftar[] = $nilai;
        }

        return $daftar;
    }
}
