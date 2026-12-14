<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiAkunController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::user()?->role === 'pengurus', 403);
    }

    /**
     * Cari nilai status_akun yang dipakai tabel users.
     * Kembalian: ['menunggu' => ..., 'aktif' => ..., 'ditolak' => ...] atau ['galat' => 'pesan'].
     */
    private function nilai(): array
    {
        $kol  = DB::selectOne("SHOW COLUMNS FROM users LIKE 'status_akun'");
        $tipe = (string) ($kol->Type ?? '');

        preg_match_all("/'([^']+)'/", $tipe, $m);
        $opsi = $m[1] ?? [];

        // kolom bukan enum (misalnya varchar): pakai nilai standar
        if (! $opsi) {
            return ['menunggu' => 'menunggu', 'aktif' => 'aktif', 'ditolak' => 'ditolak'];
        }

        $pilih = fn (array $kandidat) => collect($kandidat)->first(fn ($k) => in_array($k, $opsi, true));

        $menunggu = $pilih(['menunggu', 'menunggu_verifikasi', 'pending', 'belum_verifikasi']);
        $ditolak  = $pilih(['ditolak', 'tolak', 'rejected']);

        if (! in_array('aktif', $opsi, true) || ! $menunggu || ! $ditolak) {
            return ['galat' => "Kolom status_akun belum punya nilai untuk 'menunggu' dan 'ditolak'. Nilai yang ada sekarang: "
                . implode(', ', $opsi) . '.'];
        }

        return ['menunggu' => $menunggu, 'aktif' => 'aktif', 'ditolak' => $ditolak];
    }

    /** GET /verifikasi-akun */
    public function halaman(): View
    {
        $this->izin();

        return view('pengurus.verifikasi');
    }

    /** GET /verifikasi-akun/data?status=menunggu|terverifikasi|ditolak */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate(['status' => ['nullable', 'in:menunggu,terverifikasi,ditolak']]);
        $tab = $v['status'] ?? 'menunggu';

        $nilai = $this->nilai();
        if (isset($nilai['galat'])) {
            return response()->json(['message' => $nilai['galat']], 422);
        }

        $nilaiTab = match ($tab) {
            'menunggu' => $nilai['menunggu'],
            'ditolak'  => $nilai['ditolak'],
            default    => $nilai['aktif'],
        };

        $hitung = DB::table('users')
            ->where('role', 'warga')
            ->selectRaw('status_akun as s, COUNT(*) as c')
            ->groupBy('status_akun')
            ->pluck('c', 's');

        $data = User::query()
            ->where('role', 'warga')
            ->where('status_akun', $nilaiTab)
            ->orderByDesc('created_at')
            ->limit(500)
            ->get()
            ->map(function ($u) {
                try {
                    $alamat = $u->alamat ?: '-';
                } catch (\Throwable $e) {
                    $alamat = '-';
                }

                $nik = (string) $u->nik;
                if (strlen($nik) > 8) {
                    $nik = substr($nik, 0, 4) . str_repeat('*', strlen($nik) - 8) . substr($nik, -4);
                }

                return [
                    'id'      => $u->id,
                    'nama'    => $u->name,
                    'email'   => $u->email,
                    'no_hp'   => $u->no_hp ?: '-',
                    'alamat'  => $alamat,
                    'nik'     => $nik !== '' ? $nik : '-',
                    'tanggal' => $u->created_at ? $u->created_at->copy()->locale('id')->translatedFormat('d M Y') : '-',
                ];
            })->values();

        return response()->json([
            'data'   => $data,
            'jumlah' => [
                'menunggu'      => (int) ($hitung[$nilai['menunggu']] ?? 0),
                'terverifikasi' => (int) ($hitung[$nilai['aktif']] ?? 0),
                'ditolak'       => (int) ($hitung[$nilai['ditolak']] ?? 0),
            ],
        ]);
    }

    /** POST /verifikasi-akun/{id}/verifikasi */
    public function verifikasi(Request $request, int $id): JsonResponse
    {
        return $this->ubah($request, $id, 'aktif', 'verifikasi_akun', 'Akun berhasil diverifikasi.');
    }

    /** POST /verifikasi-akun/{id}/tolak */
    public function tolak(Request $request, int $id): JsonResponse
    {
        return $this->ubah($request, $id, 'ditolak', 'tolak_akun', 'Akun ditolak.');
    }

    private function ubah(Request $request, int $id, string $tujuan, string $aksi, string $pesan): JsonResponse
    {
        $this->izin();

        $nilai = $this->nilai();
        if (isset($nilai['galat'])) {
            return response()->json(['message' => $nilai['galat']], 422);
        }

        return DB::transaction(function () use ($request, $id, $tujuan, $aksi, $pesan, $nilai) {
            $u = DB::table('users')
                ->where('id', $id)
                ->where('role', 'warga')
                ->lockForUpdate()
                ->first(['id', 'status_akun']);

            if (! $u) {
                return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
            }
            if ($u->status_akun !== $nilai['menunggu']) {
                return response()->json(['message' => 'Akun ini sudah diproses sebelumnya.'], 409);
            }

            DB::table('users')->where('id', $id)->update(['status_akun' => $nilai[$tujuan]]);

            // Notifikasi untuk warga
            $diterima = $tujuan === 'aktif';
            DB::table('notifikasi')->insert([
                'user_id'    => $id,
                'judul'      => $diterima ? 'Akun diverifikasi' : 'Verifikasi akun ditolak',
                'isi'        => $diterima
                    ? 'Akun kamu sudah aktif. Silakan masuk dan mulai menyetor sampah.'
                    : 'Pendaftaran kamu belum dapat disetujui. Hubungi pengurus untuk informasi lebih lanjut.',
                'dibaca'     => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $p = Auth::user();
            DB::table('audit_log')->insert([
                'user_id'     => $p->id,
                'actor'       => 'user#' . $p->id,
                'action'      => $aksi,
                'object_type' => 'users',
                'object_id'   => (string) $id,
                'result'      => 'berhasil',
                'ip_address'  => $request->ip(),
                'detail'      => 'status=' . $nilai[$tujuan],
                'created_at'  => now(),
            ]);

            return response()->json(['message' => $pesan]);
        });
    }
}
