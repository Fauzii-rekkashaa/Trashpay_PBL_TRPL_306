<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aturan jadwal untuk API warga. Sama dengan yang dipakai halaman Pengurus
 * (tanggal, status aktif, dan kuota disimpan lewat audit_log).
 */
class JadwalAturan
{
    public const BATAL = ['batal', 'dibatalkan', 'ditolak'];

    /** Warga boleh mengambil antrean maksimal sekian hari ke depan. */
    public const MAKS_HARI = 14;

    private const HARI = [
        'minggu' => 0, 'senin' => 1, 'selasa' => 2, 'rabu' => 3,
        'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6,
    ];

    private static function petaTanggal(): array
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

    private static function petaAktif(): array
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

    private static function tanggalEfektif(object $j, array $petaTanggal): Carbon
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

    /** Semua jadwal beserta tanggal, status aktif, dan jumlah antrean terisi. */
    public static function semua(): array
    {
        $pt = self::petaTanggal();
        $pa = self::petaAktif();

        $terisi = [];
        $baris = DB::table('antrean_setoran')
            ->whereNotIn('status', self::BATAL)
            ->selectRaw('jadwal_id, DATE(waktu_daftar) as tgl, COUNT(*) as jml')
            ->groupBy('jadwal_id', DB::raw('DATE(waktu_daftar)'))
            ->get();

        foreach ($baris as $b) {
            $terisi[$b->jadwal_id . '|' . $b->tgl] = (int) $b->jml;
        }

        return DB::table('jadwal_penyetoran')->get()->map(function ($j) use ($pt, $pa, $terisi) {
            $tgl   = self::tanggalEfektif($j, $pt);
            $t     = $terisi[$j->id . '|' . $tgl->toDateString()] ?? 0;
            $kuota = (int) $j->kuota;

            return [
                'id'      => (int) $j->id,
                'tanggal' => $tgl->toDateString(),
                'label'   => $tgl->copy()->locale('id')->translatedFormat('l, d M Y'),
                'lokasi'  => $j->lokasi,
                'mulai'   => substr((string) $j->jam_mulai, 0, 5),
                'selesai' => substr((string) $j->jam_selesai, 0, 5),
                'kuota'   => $kuota,
                'terisi'  => $t,
                'sisa'    => max(0, $kuota - $t),
                'aktif'   => $pa[(int) $j->id] ?? true,
            ];
        })->all();
    }

    /** Alasan jadwal tidak bisa didaftar; null jika bisa. */
    public static function alasanTutup(array $r): ?string
    {
        $hariIni = now()->toDateString();

        if (! $r['aktif']) {
            return 'Jadwal ini sedang tidak aktif.';
        }
        if ($r['tanggal'] < $hariIni) {
            return 'Jadwal ini sudah lewat.';
        }
        if ($r['tanggal'] > now()->addDays(self::MAKS_HARI)->toDateString()) {
            return 'Jadwal ini belum dibuka (maksimal ' . self::MAKS_HARI . ' hari ke depan).';
        }
        if ($r['tanggal'] === $hariIni && now()->format('H:i') > $r['selesai']) {
            return 'Jadwal hari ini sudah selesai.';
        }
        if ($r['sisa'] <= 0) {
            return 'Kuota antrean sudah penuh.';
        }

        return null;
    }
}
