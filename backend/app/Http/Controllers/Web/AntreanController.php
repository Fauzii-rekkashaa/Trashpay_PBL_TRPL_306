<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AntreanController extends Controller
{
    // ===== SESUAIKAN DENGAN DATABASE-MU (cek: DESCRIBE antrean_setoran;) =====
    private const T_ANTREAN = 'antrean_setoran';
    private const T_JADWAL  = 'jadwal_penyetoran';
    private const KOL_JADWAL = 'jadwal_id';          // kolom di antrean_setoran yang menunjuk ke jadwal

    // kunci di layar => nilai di kolom antrean_setoran.status
    private const STATUS = [
        'menunggu'   => 'menunggu',
        'dipanggil'  => 'dipanggil',
        'dilayani'   => 'dilayani',
        'selesai'    => 'selesai',
        'dibatalkan' => 'dibatalkan',
    ];
    // =========================================================================

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /antrean */
    public function halaman(): View
    {
        $this->izin();

        return view('petugas.antrean');
    }

    /** GET /antrean/data?tanggal=YYYY-MM-DD&jadwal_id=ID */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'tanggal'   => ['nullable', 'date'],
            'jadwal_id' => ['nullable', 'integer'],
        ]);
        $tanggal = Carbon::parse($v['tanggal'] ?? now())->toDateString();

        $baris = DB::table(self::T_ANTREAN . ' as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->leftJoin(self::T_JADWAL . ' as j', 'j.id', '=', 'a.' . self::KOL_JADWAL)
            ->whereDate('a.waktu_daftar', $tanggal)
            ->when(! empty($v['jadwal_id']), fn ($q) => $q->where('a.' . self::KOL_JADWAL, $v['jadwal_id']))
            ->orderBy('a.id')
            ->get(['a.id', 'a.user_id', 'a.nomor_antrean', 'a.status',
                   'u.name', 'j.jam_mulai', 'j.jam_selesai']);

        $ids = $baris->pluck('user_id')->unique()->all();

        // alamat tersimpan terenkripsi; dibaca lewat model supaya otomatis didekripsi
        $alamat = [];
        foreach (User::whereIn('id', $ids)->get(['id', 'alamat']) as $u) {
            try {
                $alamat[$u->id] = $u->alamat ?: '-';
            } catch (\Throwable $e) {
                $alamat[$u->id] = '-';
            }
        }

        // setoran milik warga yang sama pada tanggal itu (yang terbaru): id + jenis + berat
        $setoran = [];
        $trx = DB::table('transaksi_setoran as t')
            ->join('jenis_sampah as s', 's.id', '=', 't.jenis_id')
            ->whereIn('t.user_id', $ids)
            ->whereDate('t.tanggal', $tanggal)
            ->orderBy('t.id')
            ->get(['t.id', 't.user_id', 's.nama', 't.berat_kg']);
        foreach ($trx as $t) {
            $setoran[$t->user_id] = [
                'id'   => $t->id,
                'teks' => $t->nama . ' (' . number_format((float) $t->berat_kg, 1, ',', '.') . ' kg)',
            ];
        }

        $balik = array_flip(self::STATUS);
        $stat = array_fill_keys(array_keys(self::STATUS), 0);

        $antrean = $baris->map(function ($b) use ($alamat, $setoran, $balik, &$stat) {
            $kunci = $balik[strtolower((string) $b->status)] ?? 'menunggu';
            $stat[$kunci]++;

            return [
                'id'         => $b->id,
                'nomor'      => $this->formatNomor($b->nomor_antrean),
                'nama'       => $b->name,
                'alamat'     => $alamat[$b->user_id] ?? '-',
                'jenis'      => $setoran[$b->user_id]['teks'] ?? '-',
                'setoran_id' => $setoran[$b->user_id]['id'] ?? null,
                'sesi'       => $this->labelSesi($b->jam_mulai, $b->jam_selesai),
                'status'     => $kunci,
            ];
        })->values();

        $jadwal = DB::table(self::T_JADWAL)
            ->orderBy('jam_mulai')
            ->get(['id', 'hari', 'jam_mulai', 'jam_selesai'])
            ->map(fn ($j) => [
                'id'    => $j->id,
                'label' => $this->labelSesi($j->jam_mulai, $j->jam_selesai)
                           . ($j->hari ? ' - ' . $j->hari : ''),
            ])->values();

        return response()->json([
            'tanggal' => $tanggal,
            'antrean' => $antrean,
            'stat'    => $stat,
            'jadwal'  => $jadwal,
        ]);
    }

    /** POST /antrean/{id}/status   { status } */
    public function ubahStatus(Request $request, int $id): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(self::STATUS))],
        ]);

        return DB::transaction(function () use ($id, $v) {
            $a = DB::table(self::T_ANTREAN)->where('id', $id)->lockForUpdate()->first();
            if (! $a) {
                return response()->json(['message' => 'Antrean tidak ditemukan.'], 404);
            }

            if ($v['status'] === 'dipanggil' && $this->adaYangDipanggil($a->waktu_daftar, $id)) {
                return response()->json(['message' => 'Masih ada antrean yang sedang dipanggil. Mulai layani atau ubah statusnya dulu.'], 409);
            }

            $isi = ['status' => self::STATUS[$v['status']]];
            if ($v['status'] === 'dipanggil') {
                $isi['waktu_dipanggil'] = now();
            }
            DB::table(self::T_ANTREAN)->where('id', $id)->update($isi);

            return response()->json(['message' => 'Status diperbarui.']);
        });
    }

    /** POST /antrean/panggil-berikutnya   { tanggal, jadwal_id? } */
    public function panggilBerikutnya(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'tanggal'   => ['nullable', 'date'],
            'jadwal_id' => ['nullable', 'integer'],
        ]);
        $tanggal = Carbon::parse($v['tanggal'] ?? now())->toDateString();

        return DB::transaction(function () use ($v, $tanggal) {
            $sudah = DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', $tanggal)
                ->where('status', self::STATUS['dipanggil'])
                ->lockForUpdate()
                ->exists();
            if ($sudah) {
                return response()->json(['message' => 'Masih ada antrean yang sedang dipanggil. Mulai layani atau ubah statusnya dulu.'], 409);
            }

            $berikut = DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', $tanggal)
                ->where('status', self::STATUS['menunggu'])
                ->when(! empty($v['jadwal_id']), fn ($q) => $q->where(self::KOL_JADWAL, $v['jadwal_id']))
                ->orderBy('waktu_daftar')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $berikut) {
                return response()->json(['message' => 'Tidak ada antrean yang menunggu.'], 404);
            }

            DB::table(self::T_ANTREAN)->where('id', $berikut->id)->update([
                'status'          => self::STATUS['dipanggil'],
                'waktu_dipanggil' => now(),
            ]);

            return response()->json(['message' => 'Antrean ' . $this->formatNomor($berikut->nomor_antrean) . ' dipanggil.']);
        });
    }

    // ---------- bantu ----------

    private function adaYangDipanggil($waktuDaftar, int $kecualiId): bool
    {
        return DB::table(self::T_ANTREAN)
            ->whereDate('waktu_daftar', Carbon::parse($waktuDaftar)->toDateString())
            ->where('status', self::STATUS['dipanggil'])
            ->where('id', '!=', $kecualiId)
            ->exists();
    }

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }

    private function labelSesi($mulai, $selesai): string
    {
        if (! $mulai) {
            return '-';
        }
        $m = substr((string) $mulai, 0, 5);
        $s = $selesai ? substr((string) $selesai, 0, 5) : '';
        $sesi = ((int) substr($m, 0, 2)) < 12 ? 'Pagi' : 'Siang';

        return "Sesi {$sesi} ({$m} - {$s})";
    }
}
