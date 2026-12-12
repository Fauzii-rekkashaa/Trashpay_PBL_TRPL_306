<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengajuanSetoranController extends Controller
{
    // Sama seperti AntreanController (sesuaikan kalau nama kolom di databasemu beda)
    private const T_ANTREAN  = 'antrean_setoran';
    private const T_JADWAL   = 'jadwal_penyetoran';
    private const KOL_JADWAL = 'jadwal_id';

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /pengajuan-setoran */
    public function halaman(): View
    {
        $this->izin();

        try {
            $menunggu = DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', now()->toDateString())
                ->where('status', 'menunggu')
                ->count();
        } catch (\Throwable $e) {
            $menunggu = 0;
        }

        return view('petugas.pengajuan', ['menunggu' => $menunggu]);
    }

    /** GET /pengajuan-setoran/data?tanggal=YYYY-MM-DD  (tanggal kosong = semua tanggal) */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $baris = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('jenis_sampah as s', 's.id', '=', 't.jenis_id')
            ->when(! empty($v['tanggal']), fn ($q) => $q->whereDate('t.tanggal', $v['tanggal']))
            ->orderByDesc('t.id')
            ->limit(200)
            ->get(['t.id', 't.user_id', 't.berat_kg', 't.status_setoran', 't.tanggal',
                   'u.name', 's.nama as jenis_nama']);

        // antrean milik warga yang sama pada hari pengajuan
        $ids = $baris->pluck('user_id')->unique()->all();
        $antrean = [];
        $a = DB::table(self::T_ANTREAN . ' as a')
            ->leftJoin(self::T_JADWAL . ' as j', 'j.id', '=', 'a.' . self::KOL_JADWAL)
            ->whereIn('a.user_id', $ids)
            ->orderBy('a.id')
            ->get(['a.user_id', 'a.nomor_antrean', 'a.status', 'a.waktu_daftar', 'j.jam_mulai']);
        foreach ($a as $x) {
            $antrean[$x->user_id . '|' . Carbon::parse($x->waktu_daftar)->toDateString()] = $x;
        }

        $data = $baris->map(function ($t) use ($antrean) {
            $w  = Carbon::parse($t->tanggal);
            $an = $antrean[$t->user_id . '|' . $w->toDateString()] ?? null;

            $jam  = ($an && $an->jam_mulai) ? (int) substr((string) $an->jam_mulai, 0, 2) : (int) $w->format('H');
            $sesi = $jam < 12 ? 'Pagi' : 'Siang';

            return [
                'id'     => $t->id,
                'kode'   => 'STR-' . $w->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
                'nama'   => $t->name,
                'jenis'  => ($t->jenis_nama ?? '-') . ' (' . number_format((float) $t->berat_kg, 1, ',', '.') . ' kg)',
                'jadwal' => $w->copy()->locale('id')->translatedFormat('d M Y') . ' • Sesi ' . $sesi,
                'nomor'  => $an ? $this->formatNomor($an->nomor_antrean) : '-',
                'status' => $this->kunciStatus((string) $t->status_setoran, $an),
            ];
        })->values();

        return response()->json(['setoran' => $data]);
    }

    // ---------- bantu ----------

    /** Gabungan status setoran + status antrean -> status yang tampil di tabel */
    private function kunciStatus(string $setoran, $an): string
    {
        $setoran = strtolower($setoran);

        if (in_array($setoran, ['ditolak', 'selesai', 'diperiksa'], true)) {
            return $setoran;
        }

        // status 'diajukan': lihat antrean warga
        if (! $an) {
            return 'diajukan';
        }

        return match (strtolower((string) $an->status)) {
            'menunggu'  => 'menunggu_antrean',
            'dipanggil' => 'dipanggil',
            default     => 'diajukan',
        };
    }

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }
}
