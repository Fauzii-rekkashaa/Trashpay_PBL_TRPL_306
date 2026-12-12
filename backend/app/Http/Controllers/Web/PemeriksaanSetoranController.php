<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PemeriksaanSetoranController extends Controller
{
    // Sama seperti AntreanController (sesuaikan kalau nama kolom di databasemu beda)
    private const T_ANTREAN  = 'antrean_setoran';
    private const T_JADWAL   = 'jadwal_penyetoran';
    private const KOL_JADWAL = 'jadwal_id';

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /setoran/{id}/pemeriksaan */
    public function halaman(int $id): View
    {
        $this->izin();
        abort_unless(DB::table('transaksi_setoran')->where('id', $id)->exists(), 404);

        try {
            $menunggu = DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', now()->toDateString())
                ->where('status', 'menunggu')
                ->count();
        } catch (\Throwable $e) {
            $menunggu = 0;
        }

        return view('petugas.pemeriksaan', ['id' => $id, 'menunggu' => $menunggu]);
    }

    /** GET /setoran/{id}/pemeriksaan/data */
    public function data(int $id): JsonResponse
    {
        $this->izin();

        $t = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('jenis_sampah as s', 's.id', '=', 't.jenis_id')
            ->where('t.id', $id)
            ->first(['t.id', 't.user_id', 't.jenis_id', 't.berat_kg', 't.status_setoran', 't.tanggal',
                     'u.name', 's.nama as jenis_nama']);

        if (! $t) {
            return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
        }

        $waktu = Carbon::parse($t->tanggal);

        // antrean milik warga yang sama pada hari pengajuan
        $a = DB::table(self::T_ANTREAN . ' as a')
            ->leftJoin(self::T_JADWAL . ' as j', 'j.id', '=', 'a.' . self::KOL_JADWAL)
            ->where('a.user_id', $t->user_id)
            ->whereDate('a.waktu_daftar', $waktu->toDateString())
            ->orderByDesc('a.id')
            ->first(['a.nomor_antrean', 'j.jam_mulai', 'j.jam_selesai']);

        $tgl = $waktu->copy()->locale('id')->translatedFormat('d M Y');
        $jadwal = $a && $a->jam_mulai
            ? $tgl . ' • ' . $this->labelSesi($a->jam_mulai, $a->jam_selesai)
            : $tgl;

        $jenis = DB::table('jenis_sampah')->orderBy('nama')->get(['id', 'nama', 'harga_per_kg'])
            ->map(fn ($j) => [
                'id'    => $j->id,
                'label' => $j->nama . ' (Rp ' . number_format((float) $j->harga_per_kg, 0, ',', '.') . ' / kg)',
            ])->values();

        // kondisi + catatan terakhir dibaca dari audit_log
        [$kondisi, $catatan] = $this->bacaPemeriksaan($id);

        return response()->json([
            'id'             => $t->id,
            'kode'           => 'STR-' . $waktu->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
            'nama'           => $t->name,
            'nomor'          => $a ? $this->formatNomor($a->nomor_antrean) : '-',
            'jadwal'         => $jadwal,
            'jam_diajukan'   => $waktu->format('H:i') . ' WIB',
            'jenis_diajukan' => ($t->jenis_nama ?? '-') . ' (Estimasi ' . number_format((float) $t->berat_kg, 1, ',', '.') . ' kg)',
            'jenis_id'       => $t->jenis_id,
            'jenis'          => $jenis,
            'status'         => $t->status_setoran,
            'kondisi'        => $kondisi,
            'catatan'        => $catatan,
        ]);
    }

    /** POST /setoran/{id}/mulai-periksa  (diajukan -> diperiksa) */
    public function mulai(Request $request, int $id): JsonResponse
    {
        $this->izin();

        return DB::transaction(function () use ($request, $id) {
            $t = DB::table('transaksi_setoran')->where('id', $id)->lockForUpdate()->first();
            if (! $t) {
                return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
            }
            if ($t->status_setoran === 'diajukan') {
                DB::table('transaksi_setoran')->where('id', $id)->update([
                    'status_setoran' => 'diperiksa',
                    'petugas_id'     => Auth::id(),
                ]);
                $this->catat($request, 'mulai_periksa', $id, 'status diajukan -> diperiksa');
            }

            return response()->json(['message' => 'ok']);
        });
    }

    /** POST /setoran/{id}/terima   { jenis_id, kondisi, catatan? } */
    public function terima(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'jenis_id' => ['required', 'integer', 'exists:jenis_sampah,id'],
            'kondisi'  => ['required', 'in:baik,cukup,kurang'],
            'catatan'  => ['nullable', 'string', 'max:200'],
        ]);

        return DB::transaction(function () use ($request, $id, $v) {
            $t = DB::table('transaksi_setoran')->where('id', $id)->lockForUpdate()->first();
            if (! $t) {
                return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
            }
            if ($t->status_setoran !== 'diperiksa') {
                return response()->json(['message' => 'Setoran ini sudah diproses sebelumnya.'], 409);
            }

            DB::table('transaksi_setoran')->where('id', $id)->update([
                'jenis_id'   => $v['jenis_id'],
                'petugas_id' => Auth::id(),
            ]);
            $this->catat($request, 'periksa_setoran', $id, $this->susunDetail($v['kondisi'], $v['catatan'] ?? ''));

            return response()->json(['message' => 'Pemeriksaan disimpan. Lanjut ke penimbangan.']);
        });
    }

    /** POST /setoran/{id}/tolak   { kondisi?, catatan } */
    public function tolak(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'kondisi' => ['nullable', 'in:baik,cukup,kurang'],
            'catatan' => ['required', 'string', 'max:200'],
        ], [
            'catatan.required' => 'Isi catatan alasan penolakan.',
        ]);

        return DB::transaction(function () use ($request, $id, $v) {
            $t = DB::table('transaksi_setoran')->where('id', $id)->lockForUpdate()->first();
            if (! $t) {
                return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
            }
            if ($t->status_setoran !== 'diperiksa') {
                return response()->json(['message' => 'Setoran ini sudah diproses sebelumnya.'], 409);
            }

            DB::table('transaksi_setoran')->where('id', $id)->update([
                'status_setoran' => 'ditolak',
                'petugas_id'     => Auth::id(),
            ]);
            $this->catat($request, 'tolak_setoran', $id, $this->susunDetail($v['kondisi'] ?? '', $v['catatan']));

            return response()->json(['message' => 'Setoran ditolak.']);
        });
    }

    // ---------- audit_log (kondisi + catatan disimpan di sini) ----------

    private function susunDetail(string $kondisi, string $catatan): string
    {
        return mb_substr('kondisi=' . $kondisi . '|catatan=' . $catatan, 0, 255);
    }

    private function catat(Request $request, string $aksi, int $id, string $detail): void
    {
        $u = Auth::user();

        DB::table('audit_log')->insert([
            'user_id'     => $u->id,
            'actor'       => 'user#' . $u->id,
            'action'      => $aksi,
            'object_type' => 'transaksi_setoran',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** @return array{0: ?string, 1: ?string}  [kondisi, catatan] terakhir */
    private function bacaPemeriksaan(int $id): array
    {
        $baris = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('object_id', (string) $id)
            ->whereIn('action', ['periksa_setoran', 'tolak_setoran'])
            ->orderByDesc('id')
            ->first(['detail']);

        if ($baris && preg_match('/^kondisi=(\w*)\|catatan=(.*)$/s', (string) $baris->detail, $m)) {
            return [$m[1] !== '' ? $m[1] : null, $m[2] !== '' ? $m[2] : null];
        }

        return [null, null];
    }

    // ---------- bantu ----------

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }

    private function labelSesi($mulai, $selesai): string
    {
        $m = substr((string) $mulai, 0, 5);
        $s = $selesai ? substr((string) $selesai, 0, 5) : '';
        $sesi = ((int) substr($m, 0, 2)) < 12 ? 'Pagi' : 'Siang';

        return "Sesi {$sesi} ({$m} - {$s})";
    }
}
