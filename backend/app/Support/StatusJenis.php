<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class StatusJenis
{
    public const KATEGORI = ['Plastik', 'Kertas', 'Logam', 'Kaca', 'Lainnya'];

    /** [jenis_id => true (diterima) | false (tidak diterima)]; yang tidak ada dianggap diterima. */
    public static function peta(): array
    {
        $baris = DB::table('audit_log')
            ->where('object_type', 'jenis_sampah')
            ->where('action', 'status_jenis')
            ->orderBy('id')
            ->get(['object_id', 'detail']);

        $peta = [];
        foreach ($baris as $b) {
            $peta[(int) $b->object_id] = $b->detail === 'diterima=1';
        }

        return $peta;
    }

    /** Daftar id jenis yang tidak diterima. */
    public static function tidakDiterima(): array
    {
        return array_keys(array_filter(self::peta(), fn ($ok) => ! $ok));
    }

    /** [jenis_id => kategori] yang dipilih pengurus lewat form. */
    public static function kategoriPeta(): array
    {
        $baris = DB::table('audit_log')
            ->where('object_type', 'jenis_sampah')
            ->where('action', 'kategori_jenis')
            ->orderBy('id')
            ->get(['object_id', 'detail']);

        $peta = [];
        foreach ($baris as $b) {
            $k = str_starts_with((string) $b->detail, 'kategori=') ? substr($b->detail, 9) : '';
            if (in_array($k, self::KATEGORI, true)) {
                $peta[(int) $b->object_id] = $k;
            }
        }

        return $peta;
    }

    /** Kategori ditebak dari nama (dipakai kalau belum ada pilihan tersimpan). */
    public static function kategori(string $nama): string
    {
        $n = mb_strtolower($nama);

        foreach ([
            'Logam'   => ['aluminium', 'alumunium', 'besi', 'logam', 'kaleng'],
            'Plastik' => ['plastik'],
            'Kertas'  => ['kertas', 'kardus', 'hvs', 'koran'],
            'Kaca'    => ['kaca', 'beling'],
        ] as $kategori => $kata) {
            foreach ($kata as $k) {
                if (str_contains($n, $k)) {
                    return $kategori;
                }
            }
        }

        return preg_match('/\bpet\b/u', $n) ? 'Plastik' : 'Lainnya';
    }
}
