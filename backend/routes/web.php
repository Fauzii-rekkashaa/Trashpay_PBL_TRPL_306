<?php

use App\Http\Controllers\Web\AntreanController;
use App\Http\Controllers\Web\HargaSampahController;
use App\Http\Controllers\Web\PemeriksaanSetoranController;
use App\Http\Controllers\Web\PenimbanganSetoranController;
use App\Http\Controllers\Web\PengajuanSetoranController;
use App\Http\Controllers\Web\PerhitunganSetoranController;
use App\Http\Controllers\Web\PetugasLoginController;
use App\Http\Controllers\Web\RiwayatTransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/reset-password', fn () => view('reset-password'));

// ---------- Login web Petugas / Pengurus ----------
Route::get('/masuk', [PetugasLoginController::class, 'form'])->name('login');
Route::post('/masuk', [PetugasLoginController::class, 'login'])->name('login.proses');
Route::post('/keluar', [PetugasLoginController::class, 'logout'])->name('logout');

// ---------- Dashboard Petugas (harus login) ----------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect('/antrean'));

    // Antrean
    Route::get('/antrean', [AntreanController::class, 'halaman']);
    Route::get('/antrean/data', [AntreanController::class, 'data']);
    Route::post('/antrean/panggil-berikutnya', [AntreanController::class, 'panggilBerikutnya']);
    Route::post('/antrean/{id}/status', [AntreanController::class, 'ubahStatus'])->whereNumber('id');

    // Pengajuan setoran (daftar)
    Route::get('/pengajuan-setoran', [PengajuanSetoranController::class, 'halaman']);
    Route::get('/pengajuan-setoran/data', [PengajuanSetoranController::class, 'data']);

    // Pemeriksaan setoran
    Route::get('/setoran/{id}/pemeriksaan', [PemeriksaanSetoranController::class, 'halaman'])->whereNumber('id');
    Route::get('/setoran/{id}/pemeriksaan/data', [PemeriksaanSetoranController::class, 'data'])->whereNumber('id');
    Route::post('/setoran/{id}/mulai-periksa', [PemeriksaanSetoranController::class, 'mulai'])->whereNumber('id');
    Route::post('/setoran/{id}/terima', [PemeriksaanSetoranController::class, 'terima'])->whereNumber('id');
    Route::post('/setoran/{id}/tolak', [PemeriksaanSetoranController::class, 'tolak'])->whereNumber('id');

    // Penimbangan
    Route::get('/setoran/{id}/penimbangan', [PenimbanganSetoranController::class, 'halaman'])->whereNumber('id');
    Route::get('/setoran/{id}/penimbangan/data', [PenimbanganSetoranController::class, 'data'])->whereNumber('id');
    Route::post('/setoran/{id}/simpan-timbangan', [PenimbanganSetoranController::class, 'simpan'])->whereNumber('id');
    Route::post('/setoran/{id}/selesaikan', [PenimbanganSetoranController::class, 'selesaikan'])->whereNumber('id');

    // Perhitungan (langkah 4) dan Selesai (langkah 5)
    Route::get('/setoran/{id}/perhitungan', [PerhitunganSetoranController::class, 'halaman'])->whereNumber('id');
    Route::get('/setoran/{id}/perhitungan/data', [PerhitunganSetoranController::class, 'data'])->whereNumber('id');
    Route::get('/setoran/{id}/selesai', [PerhitunganSetoranController::class, 'halamanSelesai'])->whereNumber('id');

    // Harga sampah (baca-saja)
    Route::get('/harga-sampah', [HargaSampahController::class, 'halaman']);
    Route::get('/harga-sampah/data', [HargaSampahController::class, 'data']);

    // Riwayat transaksi
    Route::get('/riwayat-transaksi', [RiwayatTransaksiController::class, 'halaman']);
    Route::get('/riwayat-transaksi/data', [RiwayatTransaksiController::class, 'data']);
});
