<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfilController extends Controller
{
    // Kolom status di transaksi_setoran. Kalau di DB-mu namanya lain
    // (cek: DESCRIBE transaksi_setoran;) ubah dua konstanta ini.
    private const KOLOM_STATUS = 'status_setoran';
    private const STATUS_DITERIMA = 'selesai';

    // Aturan hitungan (bisa kamu ubah)
    private const KG_PER_POHON = 20;

    /**
     * GET /api/profil   (header Authorization: Bearer <token>)
     * Hanya mengembalikan data MILIK user yang sedang login.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $kg = (float) DB::table('transaksi_setoran')
            ->where('user_id', $user->id)
            ->where(self::KOLOM_STATUS, self::STATUS_DITERIMA)
            ->sum('berat_kg');

        return response()->json([
            'nama'              => $user->name,
            'status'            => $this->labelStatus($user->status_akun),
            'id_warga'          => 'W-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'nik'               => $user->nik,
            'no_hp'             => $user->no_hp,
            'email'             => $user->email,
            'alamat'            => $user->alamat,   // otomatis didekripsi oleh cast 'encrypted'
            'kg_disetor'        => round($kg, 1),
            'pohon'             => (int) floor($kg / self::KG_PER_POHON),
            'level'             => $this->level($kg),
            'nik_terverifikasi' => $user->status_akun === 'aktif',
        ]);
    }

    private function labelStatus(?string $status): string
    {
        return match ($status) {
            'aktif'               => 'Warga Aktif',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            default               => 'Tidak Aktif',
        };
    }

    private function level(float $kg): string
    {
        return match (true) {
            $kg >= 100 => 'Pahlawan Hijau',
            $kg >= 50  => 'Penjaga Bumi',
            $kg >= 10  => 'Pejuang Daur Ulang',
            default    => 'Pemula Hijau',
        };
    }
}
