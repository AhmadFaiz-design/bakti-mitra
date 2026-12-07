<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KoordinatorController;
use App\Http\Controllers\Admin\MitraController;
use App\Http\Controllers\Admin\MitraImportController;
use App\Http\Controllers\Admin\PenugasanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Koordinator\DashboardController as KoordinatorDashboardController;
use App\Http\Controllers\Koordinator\PenugasanController as KoordinatorPenugasanController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\TugasController as MitraTugasController;
// use App\Http\Controllers\Admin\KontrakController;
use App\Http\Controllers\Mitra\KontrakController as MitraKontrakController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ppk\DashboardController as PpkDashboardController;
use App\Http\Controllers\Ppk\KontrakController as PpkKontrakController;
use App\Http\Controllers\Ppk\PenugasanController as PpkPenugasanController;
use App\Http\Controllers\Ppk\ReferensiPenugasanController as PpkReferensiController;
use App\Http\Controllers\PasswordController;

/*
 | Halaman awal selalu diarahkan ke /login.
 | Jika pengguna sudah login, AuthController@showLogin meneruskannya
 | ke dashboard sesuai peran (admin, koordinator, mitra).
 */

Route::post('/lupa-password', [PasswordController::class, 'ajukanReset'])
    ->middleware('throttle:5,1')
    ->name('password.ajukan');

