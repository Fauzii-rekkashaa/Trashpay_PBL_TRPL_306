<?php

use App\Http\Controllers\Api\AntreanController;
use App\Http\Controllers\Api\ForgotPasswordController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\SetoranController;
use App\Http\Controllers\Api\SetoranVerifikasiController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RiwayatTransaksiController;
use App\Http\Controllers\Api\SaldoController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\StatusAkunController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ---------- Publik (tanpa login) ----------
Route::post('/register', RegisterController::class)
    ->middleware('throttle:10,1');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:5,1');   // batasi tebak sandi: 5x / menit per IP

Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])
    ->middleware('throttle:5,1');

Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])
    ->middleware('throttle:5,1');

// Pemberitahuan "akun sudah diterima" di halaman login (hanya true/false)
Route::get('/status-akun', [StatusAkunController::class, 'diterima'])
    ->middleware('throttle:20,1');

// ---------- Perlu login (Sanctum) ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [LoginController::class, 'logout']);

    // Petugas/pengurus memverifikasi setoran (transaction + locking + audit)
    Route::post('/setoran/{id}/verifikasi', SetoranVerifikasiController::class)
        ->whereNumber('id');

    // Setoran warga (satu pengajuan = setoran + antrean)
    Route::get('/jenis-sampah', [SetoranController::class, 'jenis']);
    Route::post('/setoran', [SetoranController::class, 'ajukan'])
        ->middleware('throttle:20,1');
    Route::get('/riwayat-setoran', [SetoranController::class, 'riwayat']);

    // Antrean warga
    Route::get('/jadwal-antrean', [AntreanController::class, 'jadwal']);
    Route::get('/antrean-saya', [AntreanController::class, 'saya']);
    Route::post('/antrean/{id}/batal', [AntreanController::class, 'batal'])
        ->whereNumber('id');

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/riwayat-transaksi', RiwayatTransaksiController::class);

    // Saldo + riwayat setoran + riwayat penarikan
    Route::get('/saldo-insentif', [SaldoController::class, 'index']);

    Route::post('/penarikan', [SaldoController::class, 'tarik']);

    Route::get('/notifikasi', [NotifikasiController::class, 'index']);

    // Profil user (hanya menampilkan data milik user yang sedang login)
    Route::get('/profil', [ProfilController::class, 'show']);
});
