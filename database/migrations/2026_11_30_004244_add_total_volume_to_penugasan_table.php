<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('penugasan', 'total_volume')) {
            Schema::table('penugasan', function (Blueprint $table) {
                $table->decimal('total_volume', 12, 2)->nullable()->after('komponen');
            });
        }

        // Backfill tugas lama yang sudah memiliki petugas agar total_volume-nya terisi
        $totals = DB::table('kontrak_pekerjaan')
            ->whereNotNull('penugasan_id')
            ->groupBy('penugasan_id')
            ->selectRaw('penugasan_id, SUM(volume) as total')
            ->pluck('total', 'penugasan_id');

        foreach ($totals as $penugasanId => $total) {
            DB::table('penugasan')
                ->where('id', $penugasanId)
                ->whereNull('total_volume')
                ->update(['total_volume' => $total]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penugasan', 'total_volume')) {
            Schema::table('penugasan', function (Blueprint $table) {
                $table->dropColumn('total_volume');
            });
        }
    }
};