Route::middleware('auth')->group(function () {
    Route::post('/ubah-password', [PasswordController::class, 'ubahPassword'])->name('password.ubah');
    Route::post('/notifikasi/{notifikasi}/baca', [PasswordController::class, 'bacaNotif'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [PasswordController::class, 'bacaSemuaNotif'])->name('notifikasi.baca-semua');
});

Route::redirect('/', '/login');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/* ========================= ADMIN ========================= */
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::redirect('/admin', '/admin/dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Mitra
        Route::get('/mitra', [MitraController::class, 'index'])->name('datamitra');
        Route::get('/mitra/import', [MitraImportController::class, 'form'])->name('mitra.import');
        Route::post('/mitra/import', [MitraImportController::class, 'proses'])->name('mitra.import.proses');
        Route::get('/tambah-mitra', fn() => view('admin.tambah-mitra'))->name('tambahmitra');
        Route::post('/tambah-mitra', [MitraController::class, 'store'])->name('tambahmitra.simpan');
        Route::get('/exportPDF', [MitraController::class, 'export'])->name('mitra.export');
        Route::get('/mitra/{mitra}/edit', [MitraController::class, 'edit'])
            ->whereNumber('mitra')->name('mitra.edit');
        Route::put('/mitra/{mitra}', [MitraController::class, 'update'])
            ->whereNumber('mitra')->name('mitra.update');
        Route::delete('/mitra/{mitra}', [MitraController::class, 'destroy'])
            ->whereNumber('mitra')->name('mitra.destroy');
        Route::delete('/mitra/hapus-massal', [MitraController::class, 'destroyMassal'])->name('mitra.hapus-massal');

        // Koordinator
        Route::get('/data-koor', [KoordinatorController::class, 'index'])->name('datakoor');
        Route::get('/data-koor/export', [KoordinatorController::class, 'export'])->name('koordinator.export');
        Route::get('/tambah-koor', [KoordinatorController::class, 'create'])->name('tambahkoor');
        Route::post('/tambah-koor', [KoordinatorController::class, 'store'])->name('tambahkoor.simpan');
        Route::delete('/koordinator/{koordinator}', [KoordinatorController::class, 'destroy'])
            ->whereNumber('koordinator')->name('koordinator.destroy');
        Route::get('/koordinator/{koordinator}/edit', [KoordinatorController::class, 'edit'])
            ->whereNumber('koordinator')->name('koordinator.edit');
        Route::put('/koordinator/{koordinator}', [KoordinatorController::class, 'update'])
            ->whereNumber('koordinator')->name('koordinator.update');
        Route::delete('/koordinator/hapus-massal', [KoordinatorController::class, 'destroyMassal'])->name('koordinator.hapus-massal');

        // Penugasan (Admin)
        Route::get('/penugasan', [PenugasanController::class, 'index'])->name('penugasan');
        Route::get('/penugasan/buat', [PenugasanController::class, 'create'])->name('penugasan.buat');
        Route::post('/penugasan', [PenugasanController::class, 'store'])->name('penugasan.simpan');
        Route::get('/penugasan/{penugasan}/edit', [PenugasanController::class, 'edit'])
            ->whereNumber('penugasan')->name('penugasan.edit');
        Route::put('/penugasan/{penugasan}', [PenugasanController::class, 'update'])
            ->whereNumber('penugasan')->name('penugasan.update');
        Route::delete('/penugasan/{penugasan}', [PenugasanController::class, 'destroy'])
            ->whereNumber('penugasan')->name('penugasan.hapus');
        Route::patch('/penugasan/{penugasan}/bayar', [PenugasanController::class, 'ubahStatusBayar'])
            ->whereNumber('penugasan')->name('penugasan.bayar');

        Route::get('/penugasan/{penugasan}/assign', [PenugasanController::class, 'assignForm'])
            ->whereNumber('penugasan')->name('penugasan.assign');
        Route::post('/penugasan/{penugasan}/assign', [PenugasanController::class, 'assignStore'])
            ->whereNumber('penugasan')->name('penugasan.assign.simpan');
        Route::put('/penugasan/{penugasan}/petugas/{pekerjaan}', [PenugasanController::class, 'updatePetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.update');
        Route::delete('/penugasan/{penugasan}/petugas/{pekerjaan}', [PenugasanController::class, 'hapusPetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.hapus');
        Route::patch('/penugasan/pekerjaan/{pekerjaan}/bayar', [PenugasanController::class, 'ubahStatusBayarPekerjaan'])
            ->whereNumber('pekerjaan')->name('penugasan.pekerjaan.bayar');

        Route::get('/penugasan/export', [PenugasanController::class, 'export'])->name('penugasan.export');
        Route::post('/penugasan/bayar-massal', [PenugasanController::class, 'bayarMassal'])->name('penugasan.bayar-massal');
        Route::delete('/penugasan/hapus-massal', [PenugasanController::class, 'hapusMassal'])->name('penugasan.hapus-massal');

        Route::put('/penugasan/{penugasan}/petugas-massal', [PenugasanController::class, 'updatePetugasMassal'])
            ->whereNumber('penugasan')->name('penugasan.petugas.update-massal');

        // Kontrak Bulanan Mitra
        // Route::get('/kontrak', [KontrakController::class, 'index'])->name('kontrak');
        // Route::post('/kontrak/generate-nomor', [KontrakController::class, 'generateNomor'])->name('kontrak.generate');
        // Route::put('/kontrak/{kontrak}', [KontrakController::class, 'update'])
        //     ->whereNumber('kontrak')->name('kontrak.update');
        // Route::patch('/kontrak/{kontrak}/verifikasi', [KontrakController::class, 'verifikasi'])
        //     ->whereNumber('kontrak')->name('kontrak.verifikasi');
        // Route::post('/kontrak/verifikasi-massal', [KontrakController::class, 'verifikasiMassal'])
        //     ->name('kontrak.verifikasi-massal');
        // Route::get('/kontrak/{kontrak}/spk', [KontrakController::class, 'cetakSpk'])
        //     ->whereNumber('kontrak')->name('kontrak.spk');
    });
});

