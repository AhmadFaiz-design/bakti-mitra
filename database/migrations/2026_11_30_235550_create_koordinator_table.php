<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('koordinator')) {
            Schema::create('koordinator', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->unique()
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->string('jabatan', 150)->nullable();
                $table->string('nama_tim', 150)->nullable();
                $table->timestamps();
            });
        }

        // Buat baris profil awal untuk akun koordinator yang sudah ada sebelumnya
        $koorIds = DB::table('users')
            ->where('role', 'koordinator')
            ->pluck('id');

        $sudahAda = DB::table('koordinator')
            ->pluck('user_id')
            ->flip()
            ->all();

        $now = now();
        $insert = [];

        foreach ($koorIds as $uid) {
            if (!isset($sudahAda[$uid])) {
                $insert[] = [
                    'user_id'    => $uid,
                    'jabatan'    => null,
                    'nama_tim'   => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($insert)) {
            DB::table('koordinator')->insert($insert);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('koordinator');
    }
};
