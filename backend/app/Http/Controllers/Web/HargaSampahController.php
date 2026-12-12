<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HargaSampahController extends Controller
{
    private const T_ANTREAN = 'antrean_setoran';

    private function izin(): void
    {
        abort_unless(in_array(Auth::user()?->role, ['petugas', 'pengurus'], true), 403);
    }

    /** GET /harga-sampah */
    public function halaman(): View
    {
        $this->izin();

        try {
            $menunggu = DB::table(self::T_ANTREAN)
                ->whereDate('waktu_daftar', now()->toDateString())
                ->where('status', 'menunggu')
                ->count();
        } catch (\Throwable $e) {
            $menunggu = 0;
        }

        return view('petugas.harga', ['menunggu' => $menunggu]);
    }

    /** GET /harga-sampah/data */
    public function data(): JsonResponse
    {
        $this->izin();

        $adaTanggal = Schema::hasColumn('jenis_sampah', 'updated_at');
        $kolom = ['id', 'nama', 'harga_per_kg'];
        if ($adaTanggal) {
            $kolom[] = 'updated_at';
        }

        $baris = DB::table('jenis_sampah')
            ->orderByDesc('harga_per_kg')
            ->orderBy('nama')
            ->get($kolom)
            ->map(function ($j) use ($adaTanggal) {
                $tgl = ($adaTanggal && $j->updated_at)
                    ? Carbon::parse($j->updated_at)->locale('id')->translatedFormat('d M Y')
                    : '-';

                return [
                    'id'        => $j->id,
                    'nama'      => $j->nama,
                    'kategori'  => $this->kategori((string) $j->nama),
                    'harga'     => (int) round((float) $j->harga_per_kg),
                    'diperbarui' => $tgl,
                ];
            })->values();

        return response()->json(['data' => $baris]);
    }

    /** Kategori ditebak dari nama (tidak ada kolom kategori di database). */
    private function kategori(string $nama): string
    {
        $n = mb_strtolower($nama);

        foreach ([
            'Logam'   => ['aluminium', 'alumunium', 'besi', 'logam', 'kaleng'],
            'Plastik' => ['plastik', 'pet'],
            'Kertas'  => ['kertas', 'kardus', 'hvs', 'koran'],
            'Kaca'    => ['kaca', 'beling'],
        ] as $kategori => $kata) {
            foreach ($kata as $k) {
                if (str_contains($n, $k)) {
                    return $kategori;
                }
            }
        }

        return 'Lainnya';
    }
}
