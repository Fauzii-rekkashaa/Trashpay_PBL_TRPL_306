<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\StatusJenis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenimbanganSetoranController extends Controller
{
    // Sama seperti controller lain (sesuaikan kalau nama kolom di databasemu beda)
    private const T_ANTREAN  = 'antrean_setoran';
    private const T_JADWAL   = 'jadwal_penyetoran';
    private const KOL_JADWAL = 'jadwal_id';
    private const MAKS_ITEM  = 10;

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /setoran/{id}/penimbangan */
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

        return view('petugas.penimbangan', ['id' => $id, 'menunggu' => $menunggu]);
    }

    /** GET /setoran/{id}/penimbangan/data */
    public function data(int $id): JsonResponse
    {
        $this->izin();

        $t = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.id', $id)
            ->first(['t.id', 't.user_id', 't.jenis_id', 't.berat_kg', 't.nilai_rupiah',
                     't.status_setoran', 't.tanggal', 'u.name']);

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

        $waktuPeriksa = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('object_id', (string) $id)
            ->where('action', 'mulai_periksa')
            ->orderBy('id')
            ->value('created_at');

        $pemeriksaan = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('object_id', (string) $id)
            ->where('action', 'periksa_setoran')
            ->exists();

        $timbang = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('object_id', (string) $id)
            ->where('action', 'timbang_setoran')
            ->orderByDesc('id')
            ->value('detail');

        $items = $this->bacaItem((string) $timbang);
        if (! $items) {
            // belum pernah ditimbang: mulai dari jenis + estimasi berat pengajuan
            $items = [['jenis_id' => $t->jenis_id, 'berat' => (float) $t->berat_kg]];
        }

        // Jenis "Tidak Diterima" disembunyikan, kecuali yang sudah ada di daftar timbangan ini
        $dipakai = collect($items)->pluck('jenis_id')->map(fn ($x) => (int) $x)->all();
        $ditolak = array_diff(StatusJenis::tidakDiterima(), $dipakai);

        $jenis = DB::table('jenis_sampah')
            ->whereNotIn('id', $ditolak)
            ->orderBy('nama')
            ->get(['id', 'nama', 'harga_per_kg'])
            ->map(fn ($j) => [
                'id'    => $j->id,
                'nama'  => $j->nama,
                'harga' => (int) round((float) $j->harga_per_kg),
            ])->values();

        return response()->json([
            'kode'            => 'STR-' . $w->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
            'nama'            => $t->name,
            'nomor'           => $a ? $this->formatNomor($a->nomor_antrean) : '-',
            'jadwal'          => $w->copy()->locale('id')->translatedFormat('d M Y') . ' • Sesi ' . $sesi,
            'jam_diajukan'    => $w->format('H:i') . ' WIB',
            'jam_diperiksa'   => $waktuPeriksa ? Carbon::parse($waktuPeriksa)->format('H:i') . ' WIB' : '-',
            'status'          => $t->status_setoran,
            'pemeriksaan'     => $pemeriksaan,
            'timbang'         => $timbang !== null,
            'nilai_tersimpan' => (float) $t->nilai_rupiah,
            'jenis'           => $jenis,
            'items'           => $items,
        ]);
    }

    /** POST /setoran/{id}/simpan-timbangan   { items: [{jenis_id, berat}] } */
    public function simpan(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'items'            => ['required', 'array', 'min:1', 'max:' . self::MAKS_ITEM],
            'items.*.jenis_id' => ['required', 'integer', 'exists:jenis_sampah,id'],
            'items.*.berat'    => ['required', 'numeric', 'gt:0', 'max:1000'],
        ], [
            'items.required'         => 'Tambahkan minimal satu jenis sampah.',
            'items.max'              => 'Maksimal ' . self::MAKS_ITEM . ' jenis sampah.',
            'items.*.berat.gt'       => 'Berat harus lebih dari 0.',
            'items.*.berat.required' => 'Isi berat untuk semua jenis sampah.',
            'items.*.berat.numeric'  => 'Berat harus berupa angka.',
        ]);

        $ids = collect($v['items'])->pluck('jenis_id')->map(fn ($x) => (int) $x);
        if ($ids->count() !== $ids->unique()->count()) {
            return response()->json(['message' => 'Jenis sampah tidak boleh dobel.'], 422);
        }
        if (array_intersect($ids->all(), StatusJenis::tidakDiterima())) {
            return response()->json(['message' => 'Ada jenis sampah yang sedang tidak diterima. Pilih jenis lain.'], 422);
        }

        return DB::transaction(function () use ($request, $id, $v) {
            $t = DB::table('transaksi_setoran')->where('id', $id)->lockForUpdate()->first();
            if (! $t) {
                return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
            }
            if ($t->status_setoran !== 'diperiksa') {
                return response()->json(['message' => 'Setoran ini tidak bisa ditimbang (status: ' . $t->status_setoran . ').'], 409);
            }
            $sudahPeriksa = DB::table('audit_log')
                ->where('object_type', 'transaksi_setoran')
                ->where('object_id', (string) $id)
                ->where('action', 'periksa_setoran')
                ->exists();
            if (! $sudahPeriksa) {
                return response()->json(['message' => 'Simpan hasil pemeriksaan dulu sebelum menimbang.'], 409);
            }

            $harga = DB::table('jenis_sampah')
                ->whereIn('id', collect($v['items'])->pluck('jenis_id'))
                ->pluck('harga_per_kg', 'id');

            $totalNilai = 0;
            $totalBerat = 0.0;
            $terberat = ['jenis_id' => null, 'berat' => -1];
            $potongan = [];
            foreach ($v['items'] as $it) {
                $berat = round((float) $it['berat'], 2);
                $hg    = (int) round((float) ($harga[$it['jenis_id']] ?? 0));
                $totalNilai += (int) round($berat * $hg);
                $totalBerat += $berat;
                if ($berat > $terberat['berat']) {
                    $terberat = ['jenis_id' => (int) $it['jenis_id'], 'berat' => $berat];
                }
                $potongan[] = (int) $it['jenis_id'] . ':' . number_format($berat, 2, '.', '') . ':' . $hg;
            }
            $detail = 'items=' . implode(';', $potongan);
            if (strlen($detail) > 255) {
                return response()->json(['message' => 'Terlalu banyak data penimbangan.'], 422);
            }

            DB::table('transaksi_setoran')->where('id', $id)->update([
                'jenis_id'     => $terberat['jenis_id'],
                'berat_kg'     => round($totalBerat, 2),
                'nilai_rupiah' => $totalNilai,
                'petugas_id'   => Auth::id(),
            ]);
            $this->catat($request, 'timbang_setoran', $id, $detail);

            return response()->json([
                'message'     => 'Hasil penimbangan disimpan.',
                'total_nilai' => $totalNilai,
                'total_berat' => round($totalBerat, 2),
            ]);
        });
    }

    /** POST /setoran/{id}/selesaikan  (kredit saldo warga + status selesai) */
    public function selesaikan(Request $request, int $id): JsonResponse
    {
        $this->izin();

        return DB::transaction(function () use ($request, $id) {
            $t = DB::table('transaksi_setoran')->where('id', $id)->lockForUpdate()->first();
            if (! $t) {
                return response()->json(['message' => 'Setoran tidak ditemukan.'], 404);
            }
            if ($t->status_setoran !== 'diperiksa') {
                return response()->json(['message' => 'Setoran ini sudah diproses sebelumnya.'], 409);
            }

            $sudahTimbang = DB::table('audit_log')
                ->where('object_type', 'transaksi_setoran')
                ->where('object_id', (string) $id)
                ->where('action', 'timbang_setoran')
                ->exists();
            if (! $sudahTimbang || (float) $t->nilai_rupiah <= 0) {
                return response()->json(['message' => 'Simpan hasil penimbangan dulu.'], 409);
            }

            // saldo ditambah dengan increment (saldo = saldo + x), aman dari lost update
            DB::table('users')->where('id', $t->user_id)->increment('saldo_aktif', $t->nilai_rupiah);
            DB::table('transaksi_setoran')->where('id', $id)->update([
                'status_setoran' => 'selesai',
                'petugas_id'     => Auth::id(),
            ]);
            $this->catat($request, 'selesai_setoran', $id,
                'nilai=' . (int) $t->nilai_rupiah . '|kg=' . number_format((float) $t->berat_kg, 2, '.', ''));

            return response()->json(['message' => 'Transaksi selesai. Saldo warga sudah ditambahkan.']);
        });
    }

    // ---------- bantu ----------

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

    /** "items=1:3.50:3500;2:3.50:2200" -> [['jenis_id'=>1,'berat'=>3.5], ...] */
    private function bacaItem(string $detail): array
    {
        if (! str_starts_with($detail, 'items=')) {
            return [];
        }

        $hasil = [];
        foreach (explode(';', substr($detail, 6)) as $bagian) {
            $p = explode(':', $bagian);
            if (count($p) >= 2) {
                $hasil[] = ['jenis_id' => (int) $p[0], 'berat' => (float) $p[1]];
            }
        }

        return $hasil;
    }

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }
}
