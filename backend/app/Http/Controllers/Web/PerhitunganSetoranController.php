<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PerhitunganSetoranController extends Controller
{
    private const T_ANTREAN  = 'antrean_setoran';
    private const T_JADWAL   = 'jadwal_penyetoran';
    private const KOL_JADWAL = 'jadwal_id';

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    private function jumlahMenunggu(): int
    {
        try {
            return DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', now()->toDateString())
                ->where('status', 'menunggu')
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** GET /setoran/{id}/perhitungan */
    public function halaman(int $id): View
    {
        $this->izin();
        abort_unless(DB::table('transaksi_setoran')->where('id', $id)->exists(), 404);

        return view('petugas.perhitungan', ['id' => $id, 'menunggu' => $this->jumlahMenunggu()]);
    }

    /** GET /setoran/{id}/selesai */
    public function halamanSelesai(int $id): View
    {
        $this->izin();
        abort_unless(DB::table('transaksi_setoran')->where('id', $id)->exists(), 404);

        return view('petugas.selesai', ['id' => $id, 'menunggu' => $this->jumlahMenunggu()]);
    }

    /** GET /setoran/{id}/perhitungan/data  (dipakai halaman Dihitung dan Selesai) */
    public function data(int $id): JsonResponse
    {
        $this->izin();

        $t = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.id', $id)
            ->first(['t.id', 't.user_id', 't.nilai_rupiah', 't.status_setoran', 't.tanggal', 'u.name']);

        if (! $t) {
            return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
        }

        $w = Carbon::parse($t->tanggal);

        $a = DB::table(self::T_ANTREAN . ' as a')
            ->leftJoin(self::T_JADWAL . ' as j', 'j.id', '=', 'a.' . self::KOL_JADWAL)
            ->where('a.user_id', $t->user_id)
            ->whereDate('a.waktu_daftar', $w->toDateString())
            ->orderByDesc('a.id')
            ->first(['a.nomor_antrean', 'j.jam_mulai']);

        $jam  = ($a && $a->jam_mulai) ? (int) substr((string) $a->jam_mulai, 0, 2) : (int) $w->format('H');
        $sesi = $jam < 12 ? 'Pagi' : 'Siang';

        $waktu = function (string $aksi) use ($id) {
            $v = DB::table('audit_log')
                ->where('object_type', 'transaksi_setoran')
                ->where('object_id', (string) $id)
                ->where('action', $aksi)
                ->orderByDesc('id')
                ->value('created_at');

            return $v ? Carbon::parse($v)->format('H:i') . ' WIB' : '-';
        };

        $timbang = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('object_id', (string) $id)
            ->where('action', 'timbang_setoran')
            ->orderByDesc('id')
            ->value('detail');

        // detail: items=jenis_id:berat:harga;jenis_id:berat:harga
        $mentah = [];
        if ($timbang && str_starts_with($timbang, 'items=')) {
            foreach (explode(';', substr($timbang, 6)) as $bagian) {
                $p = explode(':', $bagian);
                if (count($p) >= 3) {
                    $mentah[] = ['jenis_id' => (int) $p[0], 'berat' => (float) $p[1], 'harga' => (int) $p[2]];
                }
            }
        }

        $nama = DB::table('jenis_sampah')
            ->whereIn('id', collect($mentah)->pluck('jenis_id'))
            ->pluck('nama', 'id');

        $items = [];
        $totalBerat = 0.0;
        $totalNilai = 0;
        foreach ($mentah as $m) {
            $sub = (int) round($m['berat'] * $m['harga']);
            $totalBerat += $m['berat'];
            $totalNilai += $sub;
            $items[] = [
                'nama'     => $nama[$m['jenis_id']] ?? 'Jenis #' . $m['jenis_id'],
                'berat'    => $m['berat'],
                'harga'    => $m['harga'],
                'subtotal' => $sub,
            ];
        }

        return response()->json([
            'kode'           => 'STR-' . $w->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
            'kode_transaksi' => 'TRX-' . $w->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
            'nama'           => $t->name,
            'nomor'          => $a ? $this->formatNomor($a->nomor_antrean) : '-',
            'jadwal'         => $w->copy()->locale('id')->translatedFormat('d M Y') . ' • Sesi ' . $sesi,
            'jam_diajukan'   => $w->format('H:i') . ' WIB',
            'jam_diperiksa'  => $waktu('periksa_setoran'),
            'jam_ditimbang'  => $waktu('timbang_setoran'),
            'jam_selesai'    => $waktu('selesai_setoran'),
            'status'         => $t->status_setoran,
            'timbang'        => $timbang !== null,
            'items'          => $items,
            'total_berat'    => round($totalBerat, 2),
            'total_nilai'    => $totalNilai,
        ]);
    }

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }
}
