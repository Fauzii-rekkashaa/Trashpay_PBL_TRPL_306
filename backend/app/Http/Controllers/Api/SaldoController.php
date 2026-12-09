<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaldoController extends Controller
{
    // GET /api/saldo-insentif
    public function index(Request $request)
    {
        $user = $request->user();

        $ringkas = DB::table('transaksi_setoran')
            ->where('user_id', $user->id)
            ->where('status_setoran', 'selesai')
            ->selectRaw('COALESCE(SUM(nilai_rupiah),0) as total, COALESCE(SUM(berat_kg),0) as kg, COUNT(*) as n')
            ->first();

        $setoran = DB::table('transaksi_setoran')
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get(['berat_kg', 'nilai_rupiah', 'status_setoran', 'tanggal'])
            ->map(fn ($r) => [
                'judul'    => 'Imbalan Setoran Sampah',
                'berat_kg' => (float) $r->berat_kg,
                'nominal'  => (int) $r->nilai_rupiah,
                'masuk'    => true,
                'waktu'    => Carbon::parse($r->tanggal)->toIso8601String(),
                'status'   => match ($r->status_setoran) {
                    'selesai' => 'Berhasil',
                    'ditolak' => 'Ditolak',
                    default   => 'Diproses',
                },
            ]);

        $penarikan = DB::table('penarikan_saldo')
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal_pengajuan')
            ->limit(5)
            ->get(['jumlah', 'status', 'tanggal_pengajuan'])
            ->map(fn ($r) => [
                'judul'    => 'Tarik Tunai di Loket Posko RT',
                'berat_kg' => null,
                'nominal'  => (int) $r->jumlah,
                'masuk'    => false,
                'waktu'    => Carbon::parse($r->tanggal_pengajuan)->toIso8601String(),
                'status'   => match ($r->status) {
                    'dicairkan' => 'Selesai',
                    'ditolak'   => 'Ditolak',
                    'disetujui' => 'Disetujui',
                    default     => 'Menunggu',
                },
            ]);

        $riwayat = $setoran->concat($penarikan)
            ->sortByDesc('waktu')
            ->take(5)
            ->values();

        $menunggu = DB::table('penarikan_saldo')
            ->where('user_id', $user->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->exists();

        return response()->json([
            'data' => [
                'saldo'             => (int) $user->saldo_aktif,
                'total_pendapatan'  => (int) $ringkas->total,
                'total_terpilah_kg' => (float) $ringkas->kg,
                'jumlah_setor'      => (int) $ringkas->n,
                'penarikan_menunggu' => $menunggu,
                'riwayat'           => $riwayat,
            ],
        ]);
    }

    // POST /api/penarikan   body: {"jumlah": 125000, "metode": "tunai"}
    public function tarik(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'warga') {
            return response()->json(['message' => 'Hanya warga yang bisa menarik saldo.'], 403);
        }

        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:1'],
            'metode' => ['nullable', 'in:tunai,transfer'],
        ]);

        return DB::transaction(function () use ($user, $data) {
            $akun = DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            $sudahAda = DB::table('penarikan_saldo')
                ->where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->exists();

            if ($sudahAda) {
                return response()->json(['message' => 'Masih ada penarikan yang belum diproses.'], 409);
            }

            if ((float) $akun->saldo_aktif < (float) $data['jumlah']) {
                return response()->json(['message' => 'Saldo tidak cukup.'], 422);
            }

            DB::table('users')->where('id', $user->id)->decrement('saldo_aktif', $data['jumlah']);

            $id = DB::table('penarikan_saldo')->insertGetId([
                'user_id'           => $user->id,
                'jumlah'            => $data['jumlah'],
                'metode'            => $data['metode'] ?? 'tunai',
                'status'            => 'menunggu',
                'tanggal_pengajuan' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            return response()->json([
                'message' => 'Penarikan diajukan. Tunggu persetujuan pengurus.',
                'data'    => ['id' => $id],
            ], 201);
        });
    }
}
