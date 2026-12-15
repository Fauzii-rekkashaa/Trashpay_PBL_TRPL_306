<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\JadwalAturan;
use App\Support\StatusJenis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SetoranController extends Controller
{
    private function warga(Request $request): int
    {
        abort_unless($request->user()?->role === 'warga', 403);

        return (int) $request->user()->id;
    }

    /** Id jenis sampah yang berstatus Tidak Diterima (diatur Pengurus). */
    private function tidakDiterima(): array
    {
        try {
            return collect(StatusJenis::tidakDiterima())->map(fn ($x) => (int) $x)->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Kategori jenis sampah (Plastik, Kertas, Logam, Kaca, Lainnya). */
    private function kategoriJenis(object $j): string
    {
        try {
            $peta = StatusJenis::kategoriPeta();
            if (is_array($peta) && isset($peta[(int) $j->id])) {
                return (string) $peta[(int) $j->id];
            }
        } catch (\Throwable $e) {
            // lanjut ke cara berikutnya
        }

        try {
            $k = StatusJenis::kategori((string) $j->nama);
            if (is_string($k) && $k !== '') {
                return $k;
            }
        } catch (\Throwable $e) {
            // lanjut
        }

        return 'Lainnya';
    }

    private function bersih(?string $t, int $maks): string
    {
        $t = trim(preg_replace('/\s+/', ' ', (string) $t) ?? '');

        return mb_substr($t, 0, $maks);
    }

    /** GET /api/jenis-sampah */
    public function jenis(Request $request): JsonResponse
    {
        $this->warga($request);

        $tdk = $this->tidakDiterima();

        $data = DB::table('jenis_sampah')
            ->orderBy('nama')
            ->get(['id', 'nama', 'harga_per_kg'])
            ->reject(fn ($j) => in_array((int) $j->id, $tdk, true))
            ->map(fn ($j) => [
                'id'           => (int) $j->id,
                'nama'         => $j->nama,
                'kategori'     => $this->kategoriJenis($j),
                'harga_per_kg' => (float) $j->harga_per_kg,
            ])
            ->values();

        return response()->json(['data' => $data]);
    }

    /**
     * POST /api/setoran  (multipart)
     * jenis_id, berat_kg, jadwal_id, tanggal (Y-m-d), deskripsi?, catatan?, foto[] (1-3)
     * Membuat satu setoran (status diajukan) sekaligus satu antrean.
     */
    public function ajukan(Request $request): JsonResponse
    {
        $uid = $this->warga($request);

        $v = $request->validate([
            'jenis_id'  => ['required', 'integer'],
            'berat_kg'  => ['required', 'numeric', 'min:0.5', 'max:50'],
            'jadwal_id' => ['required', 'integer'],
            'tanggal'   => ['required', 'date_format:Y-m-d'],
            'deskripsi' => ['nullable', 'string', 'max:150'],
            'catatan'   => ['nullable', 'string', 'max:150'],
            'foto'      => ['required', 'array', 'min:1', 'max:3'],
            'foto.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'jenis_id.required'  => 'Pilih jenis sampah',
            'berat_kg.required'  => 'Berat wajib diisi',
            'berat_kg.numeric'   => 'Berat harus berupa angka',
            'berat_kg.min'       => 'Berat minimal 0,5 kg',
            'berat_kg.max'       => 'Berat maksimal 50 kg',
            'jadwal_id.required' => 'Pilih slot kedatangan',
            'tanggal.required'   => 'Pilih tanggal kedatangan',
            'foto.required'      => 'Tambahkan minimal 1 foto',
            'foto.max'           => 'Maksimal 3 foto',
            'foto.*.image'       => 'File harus berupa gambar',
            'foto.*.mimes'       => 'Format foto harus JPG, PNG, atau WebP',
            'foto.*.max'         => 'Ukuran foto maksimal 4 MB',
        ]);

        $jenis = DB::table('jenis_sampah')->where('id', $v['jenis_id'])->first(['id', 'nama', 'harga_per_kg']);

        if (! $jenis || in_array((int) $jenis->id, $this->tidakDiterima(), true)) {
            return response()->json([
                'message' => 'Jenis sampah ini tidak diterima.',
                'errors'  => ['jenis_id' => ['Jenis sampah ini tidak diterima.']],
            ], 422);
        }

        $berat = round((float) $v['berat_kg'], 2);
        $nilai = round($berat * (float) $jenis->harga_per_kg, 2);

        return DB::transaction(function () use ($request, $uid, $v, $jenis, $berat, $nilai) {
            // kunci baris jadwal supaya dua warga tidak mendapat nomor yang sama
            $j = DB::table('jadwal_penyetoran')->where('id', $v['jadwal_id'])->lockForUpdate()->first();
            if (! $j) {
                return response()->json(['message' => 'Jadwal tidak ditemukan.'], 404);
            }

            $r = collect(JadwalAturan::semua())->firstWhere('id', (int) $j->id);

            if ($r['tanggal'] !== $v['tanggal']) {
                return response()->json(['message' => 'Tanggal tidak sesuai dengan jadwal yang dipilih.'], 422);
            }
            if ($alasan = JadwalAturan::alasanTutup($r)) {
                return response()->json(['message' => $alasan], 422);
            }

            $sudah = DB::table('antrean_setoran')
                ->where('user_id', $uid)
                ->whereDate('waktu_daftar', $v['tanggal'])
                ->whereIn('status', ['menunggu', 'dipanggil', 'sedang_dilayani'])
                ->exists();
            if ($sudah) {
                return response()->json(['message' => 'Kamu sudah punya antrean aktif pada tanggal tersebut.'], 409);
            }

            $nomor = (int) DB::table('antrean_setoran')
                ->where('jadwal_id', $j->id)
                ->whereDate('waktu_daftar', $v['tanggal'])
                ->max('nomor_antrean') + 1;

            // semua pemeriksaan lolos: baru simpan foto
            $paths = [];
            foreach ((array) $request->file('foto', []) as $f) {
                $paths[] = $f->store('setoran', 'public');
            }

            // waktu_daftar = waktu kedatangan sesuai jadwal (agar kuota dan tampilan petugas per tanggal benar)
            $waktuJadwal = Carbon::parse($v['tanggal'] . ' ' . $j->jam_mulai);

            $antreanId = (int) DB::table('antrean_setoran')->insertGetId([
                'user_id'       => $uid,
                'jadwal_id'     => (int) $j->id,
                'nomor_antrean' => $nomor,
                'status'        => 'menunggu',
                'waktu_daftar'  => $waktuJadwal,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $setoranId = (int) DB::table('transaksi_setoran')->insertGetId([
                'user_id'         => $uid,
                'jenis_id'        => (int) $jenis->id,
                'berat_kg'        => $berat,
                'nilai_rupiah'    => $nilai,
                'foto_bukti_path' => $paths[0] ?? null,
                'status_setoran'  => 'diajukan',
                'tanggal'         => now(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $catat = function (string $aksi, string $tipe, int $id, string $detail) use ($request, $uid) {
                DB::table('audit_log')->insert([
                    'user_id'     => $uid,
                    'actor'       => 'user#' . $uid,
                    'action'      => $aksi,
                    'object_type' => $tipe,
                    'object_id'   => (string) $id,
                    'result'      => 'berhasil',
                    'ip_address'  => $request->ip(),
                    'detail'      => mb_substr($detail, 0, 255),
                    'created_at'  => now(),
                ]);
            };

            $catat('ajukan_setoran', 'transaksi_setoran', $setoranId,
                'antrean=' . $antreanId . ';jadwal=' . (int) $j->id . ';jenis=' . (int) $jenis->id . ';berat=' . $berat);
            $catat('daftar_antrean', 'antrean_setoran', $antreanId,
                'jadwal=' . (int) $j->id . ';nomor=' . $nomor . ';tanggal=' . $v['tanggal']);

            // data tambahan yang tidak punya kolom di tabel transaksi_setoran
            $deskripsi = $this->bersih($v['deskripsi'] ?? '', 70);
            $catatan   = $this->bersih($v['catatan'] ?? '', 70);
            if ($deskripsi !== '' || $catatan !== '') {
                $catat('catatan_setoran', 'transaksi_setoran', $setoranId,
                    'deskripsi=' . $deskripsi . '|catatan=' . $catatan);
            }
            if (count($paths) > 1) {
                $catat('foto_setoran', 'transaksi_setoran', $setoranId,
                    'foto=' . implode(',', array_slice($paths, 1)));
            }

            return response()->json([
                'message' => 'Setoran dan antrean berhasil diajukan.',
                'data'    => [
                    'setoran_id'    => $setoranId,
                    'antrean_id'    => $antreanId,
                    'nomor_antrean' => $nomor,
                    'tanggal'       => $v['tanggal'],
                    'mulai'         => substr((string) $j->jam_mulai, 0, 5),
                    'selesai'       => substr((string) $j->jam_selesai, 0, 5),
                    'status'        => 'diajukan',
                    'nilai_rupiah'  => $nilai,
                ],
            ], 201);
        });
    }

    /** GET /api/riwayat-setoran : 50 setoran terakhir milik warga */
    public function riwayat(Request $request): JsonResponse
    {
        $uid = $this->warga($request);

        $data = DB::table('transaksi_setoran as t')
            ->join('jenis_sampah as j', 'j.id', '=', 't.jenis_id')
            ->where('t.user_id', $uid)
            ->orderByDesc('t.tanggal')
            ->orderByDesc('t.id')
            ->limit(50)
            ->get(['t.id', 'j.nama as jenis', 't.berat_kg', 't.nilai_rupiah', 't.status_setoran', 't.foto_bukti_path', 't.tanggal'])
            ->map(fn ($t) => [
                'id'           => (int) $t->id,
                'jenis'        => $t->jenis,
                'berat_kg'     => (float) $t->berat_kg,
                'nilai_rupiah' => (float) $t->nilai_rupiah,
                'status'       => $t->status_setoran,
                'foto_path'    => $t->foto_bukti_path ? '/storage/' . $t->foto_bukti_path : null,
                'tanggal'      => Carbon::parse($t->tanggal)->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $data]);
    }
}