/* ======================= KOORDINATOR ===================== */
Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::redirect('/koordinator', '/koordinator/dashboard');

    Route::prefix('koordinator')->name('koordinator.')->group(function () {
        Route::get('/dashboard', [KoordinatorDashboardController::class, 'index'])->name('dashboard');

        // Penugasan (Koordinator - menggunakan fitur & view bersama)
        Route::get('/mitra', [KoordinatorPenugasanController::class, 'index'])->name('datamitra');
        Route::get('/mitra/buat', [KoordinatorPenugasanController::class, 'create'])->name('penugasan.buat');
        Route::post('/mitra', [KoordinatorPenugasanController::class, 'store'])->name('penugasan.simpan');
        Route::get('/mitra/{penugasan}/edit', [KoordinatorPenugasanController::class, 'edit'])
            ->whereNumber('penugasan')->name('penugasan.edit');
        Route::put('/mitra/{penugasan}', [KoordinatorPenugasanController::class, 'update'])
            ->whereNumber('penugasan')->name('penugasan.update');
        Route::delete('/mitra/{penugasan}', [KoordinatorPenugasanController::class, 'destroy'])
            ->whereNumber('penugasan')->name('penugasan.hapus');
        Route::patch('/mitra/{penugasan}/bayar', [KoordinatorPenugasanController::class, 'ubahStatusBayar'])
            ->whereNumber('penugasan')->name('penugasan.bayar');

        Route::get('/mitra/{penugasan}/assign', [KoordinatorPenugasanController::class, 'assignForm'])
            ->whereNumber('penugasan')->name('penugasan.assign');
        Route::post('/mitra/{penugasan}/assign', [KoordinatorPenugasanController::class, 'assignStore'])
            ->whereNumber('penugasan')->name('penugasan.assign.simpan');
        Route::put('/mitra/{penugasan}/petugas/{pekerjaan}', [KoordinatorPenugasanController::class, 'updatePetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.update');
        Route::delete('/mitra/{penugasan}/petugas/{pekerjaan}', [KoordinatorPenugasanController::class, 'hapusPetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.hapus');
        Route::patch('/mitra/pekerjaan/{pekerjaan}/bayar', [KoordinatorPenugasanController::class, 'ubahStatusBayarPekerjaan'])
            ->whereNumber('pekerjaan')->name('penugasan.pekerjaan.bayar');

        Route::put('/mitra/{penugasan}/petugas-massal', [KoordinatorPenugasanController::class, 'updatePetugasMassal'])
            ->whereNumber('penugasan')->name('penugasan.petugas.update-massal');

        Route::get('/mitra/export', [KoordinatorPenugasanController::class, 'export'])->name('penugasan.export');
        Route::post('/mitra/bayar-massal', [KoordinatorPenugasanController::class, 'bayarMassal'])->name('penugasan.bayar-massal');
        Route::delete('/mitra/hapus-massal', [KoordinatorPenugasanController::class, 'hapusMassal'])->name('penugasan.hapus-massal');
    });
});

/* ========================= MITRA ========================= */
Route::middleware(['auth', 'role:mitra'])->group(function () {
    Route::redirect('/mitra', '/mitra/dashboard');

    Route::prefix('mitra')->name('mitra.')->group(function () {
        Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tugas', [MitraTugasController::class, 'index'])->name('tugas');
        Route::get('/kontrak', [MitraKontrakController::class, 'index'])->name('kontrak');
        Route::get('/kontrak/{kontrak}/spk', [MitraKontrakController::class, 'cetakSpk'])
            ->whereNumber('kontrak')->name('kontrak.spk');
    });
});

