<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JadwalKuotaController extends Controller
{
    private const LOKASI = 'Pos Bank Sampah Plamo Garden';
    private const HARI   = [
        'minggu' => 0, 'senin' => 1, 'selasa' => 2, 'rabu' => 3,
        'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6,
    ];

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
            'object_type' => 'jadwal_penyetoran',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** [jadwal_id => 'Y-m-d'] dari catatan audit (yang terbaru menang). */
    private function petaTanggal(): array
    {
        $peta = [];
        $baris = DB::table('audit_log')
            ->where('object_type', 'jadwal_penyetoran')
            ->where('action', 'tanggal_jadwal')
            ->orderBy('id')
            ->get(['object_id', 'detail']);

        foreach ($baris as $b) {
            if (str_starts_with((string) $b->detail, 'tanggal=')) {
                $peta[(int) $b->object_id] = substr($b->detail, 8);
            }
        }

        return $peta;
    }

    /** [jadwal_id => true (aktif) | false (nonaktif)]; yang tidak ada dianggap aktif. */
    private function petaAktif(): array
    {
        $peta = [];
        $baris = DB::table('audit_log')
            ->where('object_type', 'jadwal_penyetoran')
            ->where('action', 'status_jadwal')
            ->orderBy('id')
            ->get(['object_id', 'detail']);

        foreach ($baris as $b) {
            $peta[(int) $b->object_id] = $b->detail === 'aktif=1';
        }

        return $peta;
    }

    /** Tanggal tersimpan, atau kalau belum ada: hari yang sama terdekat (hari ini kalau cocok). */
    private function tanggalEfektif(object $j, array $petaTanggal): Carbon
    {
        if (isset($petaTanggal[(int) $j->id])) {
            try {
                return Carbon::createFromFormat('Y-m-d', $petaTanggal[(int) $j->id])->startOfDay();
            } catch (\Throwable $e) {
                // jatuh ke perhitungan di bawah
            }
        }

        $hari = mb_strtolower(trim((string) $j->hari));
        $hariIni = Carbon::today();

        if (! array_key_exists($hari, self::HARI)) {
            return $hariIni;
        }

        $dow = self::HARI[$hari];

        return $hariIni->dayOfWeek === $dow ? $hariIni : $hariIni->copy()->next($dow);
    }

    /** Jumlah antrean per [jadwal_id|tanggal]. */
    private function hitungTerisi(): array
    {
        $baris = DB::table('antrean_setoran')
            ->whereNotIn('status', ['batal', 'dibatalkan', 'ditolak'])
            ->selectRaw('jadwal_id, DATE(waktu_daftar) as tgl, COUNT(*) as jml')
            ->groupBy('jadwal_id', DB::raw('DATE(waktu_daftar)'))
            ->get();

        $peta = [];
        foreach ($baris as $b) {
            $peta[$b->jadwal_id . '|' . $b->tgl] = (int) $b->jml;
        }

        return $peta;
    }

    private function jam(?string $t): string
    {
        return substr((string) $t, 0, 5);
    }

    /** Susun satu baris untuk tampilan. */
    private function susun(object $j, array $pt, array $pa, array $terisiPeta): array
    {
        $tgl    = $this->tanggalEfektif($j, $pt);
        $terisi = $terisiPeta[$j->id . '|' . $tgl->toDateString()] ?? 0;
        $kuota  = (int) $j->kuota;
        $aktif  = $pa[(int) $j->id] ?? true;

        $status = ! $aktif ? 'nonaktif' : ($terisi >= $kuota ? 'penuh' : 'aktif');

        return [
            'id'      => (int) $j->id,
            'tanggal' => $tgl->toDateString(),
            'label'   => $tgl->copy()->locale('id')->translatedFormat('l, d M Y'),
            'mulai'   => $this->jam($j->jam_mulai),
            'selesai' => $this->jam($j->jam_selesai),
            'kuota'   => $kuota,
            'terisi'  => $terisi,
            'sisa'    => max(0, $kuota - $terisi),
            'persen'  => $kuota > 0 ? min(100, (int) round($terisi / $kuota * 100)) : 0,
            'status'  => $status,
        ];
    }

    /** GET /jadwal-kuota */
    public function halaman(): View
    {
        $this->izin();

        $menunggu = DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();

        return view('pengurus.jadwal', ['menunggu' => $menunggu]);
    }

    /** GET /jadwal-kuota/data */
    public function data(): JsonResponse
    {
        $this->izin();

        $pt = $this->petaTanggal();
        $pa = $this->petaAktif();
        $terisi = $this->hitungTerisi();

        $data = DB::table('jadwal_penyetoran')->get()
            ->map(fn ($j) => $this->susun($j, $pt, $pa, $terisi))
            ->sortBy([['tanggal', 'asc'], ['mulai', 'asc']])
            ->values();

        return response()->json(['data' => $data]);
    }

    /** POST /jadwal-kuota */
    public function simpan(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'tanggal'     => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam_mulai'   => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'kuota'       => ['required', 'integer', 'min:1', 'max:1000'],
        ], $this->pesan());

        if ($v['jam_selesai'] <= $v['jam_mulai']) {
            return $this->galat('jam_selesai', 'Jam selesai harus setelah jam mulai');
        }

        $tgl = Carbon::createFromFormat('Y-m-d', $v['tanggal'])->startOfDay();
        $pt  = $this->petaTanggal();

        $kembar = DB::table('jadwal_penyetoran')
            ->where('jam_mulai', $v['jam_mulai'] . ':00')
            ->get()
            ->contains(fn ($j) => $this->tanggalEfektif($j, $pt)->isSameDay($tgl));

        if ($kembar) {
            return $this->galat('jam_mulai', 'Sudah ada jadwal pada tanggal dan jam mulai yang sama');
        }

        $lokasi = DB::table('jadwal_penyetoran')->orderBy('id')->value('lokasi') ?: self::LOKASI;
        $hari   = ucfirst($tgl->copy()->locale('id')->translatedFormat('l'));

        $id = (int) DB::table('jadwal_penyetoran')->insertGetId([
            'lokasi'      => $lokasi,
            'hari'        => $hari,
            'jam_mulai'   => $v['jam_mulai'] . ':00',
            'jam_selesai' => $v['jam_selesai'] . ':00',
            'kuota'       => (int) $v['kuota'],
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $this->catat($request, 'tambah_jadwal', $id, 'kuota=' . (int) $v['kuota']);
        $this->catat($request, 'tanggal_jadwal', $id, 'tanggal=' . $v['tanggal']);

        return response()->json(['message' => 'Jadwal ditambahkan.'], 201);
    }

    /** POST /jadwal-kuota/{id}/kuota */
    public function ubahKuota(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'kuota' => ['required', 'integer', 'min:1', 'max:1000'],
        ], $this->pesan());

        return DB::transaction(function () use ($request, $id, $v) {
            $j = DB::table('jadwal_penyetoran')->where('id', $id)->lockForUpdate()->first();
            if (! $j) {
                return response()->json(['message' => 'Jadwal tidak ditemukan.'], 404);
            }

            $baris = $this->susun($j, $this->petaTanggal(), $this->petaAktif(), $this->hitungTerisi());

            if ((int) $v['kuota'] < $baris['terisi']) {
                return $this->galat('kuota', 'Kuota tidak boleh kurang dari yang sudah terisi (' . $baris['terisi'] . ')');
            }

            DB::table('jadwal_penyetoran')->where('id', $id)->update([
                'kuota'      => (int) $v['kuota'],
                'updated_at' => now(),
            ]);

            $this->catat($request, 'ubah_kuota_jadwal', $id, 'kuota=' . (int) $j->kuota . '>' . (int) $v['kuota']);

            return response()->json(['message' => 'Kuota disimpan.']);
        });
    }

    /** POST /jadwal-kuota/{id}/status   { aksi: nonaktifkan | aktifkan } */
    public function status(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate(['aksi' => ['required', 'in:nonaktifkan,aktifkan']]);

        if (! DB::table('jadwal_penyetoran')->where('id', $id)->exists()) {
            return response()->json(['message' => 'Jadwal tidak ditemukan.'], 404);
        }

        $aktif = $v['aksi'] === 'aktifkan';
        $this->catat($request, 'status_jadwal', $id, 'aktif=' . ($aktif ? '1' : '0'));

        return response()->json(['message' => $aktif ? 'Jadwal diaktifkan.' : 'Jadwal dinonaktifkan.']);
    }

    private function galat(string $kolom, string $pesan): JsonResponse
    {
        return response()->json(['message' => $pesan, 'errors' => [$kolom => [$pesan]]], 422);
    }

    private function pesan(): array
    {
        return [
            'tanggal.required'            => 'Tanggal wajib diisi',
            'tanggal.date_format'         => 'Tanggal tidak valid',
            'tanggal.after_or_equal'      => 'Tanggal tidak boleh sebelum hari ini',
            'jam_mulai.required'          => 'Jam mulai wajib diisi',
            'jam_mulai.date_format'       => 'Jam mulai tidak valid',
            'jam_selesai.required'        => 'Jam selesai wajib diisi',
            'jam_selesai.date_format'     => 'Jam selesai tidak valid',
            'kuota.required'              => 'Kuota wajib diisi',
            'kuota.integer'               => 'Kuota harus berupa angka bulat',
            'kuota.min'                   => 'Kuota harus lebih dari 0',
            'kuota.max'                   => 'Kuota terlalu besar',
        ];
    }
}
