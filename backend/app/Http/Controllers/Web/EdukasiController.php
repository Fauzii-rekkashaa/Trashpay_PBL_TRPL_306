<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EdukasiController extends Controller
{
    public const KATEGORI = [
        'Pemilahan Sampah',
        'Jenis Sampah Daur Ulang',
        'Pengolahan Sampah',
        'Tips Kurangi Sampah Rumah Tangga',
        'Sampah Bernilai Ekonomi',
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
            'object_type' => 'konten_edukasi',
            'object_id'   => (string) $id,
            'result'      => 'berhasil',
            'ip_address'  => $request->ip(),
            'detail'      => mb_substr($detail, 0, 255),
            'created_at'  => now(),
        ]);
    }

    /** [id => 'terbit'|'draft']; yang tidak ada dianggap terbit. */
    private function petaStatus(): array
    {
        $peta = [];
        $baris = DB::table('audit_log')
            ->where('object_type', 'konten_edukasi')
            ->where('action', 'status_edukasi')
            ->orderBy('id')
            ->get(['object_id', 'detail']);

        foreach ($baris as $b) {
            $peta[(int) $b->object_id] = $b->detail === 'status=draft' ? 'draft' : 'terbit';
        }

        return $peta;
    }

    private function menunggu(): int
    {
        return DB::table('users')
            ->where('role', 'warga')
            ->where('status_akun', 'menunggu_verifikasi')
            ->count();
    }

    // ---------- halaman ----------

    /** GET /edukasi */
    public function halaman(): View
    {
        $this->izin();

        return view('pengurus.edukasi', ['menunggu' => $this->menunggu(), 'kategori' => self::KATEGORI]);
    }

    /** GET /edukasi/tambah */
    public function formTambah(): View
    {
        $this->izin();

        return view('pengurus.edukasi-form', [
            'menunggu' => $this->menunggu(),
            'kategori' => self::KATEGORI,
            'artikel'  => null,
        ]);
    }

    /** GET /edukasi/{id}/edit */
    public function formEdit(int $id): View
    {
        $this->izin();

        $a = DB::table('konten_edukasi')->where('id', $id)->first();
        abort_unless($a, 404);

        return view('pengurus.edukasi-form', [
            'menunggu' => $this->menunggu(),
            'kategori' => self::KATEGORI,
            'artikel'  => [
                'id'       => (int) $a->id,
                'judul'    => $a->judul,
                'kategori' => $a->kategori,
                'isi'      => $a->isi,
                'gambar'   => $a->gambar_url,
                'status'   => $this->petaStatus()[(int) $a->id] ?? 'terbit',
            ],
        ]);
    }

    // ---------- data ----------

    /** GET /edukasi/data */
    public function data(): JsonResponse
    {
        $this->izin();

        $status = $this->petaStatus();

        $data = DB::table('konten_edukasi')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'judul', 'kategori', 'created_at'])
            ->map(fn ($a) => [
                'id'       => (int) $a->id,
                'judul'    => $a->judul,
                'kategori' => $a->kategori ?: '-',
                'tanggal'  => $a->created_at
                    ? \Illuminate\Support\Carbon::parse($a->created_at)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'status'   => $status[(int) $a->id] ?? 'terbit',
            ])->values();

        return response()->json(['data' => $data]);
    }

    // ---------- simpan ----------

    /** POST /edukasi */
    public function simpan(Request $request): JsonResponse
    {
        $this->izin();

        [$v, $isi, $galat] = $this->periksa($request);
        if ($galat) {
            return $galat;
        }

        $gambar = null;
        if ($request->hasFile('gambar')) {
            $gambar = '/storage/' . $request->file('gambar')->store('edukasi', 'public');
        }

        $id = (int) DB::table('konten_edukasi')->insertGetId([
            'judul'      => trim($v['judul']),
            'isi'        => $isi,
            'kategori'   => $v['kategori'],
            'gambar_url' => $gambar,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->catat($request, 'tambah_edukasi', $id, 'judul=' . trim($v['judul']));
        $this->catat($request, 'status_edukasi', $id, 'status=' . $v['status']);

        return response()->json([
            'message' => $v['status'] === 'terbit' ? 'Artikel diterbitkan.' : 'Draft disimpan.',
        ], 201);
    }

    /** POST /edukasi/{id}/ubah */
    public function ubah(Request $request, int $id): JsonResponse
    {
        $this->izin();

        [$v, $isi, $galat] = $this->periksa($request);
        if ($galat) {
            return $galat;
        }

        return DB::transaction(function () use ($request, $id, $v, $isi) {
            $a = DB::table('konten_edukasi')->where('id', $id)->lockForUpdate()->first();
            if (! $a) {
                return response()->json(['message' => 'Artikel tidak ditemukan.'], 404);
            }

            $ubah = [
                'judul'      => trim($v['judul']),
                'isi'        => $isi,
                'kategori'   => $v['kategori'],
                'updated_at' => now(),
            ];

            if ($request->hasFile('gambar')) {
                $ubah['gambar_url'] = '/storage/' . $request->file('gambar')->store('edukasi', 'public');
                $this->hapusFile($a->gambar_url);
            }

            DB::table('konten_edukasi')->where('id', $id)->update($ubah);

            $this->catat($request, 'ubah_edukasi', $id, 'judul=' . trim($v['judul']));

            $statusLama = $this->petaStatus()[$id] ?? 'terbit';
            if ($statusLama !== $v['status']) {
                $this->catat($request, 'status_edukasi', $id, 'status=' . $v['status']);
            }

            return response()->json([
                'message' => $v['status'] === 'terbit' ? 'Artikel diterbitkan.' : 'Draft disimpan.',
            ]);
        });
    }

    /** POST /edukasi/{id}/hapus */
    public function hapus(Request $request, int $id): JsonResponse
    {
        $this->izin();

        return DB::transaction(function () use ($request, $id) {
            $a = DB::table('konten_edukasi')->where('id', $id)->lockForUpdate()->first();
            if (! $a) {
                return response()->json(['message' => 'Artikel tidak ditemukan.'], 404);
            }

            DB::table('konten_edukasi')->where('id', $id)->delete();
            $this->hapusFile($a->gambar_url);
            $this->catat($request, 'hapus_edukasi', $id, 'judul=' . $a->judul);

            return response()->json(['message' => 'Artikel dihapus.']);
        });
    }

    // ---------- bantu ----------

    /** Validasi form; mengembalikan [data, isi-bersih, galat-atau-null]. */
    private function periksa(Request $request): array
    {
        $v = $request->validate([
            'judul'    => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'status'   => ['required', 'in:terbit,draft'],
            'isi'      => ['required', 'string', 'max:60000'],
            'gambar'   => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'judul.required'    => 'Judul wajib diisi',
            'judul.max'         => 'Judul terlalu panjang',
            'kategori.required' => 'Kategori wajib dipilih',
            'status.required'   => 'Status tidak valid',
            'status.in'         => 'Status tidak valid',
            'isi.required'      => 'Isi artikel wajib diisi',
            'isi.max'           => 'Isi artikel terlalu panjang',
            'gambar.mimes'      => 'Format gambar harus JPG, PNG, atau WebP',
            'gambar.max'        => 'Ukuran gambar maksimal 2 MB',
            'gambar.file'       => 'Gambar tidak valid',
        ]);

        $isi = $this->bersihkan($v['isi']);
        if (trim(html_entity_decode(strip_tags($isi))) === '') {
            return [$v, $isi, response()->json([
                'message' => 'Isi artikel wajib diisi',
                'errors'  => ['isi' => ['Isi artikel wajib diisi']],
            ], 422)];
        }

        return [$v, $isi, null];
    }

    private function hapusFile(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/edukasi/')) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }

    /** Sisakan hanya tag aman; semua atribut dibuang kecuali href http/https/mailto pada <a>. */
    private function bersihkan(string $html): string
    {
        $izin = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 'h3', 'h4', 'ul', 'ol', 'li', 'a', 'div'];

        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $this->bersihNode($body, $izin);

        $hasil = '';
        foreach ($body->childNodes as $anak) {
            $hasil .= $doc->saveHTML($anak);
        }

        return trim($hasil);
    }

    private function bersihNode(\DOMNode $induk, array $izin): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak instanceof \DOMElement) {
                $this->bersihNode($anak, $izin);
                $tag = strtolower($anak->tagName);

                if (! in_array($tag, $izin, true)) {
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                        $induk->removeChild($anak);
                        continue;
                    }
                    while ($anak->firstChild) {
                        $induk->insertBefore($anak->firstChild, $anak);
                    }
                    $induk->removeChild($anak);
                    continue;
                }

                foreach (iterator_to_array($anak->attributes) as $atribut) {
                    $boleh = $tag === 'a'
                        && $atribut->name === 'href'
                        && preg_match('#^(https?://|mailto:)#i', trim($atribut->value));
                    if (! $boleh) {
                        $anak->removeAttribute($atribut->name);
                    }
                }
                if ($tag === 'a') {
                    $anak->setAttribute('rel', 'noopener noreferrer');
                    $anak->setAttribute('target', '_blank');
                }
            } elseif (! ($anak instanceof \DOMText)) {
                $induk->removeChild($anak);
            }
        }
    }
}
