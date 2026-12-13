<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardPengurusController extends Controller
{
    private const T_ANTREAN = 'antrean_setoran';

    private const AKSI = [
        'selesai_setoran' => 'hijau',
        'tolak_setoran'   => 'merah',
        'periksa_setoran' => 'biru',
        'mulai_periksa'   => 'biru',
        'timbang_setoran' => 'biru',
    ];

    /** GET /dashboard  (petugas dilempar ke /antrean) */
    public function halaman(): View|RedirectResponse
    {
        $role = Auth::user()?->role;

        if ($role === 'petugas') {
            return redirect('/antrean');
        }
        abort_unless($role === 'pengurus', 403);

        return view('pengurus.dashboard', [
            'dari'   => now()->subDays(6)->toDateString(),
            'sampai' => now()->toDateString(),
        ]);
    }

    /** GET /dashboard/data?periode=hari|minggu|bulan|tanggal&dari=&sampai= */
    public function data(Request $request): JsonResponse
    {
        abort_unless(Auth::user()?->role === 'pengurus', 403);

        $v = $request->validate([
            'periode' => ['required', 'in:hari,minggu,bulan,tanggal'],
            'dari'    => ['nullable', 'date'],
            'sampai'  => ['nullable', 'date'],
        ]);

        $hariIni = Carbon::today();

        [$dari, $sampai] = match ($v['periode']) {
            'hari'   => [$hariIni->copy(), $hariIni->copy()],
            'minggu' => [$hariIni->copy()->subDays(6), $hariIni->copy()],
            'bulan'  => [$hariIni->copy()->startOfMonth(), $hariIni->copy()],
            default  => [
                Carbon::parse($v['dari'] ?? $hariIni)->startOfDay(),
                Carbon::parse($v['sampai'] ?? $hariIni)->startOfDay(),
            ],
        };

        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if (abs($dari->diffInDays($sampai)) > 92) {
            return response()->json(['message' => 'Rentang tanggal maksimal 93 hari.'], 422);
        }

        $awal  = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->endOfDay();

        // ---------- kartu ----------
        $jumlahWarga = DB::table('users')->where('role', 'warga')->count();

        $statusSetoran = DB::table('transaksi_setoran')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->selectRaw('status_setoran as s, COUNT(*) as c')
            ->groupBy('status_setoran')
            ->pluck('c', 's');

        $jumlahSetoran = (int) $statusSetoran->sum();

        $total = DB::table('transaksi_setoran')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->where('status_setoran', 'selesai')
            ->selectRaw('COALESCE(SUM(berat_kg),0) as kg, COALESCE(SUM(nilai_rupiah),0) as rp')
            ->first();

        // ---------- antrean ----------
        $antrean = ['total' => 0, 'menunggu' => 0, 'dipanggil' => 0, 'selesai' => 0, 'dibatalkan' => 0];
        try {
            $a = DB::table(self::T_ANTREAN)
                ->whereBetween('waktu_daftar', [$awal, $akhir])
                ->selectRaw('status as s, COUNT(*) as c')
                ->groupBy('status')
                ->pluck('c', 's');

            $antrean = [
                'total'      => (int) $a->sum(),
                'menunggu'   => (int) ($a['menunggu'] ?? 0),
                'dipanggil'  => (int) (($a['dipanggil'] ?? 0) + ($a['dilayani'] ?? 0)),
                'selesai'    => (int) ($a['selesai'] ?? 0),
                'dibatalkan' => (int) ($a['dibatalkan'] ?? 0),
            ];
        } catch (\Throwable $e) {
            // tabel/kolom antrean beda -> biarkan nol
        }

        // ---------- grafik setoran per hari ----------
        $mulaiGrafik = $dari->copy();
        if (abs($dari->diffInDays($sampai)) < 6) {
            $mulaiGrafik = $sampai->copy()->subDays(6);
        }

        $perHari = DB::table('transaksi_setoran')
            ->whereBetween('tanggal', [$mulaiGrafik->copy()->startOfDay(), $akhir])
            ->selectRaw('DATE(tanggal) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $label = [];
        $nilai = [];
        for ($d = $mulaiGrafik->copy(); $d->lte($sampai); $d->addDay()) {
            $nilai[] = (int) ($perHari[$d->toDateString()] ?? 0);
            $label[] = count($nilai) <= 0 ? '' : '';
        }
        $n = count($nilai);
        $i = 0;
        for ($d = $mulaiGrafik->copy(); $d->lte($sampai); $d->addDay()) {
            $label[$i++] = $n <= 7
                ? $d->copy()->locale('id')->translatedFormat('D')
                : $d->format('d/m');
        }

        // ---------- rincian per jenis (dari hasil penimbangan) ----------
        $selesai = DB::table('transaksi_setoran')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->where('status_setoran', 'selesai')
            ->limit(5000)
            ->get(['id', 'jenis_id', 'berat_kg', 'nilai_rupiah']);

        $log = DB::table('audit_log')
            ->where('object_type', 'transaksi_setoran')
            ->where('action', 'timbang_setoran')
            ->whereIn('object_id', $selesai->pluck('id')->map(fn ($x) => (string) $x))
            ->orderBy('id')
            ->pluck('detail', 'object_id');

        $agg = [];
        foreach ($selesai as $r) {
            $detail = (string) ($log[(string) $r->id] ?? '');
            $baris = [];

            if (str_starts_with($detail, 'items=')) {
                foreach (explode(';', substr($detail, 6)) as $bagian) {
                    $p = explode(':', $bagian);
                    if (count($p) >= 3) {
                        $baris[] = ['j' => (int) $p[0], 'kg' => (float) $p[1], 'rp' => (int) round((float) $p[1] * (float) $p[2])];
                    }
                }
            }
            if (! $baris) {
                $baris[] = ['j' => (int) $r->jenis_id, 'kg' => (float) $r->berat_kg, 'rp' => (int) round((float) $r->nilai_rupiah)];
            }

            foreach ($baris as $b) {
                $agg[$b['j']] ??= ['setoran' => 0, 'kg' => 0.0, 'rp' => 0];
                $agg[$b['j']]['setoran']++;
                $agg[$b['j']]['kg'] += $b['kg'];
                $agg[$b['j']]['rp'] += $b['rp'];
            }
        }

        $namaJenis = DB::table('jenis_sampah')->whereIn('id', array_keys($agg))->pluck('nama', 'id');
        $jenis = [];
        foreach ($agg as $id => $x) {
            $jenis[] = [
                'nama'    => $namaJenis[$id] ?? ('Jenis #' . $id),
                'setoran' => $x['setoran'],
                'kg'      => round($x['kg'], 2),
                'rp'      => $x['rp'],
            ];
        }

        $beratPerJenis = collect($jenis)->sortByDesc('kg')->take(5)->values();
        $rekap         = collect($jenis)->sortByDesc('rp')->take(5)->values();

        // ---------- aktivitas terbaru ----------
        $log5 = DB::table('audit_log')
            ->whereIn('action', array_keys(self::AKSI))
            ->orderByDesc('id')
            ->limit(5)
            ->get(['user_id', 'action', 'object_id', 'created_at']);

        $info = DB::table('transaksi_setoran as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->whereIn('t.id', $log5->pluck('object_id')->map(fn ($x) => (int) $x))
            ->get(['t.id', 't.nilai_rupiah', 't.tanggal', 'u.name'])
            ->keyBy('id');

        $pelaku = DB::table('users')
            ->whereIn('id', $log5->pluck('user_id')->filter())
            ->get(['id', 'name', 'role'])
            ->keyBy('id');

        $aktivitas = $log5->map(function ($l) use ($info, $pelaku) {
            $s     = $info[(int) $l->object_id] ?? null;
            $nama  = e($s->name ?? '-');
            $tgl   = $s ? Carbon::parse($s->tanggal)->format('Ymd') : '00000000';
            $nomor = str_pad((string) (int) $l->object_id, 3, '0', STR_PAD_LEFT);
            $str   = '<b>STR-' . $tgl . '-' . $nomor . '</b>';
            $trx   = '<b>TRX-' . $tgl . '-' . $nomor . '</b>';
            $rp    = $s ? 'Rp ' . number_format((float) $s->nilai_rupiah, 0, ',', '.') : '';

            $html = match ($l->action) {
                'selesai_setoran' => 'Transaksi ' . $trx . ' selesai (' . $nama . ($rp ? ', ' . $rp : '') . ').',
                'tolak_setoran'   => 'Setoran ' . $str . ' milik ' . $nama . ' ditolak.',
                'periksa_setoran' => 'Setoran ' . $str . ' milik ' . $nama . ' lolos pemeriksaan.',
                'mulai_periksa'   => 'Pemeriksaan setoran ' . $str . ' milik ' . $nama . ' dimulai.',
                default           => 'Hasil penimbangan setoran ' . $str . ' milik ' . $nama . ' disimpan.',
            };

            $p = $pelaku[$l->user_id] ?? null;
            $peran = $p ? (($p->role === 'pengurus' ? 'Pengurus' : 'Petugas') . ': ' . $p->name) : 'Sistem';

            $w = Carbon::parse($l->created_at);
            $waktu = ($w->isToday() ? '' : $w->copy()->locale('id')->translatedFormat('d M') . ', ') . $w->format('H:i') . ' WIB';

            return [
                'html'  => $html,
                'meta'  => $waktu . ' • ' . $peran,
                'warna' => self::AKSI[$l->action] ?? 'biru',
            ];
        })->values();

        // ---------- verifikasi akun ----------
        try {
            $menungguVerifikasi = DB::table('users')->where('role', 'warga')->where('status_akun', 'menunggu_verifikasi')->count();
        } catch (\Throwable $e) {
            $menungguVerifikasi = 0;
        }

        return response()->json([
            'periode'  => $this->labelPeriode($dari, $sampai),
            'kartu'    => [
                'warga'     => $jumlahWarga,
                'antrean'   => $antrean['total'],
                'setoran'   => $jumlahSetoran,
                'transaksi' => (int) ($statusSetoran['selesai'] ?? 0),
                'berat'     => round((float) $total->kg, 2),
                'nilai'     => (int) round((float) $total->rp),
            ],
            'grafik'   => [
                'label' => $label,
                'nilai' => $nilai,
                'rata'  => $n ? round(array_sum($nilai) / $n, 1) : 0,
                'hari'  => $n,
            ],
            'berat_per_jenis'  => $beratPerJenis,
            'status_setoran'   => [
                'selesai'  => (int) ($statusSetoran['selesai'] ?? 0),
                'menunggu' => (int) (($statusSetoran['diajukan'] ?? 0) + ($statusSetoran['diperiksa'] ?? 0)),
                'ditolak'  => (int) ($statusSetoran['ditolak'] ?? 0),
            ],
            'status_antrean'   => $antrean,
            'rekap'            => $rekap,
            'aktivitas'        => $aktivitas,
            'menunggu_verifikasi' => $menungguVerifikasi,
        ]);
    }

    private function labelPeriode(Carbon $dari, Carbon $sampai): string
    {
        $d = $dari->copy()->locale('id');
        $s = $sampai->copy()->locale('id');

        if ($d->isSameDay($s)) {
            return $s->translatedFormat('d M Y');
        }
        if ($d->format('Ym') === $s->format('Ym')) {
            return $d->format('d') . ' – ' . $s->translatedFormat('d M Y');
        }

        return $d->translatedFormat('d M Y') . ' – ' . $s->translatedFormat('d M Y');
    }
}