/* ========================== PPK ========================== */
Route::middleware(['auth', 'role:ppk'])->group(function () {
    Route::redirect('/ppk', '/ppk/dashboard');

    Route::prefix('ppk')->name('ppk.')->group(function () {
        Route::get('/dashboard', [PpkDashboardController::class, 'index'])->name('dashboard');

        // Penugasan (PPK - menggunakan fitur & view bersama)
        Route::get('/penugasan', [PpkPenugasanController::class, 'index'])->name('penugasan');
        Route::get('/penugasan/buat', [PpkPenugasanController::class, 'create'])->name('penugasan.buat');
        Route::post('/penugasan', [PpkPenugasanController::class, 'store'])->name('penugasan.simpan');
        Route::get('/penugasan/{penugasan}/edit', [PpkPenugasanController::class, 'edit'])
            ->whereNumber('penugasan')->name('penugasan.edit');
        Route::put('/penugasan/{penugasan}', [PpkPenugasanController::class, 'update'])
            ->whereNumber('penugasan')->name('penugasan.update');
        Route::delete('/penugasan/{penugasan}', [PpkPenugasanController::class, 'destroy'])
            ->whereNumber('penugasan')->name('penugasan.hapus');
        Route::patch('/penugasan/{penugasan}/bayar', [PpkPenugasanController::class, 'ubahStatusBayar'])
            ->whereNumber('penugasan')->name('penugasan.bayar');

        Route::get('/penugasan/{penugasan}/assign', [PpkPenugasanController::class, 'assignForm'])
            ->whereNumber('penugasan')->name('penugasan.assign');
        Route::post('/penugasan/{penugasan}/assign', [PpkPenugasanController::class, 'assignStore'])
            ->whereNumber('penugasan')->name('penugasan.assign.simpan');
        Route::put('/penugasan/{penugasan}/petugas/{pekerjaan}', [PpkPenugasanController::class, 'updatePetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.update');
        Route::delete('/penugasan/{penugasan}/petugas/{pekerjaan}', [PpkPenugasanController::class, 'hapusPetugas'])
            ->whereNumber(['penugasan', 'pekerjaan'])->name('penugasan.petugas.hapus');
        Route::patch('/penugasan/pekerjaan/{pekerjaan}/bayar', [PpkPenugasanController::class, 'ubahStatusBayarPekerjaan'])
            ->whereNumber('pekerjaan')->name('penugasan.pekerjaan.bayar');

        Route::get('/penugasan/export', [PpkPenugasanController::class, 'export'])->name('penugasan.export');
        Route::post('/penugasan/bayar-massal', [PpkPenugasanController::class, 'bayarMassal'])->name('penugasan.bayar-massal');
        Route::delete('/penugasan/hapus-massal', [PpkPenugasanController::class, 'hapusMassal'])->name('penugasan.hapus-massal');

        // Kontrak Bulanan Mitra (PPK)
        Route::get('/kontrak', [PpkKontrakController::class, 'index'])->name('kontrak');
        Route::get('/kontrak/export', [PpkKontrakController::class, 'export'])->name('kontrak.export');
        Route::post('/kontrak/generate-nomor', [PpkKontrakController::class, 'generateNomor'])->name('kontrak.generate');
        Route::put('/kontrak/{kontrak}', [PpkKontrakController::class, 'update'])
            ->whereNumber('kontrak')->name('kontrak.update');
        Route::patch('/kontrak/{kontrak}/verifikasi', [PpkKontrakController::class, 'verifikasi'])
            ->whereNumber('kontrak')->name('kontrak.verifikasi');
        Route::post('/kontrak/verifikasi-massal', [PpkKontrakController::class, 'verifikasiMassal'])
            ->name('kontrak.verifikasi-massal');
        Route::get('/kontrak/{kontrak}/spk', [PpkKontrakController::class, 'cetakSpk'])
            ->whereNumber('kontrak')->name('kontrak.spk');

        Route::put('/penugasan/{penugasan}/petugas-massal', [PpkPenugasanController::class, 'updatePetugasMassal'])
            ->whereNumber('penugasan')->name('penugasan.petugas.update-massal');

        // Referensi Penugasan (KRO, Komponen, Satuan, RO Pulsa) - Khusus PPK
        Route::get('/referensi', [PpkReferensiController::class, 'index'])->name('referensi');
        Route::post('/referensi', [PpkReferensiController::class, 'store'])->name('referensi.simpan');
        Route::put('/referensi/{referensi}', [PpkReferensiController::class, 'update'])
            ->whereNumber('referensi')->name('referensi.update');
        Route::patch('/referensi/{referensi}/toggle', [PpkReferensiController::class, 'toggle'])
            ->whereNumber('referensi')->name('referensi.toggle');
        Route::delete('/referensi/{referensi}', [PpkReferensiController::class, 'destroy'])
            ->whereNumber('referensi')->name('referensi.hapus');
    });
});
