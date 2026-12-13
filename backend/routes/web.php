<?php

use App\Http\Controllers\Web\AntreanController;
use App\Http\Controllers\Web\DashboardPengurusController;
use App\Http\Controllers\Web\DataPenggunaController;
use App\Http\Controllers\Web\EdukasiController;
use App\Http\Controllers\Web\HargaSampahController;
use App\Http\Controllers\Web\JadwalKuotaController;
use App\Http\Controllers\Web\JenisHargaController;
use App\Http\Controllers\Web\MonitoringAktivitasController;
use App\Http\Controllers\Web\PemeriksaanSetoranController;
use App\Http\Controllers\Web\PenimbanganSetoranController;
use App\Http\Controllers\Web\PengajuanSetoranController;
use App\Http\Controllers\Web\PerhitunganSetoranController;
use App\Http\Controllers\Web\PetugasLoginController;
use App\Http\Controllers\Web\RekapitulasiController;
use App\Http\Controllers\Web\RiwayatTransaksiController;
use App\Http\Controllers\Web\VerifikasiAkunController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/reset-password', fn () => view('reset-password'));

// ---------- Login web Petugas / Pengurus ----------
Route::get('/masuk', [PetugasLoginController::class, 'form'])->name('login');
Route::post('/masuk', [PetugasLoginController::class, 'login'])->name('login.proses');
Route::post('/keluar', [PetugasLoginController::class, 'logout'])->name('logout');

// ---------- Dashboard (harus login) ----------
Route::middleware('auth')->group(function () {
    // Dashboard: pengurus -> halaman dashboard, petugas -> /antrean
    Route::get('/dashboard', [DashboardPengurusController::class, 'halaman']);
    Route::get('/dashboard/data', [DashboardPengurusController::class, 'data']);

    // Verifikasi akun (pengurus)
    Route::get('/verifikasi-akun', [VerifikasiAkunController::class, 'halaman']);
    Route::get('/verifikasi-akun/data', [VerifikasiAkunController::class, 'data']);
    Route::post('/verifikasi-akun/{id}/verifikasi', [VerifikasiAkunController::class, 'verifikasi'])->whereNumber('id');
    Route::post('/verifikasi-akun/{id}/tolak', [VerifikasiAkunController::class, 'tolak'])->whereNumber('id');

    // Data pengguna (pengurus)
    Route::get('/data-pengguna', [DataPenggunaController::class, 'halaman']);
    Route::get('/data-pengguna/data', [DataPenggunaController::class, 'data']);
    Route::post('/data-pengguna', [DataPenggunaController::class, 'simpan']);
    Route::post('/data-pengguna/{id}/ubah', [DataPenggunaController::class, 'ubah'])->whereNumber('id');
    Route::post('/data-pengguna/{id}/status', [DataPenggunaController::class, 'status'])->whereNumber('id');
    Route::post('/data-pengguna/{id}/hapus', [DataPenggunaController::class, 'hapus'])->whereNumber('id');

    // Jenis dan harga sampah (pengurus)
    Route::get('/jenis-harga', [JenisHargaController::class, 'halaman']);
    Route::get('/jenis-harga/data', [JenisHargaController::class, 'data']);
    Route::post('/jenis-harga', [JenisHargaController::class, 'simpan']);
    Route::post('/jenis-harga/{id}/ubah', [JenisHargaController::class, 'ubah'])->whereNumber('id');
    Route::post('/jenis-harga/{id}/hapus', [JenisHargaController::class, 'hapus'])->whereNumber('id');

    // Jadwal dan kuota (pengurus)
    Route::get('/jadwal-kuota', [JadwalKuotaController::class, 'halaman']);
    Route::get('/jadwal-kuota/data', [JadwalKuotaController::class, 'data']);
    Route::post('/jadwal-kuota', [JadwalKuotaController::class, 'simpan']);
    Route::post('/jadwal-kuota/{id}/kuota', [JadwalKuotaController::class, 'ubahKuota'])->whereNumber('id');
    Route::post('/jadwal-kuota/{id}/status', [JadwalKuotaController::class, 'status'])->whereNumber('id');

    // Edukasi (pengurus)
    Route::get('/edukasi', [EdukasiController::class, 'halaman']);
    Route::get('/edukasi/data', [EdukasiController::class, 'data']);
    Route::get('/edukasi/tambah', [EdukasiController::class, 'formTambah']);
    Route::get('/edukasi/{id}/edit', [EdukasiController::class, 'formEdit'])->whereNumber('id');
    Route::post('/edukasi', [EdukasiController::class, 'simpan']);
    Route::post('/edukasi/{id}/ubah', [EdukasiController::class, 'ubah'])->whereNumber('id');
    Route::post('/edukasi/{id}/hapus', [EdukasiController::class, 'hapus'])->whereNumber('id');

    // Rekapitulasi (pengurus)
    Route::get('/rekapitulasi', [RekapitulasiController::class, 'halaman']);
    Route::get('/rekapitulasi/data', [RekapitulasiController::class, 'data']);

    // Monitoring aktivitas (pengurus)
    Route::get('/monitoring-aktivitas', [MonitoringAktivitasController::class, 'halaman']);
    Route::get('/monitoring-aktivitas/data', [MonitoringAktivitasController::class, 'data']);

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

    // Harga sampah (baca-saja, petugas)
    Route::get('/harga-sampah', [HargaSampahController::class, 'halaman']);
    Route::get('/harga-sampah/data', [HargaSampahController::class, 'data']);

    // Riwayat transaksi
    Route::get('/riwayat-transaksi', [RiwayatTransaksiController::class, 'halaman']);
    Route::get('/riwayat-transaksi/data', [RiwayatTransaksiController::class, 'data']);
});
