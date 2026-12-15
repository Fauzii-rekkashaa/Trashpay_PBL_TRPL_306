<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\JadwalAturan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AntreanController extends Controller
{
    private function warga(Request $request): int
    {
        abort_unless($request->user()?->role === 'warga', 403);

        return (int) $request->user()->id;
    }

    private function catat(Request $request, string $aksi, int $id, string $detail): void
    {
        $u = $request->user();

        DB::table('audit_log')->insert([
            'user_id'     => $u->id,
            'actor'       => 'user#' . $u->id,
            'action'      => $aksi,
            'object_type' => 'antrean_setoran',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** GET /api/jadwal-antrean : jadwal aktif dari hari ini ke depan */
    public function jadwal(Request $request): JsonResponse
    {
        $this->warga($request);

        $hariIni = now()->toDateString();

        $data = collect(JadwalAturan::semua())
            ->filter(fn ($r) => $r['aktif'] && $r['tanggal'] >= $hariIni)
            ->map(function ($r) {
                $alasan = JadwalAturan::alasanTutup($r);

                return $r + ['bisa_daftar' => $alasan === null, 'alasan' => $alasan];
            })
            ->sortBy([['tanggal', 'asc'], ['mulai', 'asc']])
            ->values();

        return response()->json(['data' => $data]);
    }

    /** GET /api/antrean-saya : 10 antrean terakhir milik warga */
    public function saya(Request $request): JsonResponse
    {
        $uid = $this->warga($request);

        $rows = DB::table('antrean_setoran as a')
            ->join('jadwal_penyetoran as j', 'j.id', '=', 'a.jadwal_id')
            ->where('a.user_id', $uid)
            ->orderByDesc('a.id')
            ->limit(10)
            ->get([
                'a.id', 'a.jadwal_id', 'a.nomor_antrean', 'a.status',
                'a.waktu_daftar', 'a.waktu_dipanggil',
                'j.lokasi', 'j.jam_mulai', 'j.jam_selesai',
            ]);

        $data = $rows->map(function ($a) {
            $tgl = Carbon::parse($a->waktu_daftar)->toDateString();

            $dasar = DB::table('antrean_setoran')
                ->where('jadwal_id', $a->jadwal_id)
                ->whereDate('waktu_daftar', $tgl);

            $diDepan = $a->status === 'menunggu'
                ? (clone $dasar)->where('status', 'menunggu')->where('nomor_antrean', '<', $a->nomor_antrean)->count()
                : null;

            $dilayani = (clone $dasar)->whereIn('status', ['dipanggil', 'sedang_dilayani'])->max('nomor_antrean');

            return [
                'id'               => (int) $a->id,
                'jadwal_id'        => (int) $a->jadwal_id,
                'tanggal'          => $tgl,
                'lokasi'           => $a->lokasi,
                'mulai'            => substr((string) $a->jam_mulai, 0, 5),
                'selesai'          => substr((string) $a->jam_selesai, 0, 5),
                'nomor_antrean'    => (int) $a->nomor_antrean,
                'status'           => $a->status,
                'waktu_daftar'     => Carbon::parse($a->waktu_daftar)->toIso8601String(),
                'waktu_dipanggil'  => $a->waktu_dipanggil ? Carbon::parse($a->waktu_dipanggil)->toIso8601String() : null,
                'di_depan'         => $diDepan,
                'sedang_dilayani'  => $dilayani !== null ? (int) $dilayani : null,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /** POST /api/antrean/{id}/batal */
    public function batal(Request $request, int $id): JsonResponse
    {
        $uid = $this->warga($request);

        return DB::transaction(function () use ($request, $uid, $id) {
            $a = DB::table('antrean_setoran')
                ->where('id', $id)
                ->where('user_id', $uid)
                ->lockForUpdate()
                ->first();

            if (! $a) {
                return response()->json(['message' => 'Antrean tidak ditemukan.'], 404);
            }
            if ($a->status !== 'menunggu') {
                return response()->json(['message' => 'Antrean ini sudah diproses dan tidak bisa dibatalkan.'], 409);
            }

            DB::table('antrean_setoran')->where('id', $id)->update([
                'status'     => 'dibatalkan',
                'updated_at' => now(),
            ]);

            $this->catat($request, 'batal_antrean', $id, 'nomor=' . (int) $a->nomor_antrean);

            return response()->json(['message' => 'Antrean dibatalkan.']);
        });
    }
} 
