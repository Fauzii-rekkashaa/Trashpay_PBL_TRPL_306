<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataPenggunaController extends Controller
{
    private const PERAN    = ['warga', 'petugas', 'pengurus'];
    private const AKTIF    = 'aktif';
    private const NONAKTIF = 'ditolak';   // tidak ada nilai 'nonaktif' di kolom status_akun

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
            'object_type' => 'users',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** GET /data-pengguna */
    public function halaman(): View
    {
        $this->izin();

        $menunggu = DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();

        return view('pengurus.pengguna', ['menunggu' => $menunggu]);
    }

    /** GET /data-pengguna/data?role=warga|petugas|pengurus */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate(['role' => ['required', Rule::in(self::PERAN)]]);

        $q = User::query()->where('role', $v['role']);
        if ($v['role'] === 'warga') {
            $q->whereIn('status_akun', [self::AKTIF, self::NONAKTIF]);
        }

        $data = $q->orderBy('name')->limit(1000)->get()->map(function ($u) {
            try {
                $alamat = (string) ($u->alamat ?? '');
            } catch (\Throwable $e) {
                $alamat = '';
            }

            return [
                'id'     => $u->id,
                'nama'   => $u->name,
                'email'  => $u->email,
                'no_hp'  => $u->no_hp ?: '',
                'alamat' => $alamat,
                'status' => $u->status_akun === self::AKTIF ? 'aktif' : 'nonaktif',
                'saya'   => $u->id === Auth::id(),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /** POST /data-pengguna */
    public function simpan(Request $request): JsonResponse
    {
        $this->izin();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'no_hp' => preg_replace('/\D/', '', (string) $request->input('no_hp')),
            'nik'   => preg_replace('/\D/', '', (string) $request->input('nik')),
        ]);

        $v = $request->validate([
            'role'     => ['required', Rule::in(self::PERAN)],
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'no_hp'    => ['required', 'digits_between:8,15', 'unique:users,no_hp'],
            'nik'      => ['required', 'digits:16', 'unique:users,nik'],
            'alamat'   => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ], $this->pesan(), $this->atribut());

        $u = User::forceCreate([
            'name'        => trim($v['name']),
            'email'       => $v['email'],
            'password'    => $v['password'],
            'no_hp'       => $v['no_hp'],
            'nik'         => $v['nik'],
            'alamat'      => $v['alamat'] ?? null,
            'role'        => $v['role'],
            'status_akun' => self::AKTIF,
        ]);

        $this->catat($request, 'tambah_pengguna', $u->id, 'role=' . $v['role']);

        return response()->json(['message' => 'Akun berhasil ditambahkan.'], 201);
    }

    /** POST /data-pengguna/{id}/ubah */
    public function ubah(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $u = User::query()->whereIn('role', self::PERAN)->find($id);
        if (! $u) {
            return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'no_hp' => preg_replace('/\D/', '', (string) $request->input('no_hp')),
        ]);

        $v = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'no_hp'    => ['required', 'digits_between:8,15', Rule::unique('users', 'no_hp')->ignore($id)],
            'alamat'   => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
        ], $this->pesan(), $this->atribut());

        $u->forceFill([
            'name'   => trim($v['name']),
            'email'  => $v['email'],
            'no_hp'  => $v['no_hp'],
            'alamat' => ($v['alamat'] ?? '') !== '' ? $v['alamat'] : null,
        ]);
        if (! empty($v['password'])) {
            $u->password = $v['password'];
        }
        $u->save();

        $this->catat($request, 'ubah_pengguna', $id, 'role=' . $u->role . (! empty($v['password']) ? '|sandi_diganti' : ''));

        return response()->json(['message' => 'Data akun disimpan.']);
    }

    /** POST /data-pengguna/{id}/status   { aksi: nonaktifkan | aktifkan } */
    public function status(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate(['aksi' => ['required', Rule::in(['nonaktifkan', 'aktifkan'])]]);

        return DB::transaction(function () use ($request, $id, $v) {
            $u = DB::table('users')->where('id', $id)->whereIn('role', self::PERAN)
                ->lockForUpdate()->first(['id', 'role', 'status_akun']);

            if (! $u) {
                return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
            }

            if ($v['aksi'] === 'nonaktifkan') {
                if ($u->id === Auth::id()) {
                    return response()->json(['message' => 'Kamu tidak bisa menonaktifkan akunmu sendiri.'], 422);
                }
                if ($u->status_akun !== self::AKTIF) {
                    return response()->json(['message' => 'Akun ini sudah tidak aktif.'], 409);
                }
                if ($u->role === 'pengurus' && $this->pengurusAktifLain($id) === 0) {
                    return response()->json(['message' => 'Ini pengurus aktif terakhir, tidak bisa dinonaktifkan.'], 409);
                }

                DB::table('users')->where('id', $id)->update(['status_akun' => self::NONAKTIF, 'updated_at' => now()]);
                $this->cabutAkses($id);
                $this->catat($request, 'nonaktifkan_akun', $id, 'role=' . $u->role);

                return response()->json(['message' => 'Akun dinonaktifkan.']);
            }

            if ($u->status_akun !== self::NONAKTIF) {
                return response()->json(['message' => 'Akun ini tidak dalam keadaan nonaktif.'], 409);
            }

            DB::table('users')->where('id', $id)->update(['status_akun' => self::AKTIF, 'updated_at' => now()]);
            $this->catat($request, 'aktifkan_akun', $id, 'role=' . $u->role);

            return response()->json(['message' => 'Akun diaktifkan.']);
        });
    }

    /** POST /data-pengguna/{id}/hapus */
    public function hapus(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $tolak = 'Akun ini sudah punya riwayat (transaksi, antrean, saldo, atau aktivitas), jadi tidak bisa dihapus. Gunakan Nonaktifkan.';

        try {
            return DB::transaction(function () use ($request, $id, $tolak) {
                $u = DB::table('users')->where('id', $id)->whereIn('role', self::PERAN)
                    ->lockForUpdate()->first(['id', 'role', 'status_akun', 'saldo_aktif']);

                if (! $u) {
                    return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
                }
                if ($u->id === Auth::id()) {
                    return response()->json(['message' => 'Kamu tidak bisa menghapus akunmu sendiri.'], 422);
                }
                if ($u->role === 'pengurus' && $u->status_akun === self::AKTIF && $this->pengurusAktifLain($id) === 0) {
                    return response()->json(['message' => 'Ini pengurus aktif terakhir, tidak bisa dihapus.'], 409);
                }
                if ((float) $u->saldo_aktif > 0) {
                    return response()->json(['message' => $tolak], 409);
                }

                $adaSetoran = DB::table('transaksi_setoran')
                    ->where(fn ($q) => $q->where('user_id', $id)->orWhere('petugas_id', $id))
                    ->exists();
                $adaAudit = DB::table('audit_log')->where('user_id', $id)->exists();
                if ($adaSetoran || $adaAudit) {
                    return response()->json(['message' => $tolak], 409);
                }

                try {
                    if (DB::table('antrean_setoran')->where('user_id', $id)->exists()) {
                        return response()->json(['message' => $tolak], 409);
                    }
                } catch (\Throwable $e) {
                    // tabel antrean beda -> abaikan, FK database tetap menjaga
                }

                $this->cabutAkses($id);
                DB::table('users')->where('id', $id)->delete();
                $this->catat($request, 'hapus_pengguna', $id, 'role=' . $u->role);

                return response()->json(['message' => 'Akun dihapus.']);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['message' => $tolak], 409);
        }
    }

    // ---------- bantu ----------

    private function pengurusAktifLain(int $kecuali): int
    {
        return DB::table('users')
            ->where('role', 'pengurus')
            ->where('status_akun', self::AKTIF)
            ->where('id', '!=', $kecuali)
            ->count();
    }

    /** Cabut sesi login web dan token aplikasi supaya langsung keluar. */
    private function cabutAkses(int $id): void
    {
        try {
            DB::table('personal_access_tokens')
                ->where('tokenable_id', $id)
                ->where('tokenable_type', User::class)
                ->delete();
        } catch (\Throwable $e) {
        }
        try {
            DB::table('sessions')->where('user_id', $id)->delete();
        } catch (\Throwable $e) {
        }
    }

    private function pesan(): array
    {
        return [
            'required'            => ':attribute wajib diisi.',
            'email'               => 'Format email tidak valid.',
            'email.unique'        => 'Email sudah dipakai akun lain.',
            'no_hp.unique'        => 'Nomor HP sudah dipakai akun lain.',
            'no_hp.digits_between' => 'Nomor HP harus 8 sampai 15 angka.',
            'nik.unique'          => 'NIK sudah terdaftar.',
            'nik.digits'          => 'NIK harus 16 angka.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'max'                 => ':attribute terlalu panjang.',
        ];
    }

    private function atribut(): array
    {
        return ['name' => 'Nama', 'email' => 'Email', 'no_hp' => 'No. HP', 'nik' => 'NIK', 'alamat' => 'Alamat', 'password' => 'Kata sandi'];
    }
}
