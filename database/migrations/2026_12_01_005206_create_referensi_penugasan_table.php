<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referensi_penugasan')) {
            Schema::create('referensi_penugasan', function (Blueprint $table) {
                $table->id();
                $table->string('jenis', 30)->index(); // kro | komponen | satuan | ro_pulsa
                $table->string('kode', 150);
                $table->string('keterangan', 255)->nullable();
                $table->boolean('aktif')->default(true);
                $table->unsignedInteger('urutan')->default(0);
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['jenis', 'kode'], 'ref_penugasan_jenis_kode_unique');
            });
        }

        $bawaan = [
            'kro' => [
                '054.01.GG.2896.BMA.004',
                '054.01.GG.2897.BDB.003',
                '054.01.GG.2897.BMA.004',
                '054.01.GG.2898.BMA.007',
                '054.01.GG.2898.QMA.008',
                '054.01.GG.2899.BMA.006',
                '054.01.GG.2900.BMA.005',
                '054.01.GG.2902.BMA.004',
                '054.01.GG.2902.BMA.006',
                '054.01.GG.2903.BMA.009',
                '054.01.GG.2903.QMA.006',
                '054.01.GG.2904.BMA.006',
                '054.01.GG.2905.BMA.004',
                '054.01.GG.2905.BMA.005',
                '054.01.GG.2906.BMA.006',
                '054.01.GG.2907.BMA.006',
                '054.01.GG.2907.BMA.008',
                '054.01.GG.2908.BMA.004',
                '054.01.GG.2908.BMA.009',
                '054.01.GG.2909.BMA.005',
                '054.01.GG.2910.BMA.007',
                '054.01.GG.2910.BMA.008',
            ],
            'komponen' => [
                '001.A',
                '002.A',
                '005.A.521213',
                '051.A.521213',
                '052.A',
                '053.A',
                '054.A',
                '503.A',
                '716.A.521213',
                '717.A.521213',
                '724.A.521213',
                '725.A.521213',
            ],
            'satuan' => [
                'Dokumen',
                'BS',
                'Segmen',
                'Rumah Tangga',
                'Responden',
                'OB',
                'SLS',
                'Desa',
                'Pasar',
            ],
            'ro_pulsa' => (array) config('penugasan.ro_pulsa', []),
        ];

        // Gabungkan jika di config/penugasan.php ada item tambahan
        foreach (['kro', 'komponen', 'satuan'] as $j) {
            $bawaan[$j] = array_values(array_unique(array_merge(
                $bawaan[$j],
                (array) config('penugasan.' . $j, [])
            )));
        }

        $now = now();
        $rows = [];

        foreach ($bawaan as $jenis => $daftar) {
            foreach (array_values($daftar) as $idx => $kode) {
                $kode = trim((string) $kode);
                if ($kode === '') {
                    continue;
                }

                $sudahAda = DB::table('referensi_penugasan')
                    ->where('jenis', $jenis)
                    ->where('kode', $kode)
                    ->exists();

                if (!$sudahAda) {
                    $rows[] = [
                        'jenis'      => $jenis,
                        'kode'       => $kode,
                        'keterangan' => null,
                        'aktif'      => true,
                        'urutan'     => $idx + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (!empty($rows)) {
            DB::table('referensi_penugasan')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_penugasan');
    }
};
