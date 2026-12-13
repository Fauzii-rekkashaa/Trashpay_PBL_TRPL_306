<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\StatusJenis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JenisHargaController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::user()?->role === 'pengurus', 403);
    }

    private function catat(Request $request, string $aksi, int $id, string $detail): void
    {
        $p = Auth::user();

        DB::table('audit_log')->insert([
            'user_id'     => $p->id,
            'actor'       => 'user#' . $p->id,
            'action'      => $aksi,
            'object_type' => 'jenis_sampah',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** GET /jenis-harga */
    public function halaman(): View
    {
        $this->izin();

        $menunggu = DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();

        return view('pengurus.jenis', ['menunggu' => $menunggu]);
    }

    /** GET /jenis-harga/data */
    public function data(): JsonResponse
    {
        $this->izin();

        $adaUpdated = Schema::hasColumn('jenis_sampah', 'updated_at');
        $status = StatusJenis::peta();
        $kategori = StatusJenis::kategoriPeta();

        $audit = DB::table('audit_log')
            ->where('object_type', 'jenis_sampah')
            ->selectRaw('object_id as oid, MAX(created_at) as t')
            ->groupBy('object_id')
            ->pluck('t', 'oid');

        $data = DB::table('jenis_sampah')->orderBy('nama')->get()->map(function ($j) use ($adaUpdated, $status, $kategori, $audit) {
            $waktu = collect([
                $adaUpdated ? ($j->updated_at ?? null) : null,
                $audit[$j->id] ?? null,
            ])->filter()->map(fn ($x) => Carbon::parse($x))->sortDesc()->first();

            return [
                'id'       => $j->id,
                'nama'     => $j->nama,
                'kategori' => $kategori[(int) $j->id] ?? StatusJenis::kategori((string) $j->nama),
                'harga'    => (int) round((float) $j->harga_per_kg),
                'diterima' => $status[(int) $j->id] ?? true,
                'diubah'   => $waktu ? $waktu->copy()->locale('id')->translatedFormat('d M Y') : '-',
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /** POST /jenis-harga */
    public function simpan(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate($this->aturan(), $this->pesan());

        $nama  = trim($v['nama']);
        $harga = (int) round((float) $v['harga']);

        if (DB::table('jenis_sampah')->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->exists()) {
            return $this->galatNama();
        }

        $baris = ['nama' => $nama, 'harga_per_kg' => $harga];
        if (Schema::hasColumn('jenis_sampah', 'created_at')) {
            $baris['created_at'] = now();
        }
        if (Schema::hasColumn('jenis_sampah', 'updated_at')) {
            $baris['updated_at'] = now();
        }

        $id = (int) DB::table('jenis_sampah')->insertGetId($baris);

        $this->catat($request, 'tambah_jenis', $id, 'harga=' . $harga);
        $this->catat($request, 'kategori_jenis', $id, 'kategori=' . $v['kategori']);
        if (! $v['diterima']) {
            $this->catat($request, 'status_jenis', $id, 'diterima=0');
        }

        return response()->json(['message' => 'Jenis sampah ditambahkan.'], 201);
    }

    /** POST /jenis-harga/{id}/ubah */
    public function ubah(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate($this->aturan(), $this->pesan());

        $nama  = trim($v['nama']);
        $harga = (int) round((float) $v['harga']);

        return DB::transaction(function () use ($request, $id, $nama, $harga, $v) {
            $j = DB::table('jenis_sampah')->where('id', $id)->lockForUpdate()->first();
            if (! $j) {
                return response()->json(['message' => 'Jenis sampah tidak ditemukan.'], 404);
            }

            $kembar = DB::table('jenis_sampah')
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->where('id', '!=', $id)
                ->exists();
            if ($kembar) {
                return $this->galatNama();
            }

            $hargaLama    = (int) round((float) $j->harga_per_kg);
            $diterimaLama = StatusJenis::peta()[$id] ?? true;
            $kategoriLama = StatusJenis::kategoriPeta()[$id] ?? StatusJenis::kategori((string) $j->nama);

            $ubah = ['nama' => $nama, 'harga_per_kg' => $harga];
            if (Schema::hasColumn('jenis_sampah', 'updated_at')) {
                $ubah['updated_at'] = now();
            }
            DB::table('jenis_sampah')->where('id', $id)->update($ubah);

            $catatan = [];
            if ($hargaLama !== $harga) {
                $catatan[] = 'harga=' . $hargaLama . '>' . $harga;
            }
            if ($j->nama !== $nama) {
                $catatan[] = 'nama_diubah';
            }
            if ($catatan) {
                $this->catat($request, 'ubah_jenis', $id, implode('|', $catatan));
            }
            if ($kategoriLama !== $v['kategori']) {
                $this->catat($request, 'kategori_jenis', $id, 'kategori=' . $v['kategori']);
            }
            if ($diterimaLama !== (bool) $v['diterima']) {
                $this->catat($request, 'status_jenis', $id, 'diterima=' . ($v['diterima'] ? '1' : '0'));
            }

            return response()->json(['message' => 'Jenis sampah disimpan.']);
        });
    }

    /** POST /jenis-harga/{id}/hapus */
    public function hapus(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $tolak = 'Jenis sampah ini sudah dipakai di transaksi, jadi tidak bisa dihapus. Ubah statusnya menjadi Tidak Diterima.';

        try {
            return DB::transaction(function () use ($request, $id, $tolak) {
                $j = DB::table('jenis_sampah')->where('id', $id)->lockForUpdate()->first();
                if (! $j) {
                    return response()->json(['message' => 'Jenis sampah tidak ditemukan.'], 404);
                }

                $dipakai = DB::table('transaksi_setoran')->where('jenis_id', $id)->exists()
                    || DB::table('audit_log')
                        ->where('object_type', 'transaksi_setoran')
                        ->where('action', 'timbang_setoran')
                        ->where(fn ($q) => $q->where('detail', 'like', 'items=' . $id . ':%')
                            ->orWhere('detail', 'like', '%;' . $id . ':%'))
                        ->exists();

                if ($dipakai) {
                    return response()->json(['message' => $tolak], 409);
                }

                DB::table('jenis_sampah')->where('id', $id)->delete();
                $this->catat($request, 'hapus_jenis', $id, 'harga=' . (int) round((float) $j->harga_per_kg));

                return response()->json(['message' => 'Jenis sampah dihapus.']);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['message' => $tolak], 409);
        }
    }

    private function galatNama(): JsonResponse
    {
        return response()->json([
            'message' => 'Nama jenis sampah sudah ada.',
            'errors'  => ['nama' => ['Nama jenis sudah ada']],
        ], 422);
    }

    private function aturan(): array
    {
        return [
            'nama'     => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(StatusJenis::KATEGORI)],
            'harga'    => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'diterima' => ['required', 'boolean'],
        ];
    }

    private function pesan(): array
    {
        return [
            'nama.required'     => 'Nama jenis wajib diisi',
            'nama.max'          => 'Nama jenis terlalu panjang',
            'kategori.required' => 'Kategori wajib dipilih',
            'kategori.in'       => 'Kategori tidak valid',
            'harga.required'    => 'Harga wajib diisi',
            'harga.numeric'     => 'Harga harus berupa angka',
            'harga.gt'          => 'Harga harus lebih dari 0',
            'harga.max'         => 'Harga terlalu besar',
            'diterima.required' => 'Status wajib dipilih',
            'diterima.boolean'  => 'Status tidak valid',
        ];
    }
}
