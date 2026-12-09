<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GET /api/riwayat-transaksi
 * Riwayat setoran + penarikan milik user yang sedang login, terbaru di atas.
 */
class RiwayatTransaksiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $setoran = DB::table('transaksi_setoran as t')
            ->join('jenis_sampah as j', 'j.id', '=', 't.jenis_id')
            ->where('t.user_id', $userId)
            ->select('t.id', 't.berat_kg', 't.nilai_rupiah', 't.status_setoran', 't.tanggal', 'j.nama as jenis_nama')
            ->get()
            ->map(function ($r) {
                $waktu = Carbon::parse($r->tanggal);

                return [
                    'kode'        => sprintf('TR-%s-%04d', $waktu->format('Y'), $r->id),
                    'jenis'       => 'setoran',
                    'judul'       => 'Setoran ' . $r->jenis_nama,
                    'nama_sampah' => $r->jenis_nama,
                    'waktu'       => $waktu->toIso8601String(),
                    'nominal'     => (int) round($r->nilai_rupiah),
                    'status'      => $r->status_setoran,
                    'berat_kg'    => (float) $r->berat_kg,
                    'metode'      => null,
                ];
            });

        $penarikan = DB::table('penarikan_saldo')
            ->where('user_id', $userId)
            ->select('id', 'jumlah', 'metode', 'status', 'tanggal_pengajuan', 'tanggal_cair')
            ->get()
            ->map(function ($r) {
                $waktu = Carbon::parse($r->tanggal_cair ?? $r->tanggal_pengajuan);

                return [
                    'kode'        => sprintf('WD-%s-%04d', $waktu->format('Y'), $r->id),
                    'jenis'       => 'penarikan',
                    'judul'       => $r->metode === 'tunai' ? 'Penarikan Saldo Tunai' : 'Penarikan Saldo Transfer',
                    'nama_sampah' => null,
                    'waktu'       => $waktu->toIso8601String(),
                    'nominal'     => (int) round($r->jumlah),
                    'status'      => $r->status,
                    'berat_kg'    => null,
                    'metode'      => $r->metode,
                ];
            });

        $semua = $setoran->concat($penarikan)->sortByDesc('waktu')->values();

        return response()->json(['data' => $semua]);
    }
}
