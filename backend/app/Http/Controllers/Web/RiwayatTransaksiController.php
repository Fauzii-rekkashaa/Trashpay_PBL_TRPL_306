<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RiwayatTransaksiController extends Controller
{
    private const T_ANTREAN = 'antrean_setoran';
    private const BATAS     = 500;

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /riwayat-transaksi */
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

        return view('petugas.riwayat', [
            'menunggu' => $menunggu,
            'dari'     => now()->startOfMonth()->toDateString(),
            'sampai'   => now()->toDateString(),
        ]);
    }

    /** GET /riwayat-transaksi/data?dari=&sampai=&status= */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:semua,selesai,ditolak'],
        ]);

        $q = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->whereIn('t.status_setoran', ['selesai', 'ditolak']);

        if (! empty($v['dari'])) {
            $q->whereDate('t.tanggal', '>=', $v['dari']);
        }
        if (! empty($v['sampai'])) {
            $q->whereDate('t.tanggal', '<=', $v['sampai']);
        }
        if (! empty($v['status']) && $v['status'] !== 'semua') {
            $q->where('t.status_setoran', $v['status']);
        }

        $rows = $q->orderByDesc('t.tanggal')
            ->orderByDesc('t.id')
            ->limit(self::BATAS)
            ->get(['t.id', 't.jenis_id', 't.berat_kg', 't.nilai_rupiah', 't.status_setoran', 't.tanggal', 'u.name']);

        // rincian penimbangan terakhir tiap setoran (urut id naik, yang terakhir menimpa)
        $log = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('action', 'timbang_setoran')
            ->whereIn('object_id', $rows->pluck('id')->map(fn ($i) => (string) $i))
            ->orderBy('id')
            ->pluck('detail', 'object_id');

        $idJenis = [];
        $rincian = [];
        foreach ($rows as $r) {
            $detail = (string) ($log[(string) $r->id] ?? '');
            $daftar = [];
            if (str_starts_with($detail, 'items=')) {
                foreach (explode(';', substr($detail, 6)) as $bagian) {
                    $p = explode(':', $bagian);
                    if ($p[0] !== '') {
                        $daftar[] = (int) $p[0];
                    }
                }
            }
            if (! $daftar && $r->jenis_id) {
                $daftar[] = (int) $r->jenis_id;
            }
            $rincian[$r->id] = $daftar;
            $idJenis = array_merge($idJenis, $daftar);
        }

        $nama = DB::table('jenis_sampah')->whereIn('id', array_unique($idJenis))->pluck('nama', 'id');

        $data = $rows->map(function ($r) use ($rincian, $nama) {
            $w = Carbon::parse($r->tanggal);
            $jenis = collect($rincian[$r->id])
                ->map(fn ($j) => $nama[$j] ?? ('Jenis #' . $j))
                ->implode(', ');

            return [
                'id'      => $r->id,
                'tanggal' => $w->copy()->locale('id')->translatedFormat('d M Y, H:i'),
                'kode'    => 'TRX-' . $w->format('Ymd') . '-' . str_pad((string) $r->id, 3, '0', STR_PAD_LEFT),
                'nama'    => $r->name,
                'jenis'   => $jenis !== '' ? $jenis : '-',
                'berat'   => (float) $r->berat_kg,
                'nilai'   => (int) round((float) $r->nilai_rupiah),
                'status'  => $r->status_setoran,
                'url'     => $r->status_setoran === 'selesai'
                    ? '/setoran/' . $r->id . '/selesai'
                    : '/setoran/' . $r->id . '/pemeriksaan',
            ];
        })->values();

        return response()->json(['data' => $data]);
    }
}
