<?php

// Simpan sebagai: app/Http/Controllers/Api/DashboardController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** GET /api/dashboard (wajib login). Hanya membaca data milik user yang login. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $uid  = $user->id;

        // Setoran yang sudah selesai -> statistik warga.
        $selesai = DB::table('transaksi_setoran')
            ->where('user_id', $uid)
            ->where('status_setoran', 'selesai');

        $totalKg        = (float) (clone $selesai)->sum('berat_kg');
        $totalTransaksi = (clone $selesai)->count();
        $totalCuan      = (float) (clone $selesai)->sum('nilai_rupiah');

        // Antrean aktif milik user hari ini (kalau ada).
        $antrean = DB::table('antrean_setoran')
            ->where('user_id', $uid)
            ->whereDate('waktu_daftar', today())
            ->whereIn('status', ['menunggu', 'dipanggil', 'sedang_dilayani'])
            ->orderByDesc('id')
            ->first();

        $antreanData = null;
        if ($antrean) {
            // Nomor terbesar yang sedang dilayani pada jadwal yang sama.
            $dilayani = (int) DB::table('antrean_setoran')
                ->where('jadwal_id', $antrean->jadwal_id)
                ->whereDate('waktu_daftar', today())
                ->where('status', 'sedang_dilayani')
                ->max('nomor_antrean');

            $antreanData = [
                'nomor_kamu'     => (int) $antrean->nomor_antrean,
                'nomor_dilayani' => $dilayani,
                'status'         => match ($antrean->status) {
                    'menunggu'  => 'Menunggu',
                    'dipanggil' => 'Dipanggil',
                    default     => 'Dilayani',
                },
            ];
        }

        // Harga sampah hari ini.
        $harga = DB::table('jenis_sampah')->orderBy('id')->get(['nama', 'harga_per_kg', 'updated_at']);

        return response()->json([
            'nama'            => $user->name,
            'alamat'          => $this->bacaAlamat($user->alamat),
            'saldo'           => (int) round($user->saldo_aktif),
            'total_kg'        => round($totalKg, 1),
            'total_transaksi' => $totalTransaksi,
            'total_cuan'      => (int) round($totalCuan),
            'antrean'         => $antreanData,   // null = belum ambil antrean hari ini
            'harga_sampah'    => $harga->map(fn ($h) => [
                'nama'  => $h->nama,
                'harga' => (int) round($h->harga_per_kg),
            ])->values(),
            'harga_diperbarui' => optional($harga->max('updated_at')) ?
                \Carbon\Carbon::parse($harga->max('updated_at'))->format('H:i') : null,
        ]);
    }

    /** Alamat di DB bisa terenkripsi; kalau gagal didekripsi, pakai apa adanya. */
    private function bacaAlamat(?string $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }
        try {
            return Crypt::decryptString($nilai);
        } catch (\Throwable) {
            return $nilai;
        }
    }
}
