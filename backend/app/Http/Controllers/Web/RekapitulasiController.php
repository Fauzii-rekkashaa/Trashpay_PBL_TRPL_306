<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\StatusJenis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::user()?->role === 'pengurus', 403);
    }

    private function rp($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    private function kg($n): string
    {
        return number_format((float) $n, 1, ',', '.') . ' kg';
    }

    private function formatNomor($n): string
    {
        return is_numeric($n)
            ? 'A-' . str_pad((string) (int) $n, 3, '0', STR_PAD_LEFT)
            : (string) $n;
    }

    private function tanggal($t): string
    {
        return $t ? Carbon::parse($t)->locale('id')->translatedFormat('d M Y') : '-';
    }

    /** GET /rekapitulasi */
    public function halaman(): View
    {
        $this->izin();

        $menunggu = DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();

        return view('pengurus.rekapitulasi', ['menunggu' => $menunggu]);
    }

    /** GET /rekapitulasi/data?tab=&dari=&sampai= */
    public function data(Request $request): JsonResponse
    {
        $this->izin();

        $v = $request->validate([
            'tab'    => ['required', 'in:warga,antrean,setoran,penimbangan,transaksi'],
            'dari'   => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], [
            'dari.required'          => 'Tanggal "Dari" wajib diisi.',
            'sampai.required'        => 'Tanggal "Sampai" wajib diisi.',
            'dari.date_format'       => 'Tanggal "Dari" tidak valid.',
            'sampai.date_format'     => 'Tanggal "Sampai" tidak valid.',
            'sampai.after_or_equal'  => 'Tanggal "Sampai" tidak boleh sebelum "Dari".',
        ]);

        $dari   = Carbon::createFromFormat('Y-m-d', $v['dari'])->startOfDay();
        $sampai = Carbon::createFromFormat('Y-m-d', $v['sampai'])->endOfDay();

        if ($dari->diffInDays($sampai) > 366) {
            return response()->json(['message' => 'Rentang tanggal maksimal 1 tahun.'], 422);
        }

        $selesai = $this->ambilSelesai($dari, $sampai);
        $item    = $this->ambilItem($selesai);

        $hasil = match ($v['tab']) {
            'warga'       => $this->tabWarga($selesai),
            'antrean'     => $this->tabAntrean($dari, $sampai),
            'setoran'     => $this->tabSetoran($dari, $sampai),
            'penimbangan' => $this->tabPenimbangan($selesai, $item),
            'transaksi'   => $this->tabTransaksi($selesai),
        };

        $hasil['jenis']   = $this->rekapJenis($item);
        $hasil['periode'] = $this->labelPeriode($dari, $sampai);

        return response()->json($hasil);
    }

    // ---------- tab ----------

    private function tabWarga(Collection $selesai): array
    {
        $label = ['aktif' => 'Aktif', 'menunggu_verifikasi' => 'Menunggu', 'ditolak' => 'Nonaktif'];

        $baris = $selesai->groupBy('user_id')->map(function ($g) use ($label) {
            $p = $g->first();

            return [
                'nama'   => $p->warga,
                'hp'     => $p->no_hp ?: '-',
                'jumlah' => $g->count(),
                'berat'  => round((float) $g->sum('berat_kg'), 2),
                'nilai'  => (int) round((float) $g->sum('nilai_rupiah')),
                'status' => $label[$p->status_akun] ?? ucfirst((string) $p->status_akun),
            ];
        })->sortByDesc('nilai')->values();

        return [
            'kartu' => [
                ['label' => 'Total Data', 'nilai' => $baris->count() . ' Warga'],
                ['label' => 'Total Berat', 'nilai' => $this->kg($selesai->sum('berat_kg'))],
                ['label' => 'Total Nilai', 'nilai' => $this->rp($selesai->sum('nilai_rupiah')), 'hijau' => true],
            ],
            'kolom' => [
                ['k' => 'nama', 't' => 'Nama Warga', 'f' => 'tebal'],
                ['k' => 'hp', 't' => 'No. HP', 'f' => 'teks'],
                ['k' => 'jumlah', 't' => 'Jumlah Setoran', 'f' => 'angka', 'a' => 'kanan'],
                ['k' => 'berat', 't' => 'Total Berat (kg)', 'f' => 'kg', 'a' => 'kanan'],
                ['k' => 'nilai', 't' => 'Total Nilai (Rp)', 'f' => 'rp', 'a' => 'kanan'],
                ['k' => 'status', 't' => 'Status', 'f' => 'status'],
            ],
            'baris' => $baris,
            'satuan' => 'data',
        ];
    }

    private function tabAntrean(Carbon $dari, Carbon $sampai): array
    {
        $rows = DB::table('antrean_setoran as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->leftJoin('jadwal_penyetoran as j', 'j.id', '=', 'a.jadwal_id')
            ->whereBetween('a.waktu_daftar', [$dari, $sampai])
            ->orderByDesc('a.waktu_daftar')
            ->orderByDesc('a.id')
            ->get(['a.nomor_antrean', 'a.status', 'a.waktu_daftar', 'u.name', 'j.jam_mulai', 'j.jam_selesai']);

        $menunggu = $rows->where('status', 'menunggu')->count();

        $baris = $rows->map(fn ($r) => [
            'nomor'   => $this->formatNomor($r->nomor_antrean),
            'nama'    => $r->name,
            'tanggal' => $this->tanggal($r->waktu_daftar),
            'jam'     => $r->jam_mulai ? substr($r->jam_mulai, 0, 5) . ' – ' . substr((string) $r->jam_selesai, 0, 5) : '-',
            'status'  => ucfirst((string) $r->status),
        ])->values();

        return [
            'kartu' => [
                ['label' => 'Total Data', 'nilai' => $rows->count() . ' Antrean'],
                ['label' => 'Menunggu', 'nilai' => (string) $menunggu],
                ['label' => 'Sudah Diproses', 'nilai' => (string) ($rows->count() - $menunggu)],
            ],
            'kolom' => [
                ['k' => 'nomor', 't' => 'No. Antrean', 'f' => 'tebal'],
                ['k' => 'nama', 't' => 'Nama Warga', 'f' => 'teks'],
                ['k' => 'tanggal', 't' => 'Tanggal', 'f' => 'teks'],
                ['k' => 'jam', 't' => 'Jam', 'f' => 'teks'],
                ['k' => 'status', 't' => 'Status', 'f' => 'status'],
            ],
            'baris' => $baris,
            'satuan' => 'data',
        ];
    }

    private function tabSetoran(Carbon $dari, Carbon $sampai): array
    {
        $rows = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->whereBetween('t.tanggal', [$dari, $sampai])
            ->orderByDesc('t.tanggal')
            ->orderByDesc('t.id')
            ->get(['t.id', 't.berat_kg', 't.nilai_rupiah', 't.status_setoran', 't.tanggal', 'u.name']);

        $baris = $rows->map(fn ($r) => [
            'kode'    => 'STR-' . Carbon::parse($r->tanggal)->format('Ymd') . '-' . str_pad((string) $r->id, 3, '0', STR_PAD_LEFT),
            'nama'    => $r->name,
            'tanggal' => $this->tanggal($r->tanggal),
            'berat'   => round((float) $r->berat_kg, 2),
            'nilai'   => (int) round((float) $r->nilai_rupiah),
            'status'  => ucfirst((string) $r->status_setoran),
        ])->values();

        return [
            'kartu' => [
                ['label' => 'Total Data', 'nilai' => $rows->count() . ' Setoran'],
                ['label' => 'Selesai', 'nilai' => (string) $rows->where('status_setoran', 'selesai')->count()],
                ['label' => 'Ditolak', 'nilai' => (string) $rows->where('status_setoran', 'ditolak')->count()],
            ],
            'kolom' => [
                ['k' => 'kode', 't' => 'Kode Setoran', 'f' => 'tebal'],
                ['k' => 'nama', 't' => 'Nama Warga', 'f' => 'teks'],
                ['k' => 'tanggal', 't' => 'Tanggal', 'f' => 'teks'],
                ['k' => 'berat', 't' => 'Berat (kg)', 'f' => 'kg', 'a' => 'kanan'],
                ['k' => 'nilai', 't' => 'Nilai (Rp)', 'f' => 'rp', 'a' => 'kanan'],
                ['k' => 'status', 't' => 'Status', 'f' => 'status'],
            ],
            'baris' => $baris,
            'satuan' => 'data',
        ];
    }

    private function tabPenimbangan(Collection $selesai, array $item): array
    {
        $nama = DB::table('jenis_sampah')->pluck('nama', 'id');

        $baris = $selesai->map(function ($t) use ($item, $nama) {
            $jenis = collect($item[$t->id] ?? [])
                ->map(fn ($i) => $nama[$i['jenis_id']] ?? ('Jenis #' . $i['jenis_id']))
                ->unique()->implode(', ');

            return [
                'kode'    => 'STR-' . Carbon::parse($t->tanggal)->format('Ymd') . '-' . str_pad((string) $t->id, 3, '0', STR_PAD_LEFT),
                'nama'    => $t->warga,
                'petugas' => $t->petugas ?: '-',
                'jenis'   => $jenis ?: '-',
                'berat'   => round((float) $t->berat_kg, 2),
            ];
        })->values();

        return [
            'kartu' => [
                ['label' => 'Total Data', 'nilai' => $selesai->count() . ' Penimbangan'],
                ['label' => 'Total Berat', 'nilai' => $this->kg($selesai->sum('berat_kg'))],
                ['label' => 'Total Nilai', 'nilai' => $this->rp($selesai->sum('nilai_rupiah')), 'hijau' => true],
            ],
            'kolom' => [
                ['k' => 'kode', 't' => 'Kode Setoran', 'f' => 'tebal'],
                ['k' => 'nama', 't' => 'Nama Warga', 'f' => 'teks'],
                ['k' => 'petugas', 't' => 'Petugas', 'f' => 'teks'],
                ['k' => 'jenis', 't' => 'Jenis Sampah', 'f' => 'teks'],
                ['k' => 'berat', 't' => 'Total Berat (kg)', 'f' => 'kg', 'a' => 'kanan'],
            ],
            'baris' => $baris,
            'satuan' => 'data',
        ];
    }

    private function tabTransaksi(Collection $selesai): array
    {
        $baris = $selesai->map(fn ($t) => [
            'tanggal' => $this->tanggal($t->tanggal),
            'nama'    => $t->warga,
            'petugas' => $t->petugas ?: '-',
            'berat'   => round((float) $t->berat_kg, 2),
            'nilai'   => (int) round((float) $t->nilai_rupiah),
        ])->values();

        return [
            'kartu' => [
                ['label' => 'Total Data', 'nilai' => $selesai->count() . ' Transaksi'],
                ['label' => 'Total Berat', 'nilai' => $this->kg($selesai->sum('berat_kg'))],
                ['label' => 'Total Nilai', 'nilai' => $this->rp($selesai->sum('nilai_rupiah')), 'hijau' => true],
            ],
            'kolom' => [
                ['k' => 'tanggal', 't' => 'Tanggal', 'f' => 'teks'],
                ['k' => 'nama', 't' => 'Nama Warga', 'f' => 'tebal'],
                ['k' => 'petugas', 't' => 'Petugas', 'f' => 'teks'],
                ['k' => 'berat', 't' => 'Total Berat (kg)', 'f' => 'kg', 'a' => 'kanan'],
                ['k' => 'nilai', 't' => 'Nilai Dikreditkan (Rp)', 'f' => 'rp', 'a' => 'kanan'],
            ],
            'baris' => $baris,
            'satuan' => 'data',
        ];
    }

    // ---------- data dasar ----------

    /** Setoran berstatus selesai pada periode. */
    private function ambilSelesai(Carbon $dari, Carbon $sampai): Collection
    {
        return DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('users as p', 'p.id', '=', 't.petugas_id')
            ->where('t.status_setoran', 'selesai')
            ->whereBetween('t.tanggal', [$dari, $sampai])
            ->orderByDesc('t.tanggal')
            ->orderByDesc('t.id')
            ->get([
                't.id', 't.user_id', 't.jenis_id', 't.berat_kg', 't.nilai_rupiah', 't.tanggal',
                'u.name as warga', 'u.no_hp', 'u.status_akun', 'p.name as petugas',
            ]);
    }

    /**
     * Rincian jenis per setoran selesai: [id => [['jenis_id','berat','nilai'], ...]].
     * Dari penimbangan terakhir di audit_log; kalau tidak ada, pakai jenis utama setoran.
     */
    private function ambilItem(Collection $selesai): array
    {
        $detail = [];
        foreach (array_chunk($selesai->pluck('id')->map(fn ($x) => (string) $x)->all(), 500) as $potong) {
            $baris = DB::table('audit_log')
                ->where('object_type', 'transaksi_setoran')
                ->where('action', 'timbang_setoran')
                ->whereIn('object_id', $potong)
                ->orderBy('id')
                ->get(['object_id', 'detail']);

            foreach ($baris as $b) {
                $detail[(int) $b->object_id] = (string) $b->detail;
            }
        }

        $hasil = [];
        foreach ($selesai as $t) {
            $daftar = [];
            $d = $detail[$t->id] ?? '';

            if (str_starts_with($d, 'items=')) {
                foreach (explode(';', substr($d, 6)) as $bagian) {
                    $p = explode(':', $bagian);
                    if (count($p) >= 3) {
                        $berat = (float) $p[1];
                        $daftar[] = [
                            'jenis_id' => (int) $p[0],
                            'berat'    => $berat,
                            'nilai'    => (int) round($berat * (float) $p[2]),
                        ];
                    }
                }
            }

            if (! $daftar) {
                $daftar[] = [
                    'jenis_id' => (int) $t->jenis_id,
                    'berat'    => (float) $t->berat_kg,
                    'nilai'    => (int) round((float) $t->nilai_rupiah),
                ];
            }

            $hasil[$t->id] = $daftar;
        }

        return $hasil;
    }

    private function rekapJenis(array $item): array
    {
        $agg = [];
        foreach ($item as $setoranId => $daftar) {
            foreach ($daftar as $i) {
                $j = $i['jenis_id'];
                $agg[$j] ??= ['setoran' => [], 'berat' => 0.0, 'nilai' => 0];
                $agg[$j]['setoran'][$setoranId] = true;
                $agg[$j]['berat'] += $i['berat'];
                $agg[$j]['nilai'] += $i['nilai'];
            }
        }

        if (! $agg) {
            return [];
        }

        $nama     = DB::table('jenis_sampah')->whereIn('id', array_keys($agg))->pluck('nama', 'id');
        $kategori = StatusJenis::kategoriPeta();
        $total    = array_sum(array_column($agg, 'nilai'));

        $baris = [];
        foreach ($agg as $id => $a) {
            $n = $nama[$id] ?? ('Jenis #' . $id);
            $baris[] = [
                'nama'       => $n,
                'kategori'   => $kategori[$id] ?? StatusJenis::kategori((string) $n),
                'jumlah'     => count($a['setoran']),
                'berat'      => round($a['berat'], 2),
                'nilai'      => (int) $a['nilai'],
                'kontribusi' => $total > 0 ? round($a['nilai'] / $total * 100, 1) : 0,
            ];
        }

        usort($baris, fn ($x, $y) => $y['nilai'] <=> $x['nilai']);

        return $baris;
    }

    private function labelPeriode(Carbon $dari, Carbon $sampai): string
    {
        $d = $dari->copy()->locale('id');
        $s = $sampai->copy()->locale('id');

        if ($d->isSameDay($s)) {
            return 'Periode ' . $d->translatedFormat('d M Y');
        }
        if ($d->format('Y-m') === $s->format('Y-m')) {
            return 'Periode ' . $d->format('d') . ' – ' . $s->translatedFormat('d M Y');
        }

        return 'Periode ' . $d->translatedFormat('d M Y') . ' – ' . $s->translatedFormat('d M Y');
    }
}
