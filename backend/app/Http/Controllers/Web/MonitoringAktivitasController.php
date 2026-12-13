<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringAktivitasController extends Controller
{
    private const PER_HALAMAN = 10;
    private const BATAS_BARIS = 5000;

    /** Pencatatan pendamping yang selalu muncul bersama aksi utama; disembunyikan agar tidak dobel. */
    private const DISEMBUNYIKAN = ['kategori_jenis', 'tanggal_jadwal'];

    private function izin(): void
    {
        abort_unless(Auth::user()?->role === 'pengurus', 403);
    }

    /** GET /monitoring-aktivitas */
    public function halaman(): View
    {
        $this->izin();

        $menunggu = DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();

        return view('pengurus.monitoring', ['menunggu' => $menunggu]);
    }

    private function dasar()
    {
        return DB::table('audit_log as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->whereNotIn('a.action', self::DISEMBUNYIKAN);
    }

    /** GET /monitoring-aktivitas/data */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'dari'    => ['required', 'date_format:Y-m-d'],
            'sampai'  => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'role'    => ['nullable', 'in:warga,petugas,pengurus'],
            'q'       => ['nullable', 'string', 'max:100'],
            'halaman' => ['nullable', 'integer', 'min:1'],
        ], [
            'dari.required'         => 'Tanggal "Dari" wajib diisi.',
            'sampai.required'       => 'Tanggal "Sampai" wajib diisi.',
            'dari.date_format'      => 'Tanggal "Dari" tidak valid.',
            'sampai.date_format'    => 'Tanggal "Sampai" tidak valid.',
            'sampai.after_or_equal' => 'Tanggal "Sampai" tidak boleh sebelum "Dari".',
        ]);

        $dari   = Carbon::createFromFormat('Y-m-d', $v['dari'])->startOfDay();
        $sampai = Carbon::createFromFormat('Y-m-d', $v['sampai'])->endOfDay();

        if ($dari->diffInDays($sampai) > 366) {
            return response()->json(['message' => 'Rentang tanggal maksimal 1 tahun.'], 422);
        }

        // ----- kartu -----
        $hariIni = $this->dasar()
            ->whereBetween('a.created_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])
            ->count();

        $aktif = $this->dasar()
            ->whereBetween('a.created_at', [$dari, $sampai])
            ->whereNotNull('a.user_id')
            ->distinct()
            ->count('a.user_id');

        $gagal = $this->dasar()
            ->whereBetween('a.created_at', [$dari, $sampai])
            ->whereNotNull('a.result')
            ->where('a.result', '!=', '')
            ->where('a.result', '!=', 'berhasil')
            ->count();

        // ----- daftar -----
        $rows = $this->dasar()
            ->whereBetween('a.created_at', [$dari, $sampai])
            ->when($v['role'] ?? null, fn ($q, $r) => $q->where('u.role', $r))
            ->orderByDesc('a.id')
            ->limit(self::BATAS_BARIS)
            ->get([
                'a.id', 'a.user_id', 'a.actor', 'a.action', 'a.object_type', 'a.object_id',
                'a.result', 'a.detail', 'a.created_at', 'u.name', 'u.role',
            ]);

        $rujukan = $this->ambilRujukan($rows);

        $baris = $rows->map(function ($r) use ($rujukan) {
            [$modul, $teks] = $this->susun($r, $rujukan);
            $berhasil = $r->result === null || $r->result === '' || $r->result === 'berhasil';

            if (! $berhasil && ! str_starts_with($teks, 'Gagal')) {
                $teks = 'Gagal: ' . lcfirst($teks);
            }

            return [
                'waktu'     => Carbon::parse($r->created_at)->locale('id')->translatedFormat('d M Y, H:i'),
                'nama'      => $r->name ?: ($r->actor ?: 'Sistem'),
                'role'      => $r->role ? ucfirst($r->role) : '-',
                'aktivitas' => $teks,
                'modul'     => $modul,
                'status'    => $berhasil ? 'Berhasil' : 'Gagal',
            ];
        });

        $q = mb_strtolower(trim((string) ($v['q'] ?? '')));
        if ($q !== '') {
            $baris = $baris->filter(fn ($b) => str_contains(
                mb_strtolower($b['nama'] . ' ' . $b['aktivitas'] . ' ' . $b['modul']),
                $q
            ));
        }

        $baris   = $baris->values();
        $total   = $baris->count();
        $maks    = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) ($v['halaman'] ?? 1)), $maks);

        return response()->json([
            'kartu'    => ['hari_ini' => $hariIni, 'aktif' => $aktif, 'gagal' => $gagal],
            'total'    => $total,
            'halaman'  => $halaman,
            'per'      => self::PER_HALAMAN,
            'dibatasi' => $rows->count() >= self::BATAS_BARIS,
            'baris'    => $baris->slice(($halaman - 1) * self::PER_HALAMAN, self::PER_HALAMAN)->values(),
        ]);
    }

    // ---------- bantu ----------

    /** Nama/kode untuk objek yang disebut di catatan (setoran, jenis, pengguna). */
    private function ambilRujukan(Collection $rows): array
    {
        $ids = fn (array $tipe) => $rows->whereIn('object_type', $tipe)
            ->pluck('object_id')
            ->filter(fn ($x) => ctype_digit((string) $x))
            ->map(fn ($x) => (int) $x)
            ->unique()->values()->all();

        $setoran = [];
        if ($daftar = $ids(['transaksi_setoran'])) {
            foreach (DB::table('transaksi_setoran')->whereIn('id', $daftar)->get(['id', 'tanggal']) as $t) {
                $setoran[$t->id] = 'STR-' . Carbon::parse($t->tanggal)->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT);
            }
        }

        $jenis = ($daftar = $ids(['jenis_sampah']))
            ? DB::table('jenis_sampah')->whereIn('id', $daftar)->pluck('nama', 'id')->all()
            : [];

        $pengguna = ($daftar = $ids(['users']))
            ? DB::table('users')->whereIn('id', $daftar)->pluck('name', 'id')->all()
            : [];

        return compact('setoran', 'jenis', 'pengguna');
    }

    /** [modul, kalimat] untuk satu catatan. */
    private function susun(object $r, array $ru): array
    {
        $id     = ctype_digit((string) $r->object_id) ? (int) $r->object_id : null;
        $detail = (string) $r->detail;
        $gagal  = $r->result !== null && $r->result !== '' && $r->result !== 'berhasil';
        $kode   = $id !== null ? ($ru['setoran'][$id] ?? 'setoran #' . $id) : 'setoran';
        $jenis  = $id !== null ? ($ru['jenis'][$id] ?? 'jenis #' . $id) : 'jenis';
        $warga  = $id !== null ? ($ru['pengguna'][$id] ?? 'pengguna #' . $id) : 'pengguna';

        $nilai = function (string $kunci) use ($detail) {
            return preg_match('/(?:^|\|)' . preg_quote($kunci, '/') . '=([^|]*)/', $detail, $m) ? $m[1] : null;
        };

        switch ($r->action) {
            // ----- autentikasi -----
            case 'login':
                return ['Autentikasi', $gagal ? 'Gagal masuk ke sistem' : 'Masuk ke sistem'];
            case 'logout':
                return ['Autentikasi', 'Keluar dari sistem'];
            case 'register':
                return ['Autentikasi', 'Mendaftarkan akun baru'];

            // ----- setoran dan penimbangan -----
            case 'verifikasi_setoran':
                return ['Setoran', ($gagal ? 'Gagal memverifikasi setoran ' : 'Memverifikasi setoran ') . $kode];
            case 'mulai_periksa':
                return ['Setoran', 'Memulai pemeriksaan setoran ' . $kode];
            case 'periksa_setoran':
                return ['Setoran', 'Menyimpan hasil pemeriksaan setoran ' . $kode];
            case 'tolak_setoran':
                return ['Setoran', 'Menolak setoran ' . $kode];
            case 'timbang_setoran':
                return ['Penimbangan', 'Menyimpan hasil penimbangan ' . $kode];
            case 'selesai_setoran':
                $n = $nilai('nilai');
                return ['Penimbangan', 'Menyelesaikan penimbangan ' . $kode
                    . ($n !== null && is_numeric($n) ? ' (Rp ' . number_format((float) $n, 0, ',', '.') . ')' : '')];

            // ----- verifikasi akun -----
            case 'verifikasi_akun':
                return ['Verifikasi Akun', 'Memverifikasi akun warga ' . $warga];
            case 'tolak_akun':
                return ['Verifikasi Akun', 'Menolak akun warga ' . $warga];

            // ----- jenis dan harga -----
            case 'tambah_jenis':
                return ['Jenis dan Harga', 'Menambah jenis sampah ' . $jenis];
            case 'ubah_jenis':
                return ['Jenis dan Harga', 'Mengubah jenis sampah ' . $jenis];
            case 'hapus_jenis':
                return ['Jenis dan Harga', 'Menghapus jenis sampah #' . ($id ?? '?')];
            case 'status_jenis':
                return ['Jenis dan Harga', 'Mengubah status penerimaan ' . $jenis . ' menjadi '
                    . ($detail === 'diterima=1' ? 'Diterima' : 'Tidak Diterima')];

            // ----- jadwal dan kuota -----
            case 'tambah_jadwal':
                $k = $nilai('kuota');
                return ['Jadwal dan Kuota', 'Menambah jadwal penyetoran' . ($k !== null ? ' (kuota ' . $k . ')' : '')];
            case 'ubah_kuota_jadwal':
                $t = $nilai('kuota');
                return ['Jadwal dan Kuota', 'Mengubah kuota jadwal' . ($t !== null ? ' (' . str_replace('>', ' → ', $t) . ')' : '')];
            case 'status_jadwal':
                return ['Jadwal dan Kuota', ($detail === 'aktif=1' ? 'Mengaktifkan' : 'Menonaktifkan') . ' jadwal penyetoran'];

            // ----- edukasi -----
            case 'tambah_edukasi':
                return ['Edukasi', 'Menambah artikel edukasi "' . $this->judul($detail) . '"'];
            case 'ubah_edukasi':
                return ['Edukasi', 'Mengubah artikel edukasi "' . $this->judul($detail) . '"'];
            case 'hapus_edukasi':
                return ['Edukasi', 'Menghapus artikel edukasi "' . $this->judul($detail) . '"'];
            case 'status_edukasi':
                return ['Edukasi', 'Mengubah status artikel edukasi menjadi ' . ($detail === 'status=draft' ? 'Draft' : 'Terbit')];
        }

        // aksi yang belum dikenal: tampilkan kodenya dalam bentuk rapi
        $teks = ucfirst(str_replace('_', ' ', (string) $r->action));
        if ($id !== null) {
            $teks .= ' #' . $id;
        }

        return [$this->modulDariObjek((string) $r->object_type), $teks];
    }

    private function judul(string $detail): string
    {
        return str_starts_with($detail, 'judul=') ? substr($detail, 6) : $detail;
    }

    private function modulDariObjek(string $tipe): string
    {
        return match ($tipe) {
            'transaksi_setoran' => 'Setoran',
            'jenis_sampah'      => 'Jenis dan Harga',
            'jadwal_penyetoran' => 'Jadwal dan Kuota',
            'konten_edukasi'    => 'Edukasi',
            'antrean_setoran'   => 'Antrean',
            'users', 'user'     => 'Data Pengguna',
            ''                  => 'Sistem',
            default             => ucfirst(str_replace('_', ' ', $tipe)),
        };
    }
}
