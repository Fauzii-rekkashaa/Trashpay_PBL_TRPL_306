<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $items = [];

        $setoran = DB::table('transaksi_setoran')
            ->where('user_id', $uid)->orderByDesc('tanggal')->limit(20)->get();

        foreach ($setoran as $s) {
            $berat = number_format((float) $s->berat_kg, 1, ',', '.') . ' kg';
            $waktu = Carbon::parse($s->tanggal);

            [$judul, $isi] = match ($s->status_setoran) {
                'diajukan' => ['Setoran Anda Diajukan', "Setoran sampah seberat $berat menunggu diperiksa petugas."],
                'diperiksa' => ['Setoran Sedang Diperiksa', "Petugas sedang memeriksa setoran seberat $berat."],
                'selesai' => ['Petugas Telah Memverifikasi Sampah Anda', "Setoran Anda telah ditimbang dengan total berat $berat."],
                default => ['Setoran Ditolak', "Setoran seberat $berat tidak dapat diterima."],
            };

            $items[] = [
                'id' => 'setoran-' . $s->id,
                'kategori' => 'setoran',
                'judul' => $judul,
                'isi' => $isi,
                'waktu' => $waktu->toIso8601String(),
            ];

            if ($s->status_setoran === 'selesai') {
                $nilai = 'Rp' . number_format((float) $s->nilai_rupiah, 0, ',', '.');
                $items[] = [
                    'id' => 'saldo-setoran-' . $s->id,
                    'kategori' => 'saldo',
                    'judul' => "Saldo Bertambah (+$nilai)",
                    'isi' => "Insentif setoran #{$s->id} sebesar $nilai sudah masuk ke saldo Anda.",
                    'waktu' => $waktu->toIso8601String(),
                ];
            }
        }

        $penarikan = DB::table('penarikan_saldo')
            ->where('user_id', $uid)->orderByDesc('tanggal_pengajuan')->limit(20)->get();

        foreach ($penarikan as $p) {
            $jumlah = 'Rp' . number_format((float) $p->jumlah, 0, ',', '.');
            [$judul, $isi] = match ($p->status) {
                'menunggu' => ['Penarikan Menunggu Persetujuan', "Pengajuan tarik saldo $jumlah sedang menunggu pengurus."],
                'disetujui' => ['Penarikan Disetujui', "Penarikan $jumlah disetujui, silakan ambil di loket."],
                'dicairkan' => ['Penarikan Telah Dicairkan', "Saldo $jumlah telah dicairkan."],
                default => ['Penarikan Ditolak', "Pengajuan tarik saldo $jumlah ditolak."],
            };
            $items[] = [
                'id' => 'tarik-' . $p->id,
                'kategori' => 'saldo',
                'judul' => $judul,
                'isi' => $isi,
                'waktu' => Carbon::parse($p->tanggal_cair ?? $p->tanggal_pengajuan)->toIso8601String(),
            ];
        }

        // Notifikasi dari tabel notifikasi (contoh: akun diverifikasi pengurus)
        $akun = DB::table('notifikasi')
            ->where('user_id', $uid)->orderByDesc('created_at')->limit(20)->get();

        foreach ($akun as $n) {
            $items[] = [
                'id' => 'notif-' . $n->id,
                'kategori' => 'sistem',
                'judul' => $n->judul,
                'isi' => $n->isi,
                'waktu' => Carbon::parse($n->created_at ?? now())->toIso8601String(),
            ];
        }

        // Tips statis (kategori sistem), supaya filter "Sistem RT" tidak kosong
        $items[] = [
            'id' => 'sistem-tips-1',
            'kategori' => 'sistem',
            'judul' => 'Tips: Bersihkan Tutup Botol',
            'isi' => 'Pisahkan tutup botol (HDPE) dan badan botol (PET) untuk mempercepat proses daur ulang dan menaikkan nilai setoran.',
            'waktu' => Carbon::now()->subDays(3)->toIso8601String(),
        ];

        usort($items, fn ($a, $b) => strcmp($b['waktu'], $a['waktu']));

        return response()->json(['data' => array_slice($items, 0, 30)]);
    }
}
