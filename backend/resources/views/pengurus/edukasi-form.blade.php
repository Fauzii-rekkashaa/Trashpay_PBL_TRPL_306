@php
    $nama = \Illuminate\Support\Facades\Auth::user()->name;
    $inisial = collect(explode(' ', trim($nama)))
        ->filter()
        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
        ->take(2)
        ->implode('');
    $daftarKategori = $kategori;
    if ($artikel && $artikel['kategori'] && ! in_array($artikel['kategori'], $daftarKategori, true)) {
        $daftarKategori[] = $artikel['kategori'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tambah / Edit Edukasi - TrashPay Pengurus</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #F6F8F7; color: #1F2A24; }
        .app { display: flex; min-height: 100vh; }

        .side { width: 256px; background: #fff; border-right: 1px solid #E3E8E5; display: flex; flex-direction: column; flex-shrink: 0; }
        .brand { display: flex; align-items: center; gap: 10px; padding: 14px 24px; height: 64px; border-bottom: 1px solid #E3E8E5; }
        .logo { width: 36px; height: 36px; border-radius: 9px; background: #237F32; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .brand b { display: block; color: #1B7A2E; font-size: 16px; line-height: 1.1; }
        .brand small { color: #5E6B64; font-size: 12px; }
        .nav { padding: 16px; flex: 1; }
        .nav a { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 8px; color: #3C4A43; text-decoration: none; font-size: 14.5px; font-weight: 600; margin-bottom: 4px; }
        .nav a.aktif { background: #E4F4E7; color: #1B7A2E; }
        .nav a .lencana { margin-left: auto; background: #FFF3CC; color: #8A6500; border-radius: 12px; font-size: 12px; padding: 2px 8px; }
        .nav svg { flex-shrink: 0; }
        .side-foot { padding: 16px; border-top: 1px solid #E3E8E5; }
        .side-foot div { background: #F0F4F2; border-radius: 8px; padding: 12px; font-size: 12px; color: #5E6B64; }
        .side-foot b { display: block; color: #1F2A24; font-size: 12.5px; margin-bottom: 2px; }

        .main { flex: 1; min-width: 0; }
        .top { height: 64px; background: #fff; border-bottom: 1px solid #E3E8E5; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; }
        .top h1 { font-size: 20px; margin: 0; font-weight: 600; }
        .user { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; }
        .avatar { width: 32px; height: 32px; border-radius: 50%; background: #DDEFE0; color: #1B7A2E; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; }
        .peran { background: #DDEFE0; color: #1B7A2E; border-radius: 12px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
        .sekat { width: 1px; height: 32px; background: #E3E8E5; margin: 0 6px; }
        .btn-keluar { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #D5DCD8; border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 600; cursor: pointer; color: #1F2A24; font-family: inherit; }
        .isi { padding: 24px; }

        .kembali { display: inline-flex; align-items: center; gap: 8px; color: #3C4A43; text-decoration: none; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
        .kembali:hover { color: #1B7A2E; }

        .kartu { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; padding: 24px; max-width: 896px; }
        .kartu h2 { margin: 0 0 4px; font-size: 20px; font-weight: 600; }
        .kartu .sub { margin: 0; font-size: 13px; color: #5E6B64; padding-bottom: 16px; border-bottom: 1px solid #E3E8E5; margin-bottom: 18px; }

        .baris { display: flex; gap: 16px; }
        .baris .judul { flex: 1.9; min-width: 0; }
        .baris .kat { flex: 1; min-width: 0; }
        .fld { margin-bottom: 16px; }
        .fld > label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .fld input[type=text], .fld select { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 11px 12px; font-size: 15px; font-family: inherit; color: #1F2A24; background: #fff; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }
        .fld.salah input[type=text], .fld.salah select, .fld.salah .editor, .fld.salah .unggah { border-color: #D92D20; }
        .fld .err { display: none; margin-top: 5px; font-size: 13px; color: #D92D20; }
        .fld.salah .err { display: block; }

        .unggah { border: 1.5px dashed #C9D1CD; border-radius: 8px; background: #F6F8F7; min-height: 130px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; cursor: pointer; padding: 16px; overflow: hidden; }
        .unggah:hover { background: #F0F4F2; }
        .unggah .lingkar { width: 40px; height: 40px; border-radius: 50%; background: #DDEFE0; color: #1B7A2E; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; }
        .unggah b { font-size: 12.5px; }
        .unggah small { font-size: 12px; color: #5E6B64; margin-top: 2px; }
        .unggah img { max-width: 100%; max-height: 220px; border-radius: 6px; display: block; margin-bottom: 8px; }

        .editor-bungkus { border: 1px solid #D5DCD8; border-radius: 8px; overflow: hidden; background: #fff; }
        .fld.salah .editor-bungkus { border-color: #D92D20; }
        .bar { display: flex; align-items: center; gap: 4px; background: #F0F4F2; border-bottom: 1px solid #D5DCD8; padding: 8px 12px; }
        .bar button { background: none; border: 0; width: 32px; height: 32px; border-radius: 6px; cursor: pointer; color: #1F2A24; font-family: inherit; font-size: 15px; display: flex; align-items: center; justify-content: center; }
        .bar button:hover { background: #E1E8E4; }
        .bar .garis { width: 1px; height: 20px; background: #D5DCD8; margin: 0 6px; }
        .editor { min-height: 190px; padding: 14px 16px; font-size: 15px; line-height: 1.55; outline: none; }
        .editor:focus { outline: none; }
        .editor h3 { font-size: 17px; margin: 8px 0; }
        .editor ul, .editor ol { margin: 6px 0; padding-left: 24px; }
        .editor a { color: #1B7A2E; }

        .kaki { display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid #E3E8E5; margin-top: 4px; }
        .btn { border-radius: 8px; padding: 10px 16px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; border: 1px solid transparent; }
        .b-garis { background: #fff; color: #1F2A24; border-color: #D5DCD8; }
        .b-hijau { background: #237F32; color: #fff; }
        .b-hijau:hover { background: #1B6A29; }
        .btn:disabled { opacity: .5; cursor: default; }

        .galat-form { display: none; margin-bottom: 16px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 10px 12px; font-size: 13.5px; }
        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 30; max-width: 90vw; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .baris { flex-direction: column; gap: 0; }
        }
    </style>
</head>
<body>
<div class="app">

    <aside class="side">
        <div class="brand">
            <span class="logo">&#9851;</span>
            <div><b>TrashPay</b><small>Plamo Garden</small></div>
        </div>
        <nav class="nav">
            <a href="/dashboard">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Dashboard
            </a>
            <a href="/verifikasi-akun">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3zM9 12l2 2 4-4"/></svg>
                Verifikasi Akun @if ($menunggu > 0)<span class="lencana">{{ $menunggu }}</span>@endif
            </a>
            <a href="/data-pengguna">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M17 11l2 2 3-3"/></svg>
                Data Pengguna
            </a>
            <a href="/jenis-harga">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                Jenis dan Harga Sampah
            </a>
            <a href="/jadwal-kuota">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/></svg>
                Jadwal dan Kuota
            </a>
            <a href="/edukasi" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h7a2 2 0 012 2v13a2 2 0 00-2-2H3V5zM21 5h-7a2 2 0 00-2 2v13a2 2 0 012-2h7V5z"/></svg>
                Edukasi
            </a>
            <a href="/rekapitulasi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h9l4 4v14H6V3zM9 13h6M9 17h6"/></svg>
                Rekapitulasi
            </a>
            <a href="/monitoring-aktivitas">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                Monitoring Aktivitas
            </a>
        </nav>
        <div class="side-foot">
            <div><b>Bank Sampah Plamo Garden</b>Operasional: 08:00 &ndash; 16:00 WIB</div>
        </div>
    </aside>

    <div class="main">
        <header class="top">
            <h1>Tambah / Edit Edukasi</h1>
            <div class="user">
                <span class="avatar">{{ $inisial }}</span>
                <span>{{ $nama }}</span>
                <span class="peran">Pengurus</span>
                <span class="sekat"></span>
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn-keluar">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <div class="isi">
            <a href="/edukasi" class="kembali">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Kembali ke Daftar Edukasi
            </a>

            <div class="kartu">
                <h2>Form Artikel Edukasi</h2>
                <p class="sub">Lengkapi judul, kategori, gambar sampul, dan isi artikel edukasi untuk warga.</p>

                <div class="galat-form" id="f-galat"></div>

                <div class="baris">
                    <div class="fld judul" id="w-judul">
                        <label for="f-judul">Judul</label>
                        <input type="text" id="f-judul" maxlength="255" autocomplete="off" value="{{ $artikel['judul'] ?? '' }}">
                        <div class="err"></div>
                    </div>
                    <div class="fld kat" id="w-kategori">
                        <label for="f-kategori">Kategori</label>
                        <select id="f-kategori">
                            @foreach ($daftarKategori as $k)
                                <option value="{{ $k }}" @selected(($artikel['kategori'] ?? '') === $k)>{{ $k }}</option>
                            @endforeach
                        </select>
                        <div class="err"></div>
                    </div>
                </div>

                <div class="fld" id="w-gambar">
                    <label>Gambar</label>
                    <div class="unggah" id="unggah" role="button" tabindex="0"></div>
                    <input type="file" id="f-gambar" accept="image/jpeg,image/png,image/webp" hidden>
                    <div class="err"></div>
                </div>

                <div class="fld" id="w-isi">
                    <label>Isi Artikel</label>
                    <div class="editor-bungkus">
                        <div class="bar">
                            <button type="button" data-cmd="bold" title="Tebal"><b>B</b></button>
                            <button type="button" data-cmd="italic" title="Miring"><i>I</i></button>
                            <button type="button" data-cmd="underline" title="Garis bawah"><u>U</u></button>
                            <span class="garis"></span>
                            <button type="button" data-cmd="judul" title="Judul bagian"><b>T</b></button>
                            <button type="button" data-cmd="insertUnorderedList" title="Daftar">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg>
                            </button>
                            <button type="button" data-cmd="tautan" title="Tautan">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 11a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1"/></svg>
                            </button>
                        </div>
                        <div class="editor" id="editor" contenteditable="true"></div>
                    </div>
                    <div class="err"></div>
                </div>

                <div class="kaki">
                    <button type="button" class="btn b-garis" id="btn-draft">Simpan Draft</button>
                    <button type="button" class="btn b-hijau" id="btn-terbit">Terbitkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var ARTIKEL = @json($artikel);
    var MAKS = 2 * 1024 * 1024;
    var berkas = null;
    var gambarLama = ARTIKEL && ARTIKEL.gambar ? ARTIKEL.gambar : null;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 4000);
    }

    function salahkan(kolom, pesan) {
        var f = $('w-' + kolom);
        if (!f) { return; }
        f.classList.add('salah');
        f.querySelector('.err').textContent = pesan;
    }
    function bersihkan() {
        ['judul', 'kategori', 'gambar', 'isi'].forEach(function (k) { $('w-' + k).classList.remove('salah'); });
        $('f-galat').style.display = 'none';
    }

    /* ---------- gambar sampul ---------- */
    var IKON_AWAN = '<span class="lingkar"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 16.5A4.5 4.5 0 0017.5 8h-1A6 6 0 105 14.2M12 12v8M9 15l3-3 3 3"/></svg></span>';

    function gambarUnggah(src) {
        if (src) {
            $('unggah').innerHTML = '<img src="' + esc(src) + '" alt="Gambar sampul"><small>Klik untuk mengganti gambar</small>';
        } else {
            $('unggah').innerHTML = IKON_AWAN + '<b>Klik untuk unggah gambar sampul</b><small>Format JPG, PNG, atau WebP (maks. 2 MB)</small>';
        }
    }
    gambarUnggah(gambarLama);

    $('unggah').addEventListener('click', function () { $('f-gambar').click(); });
    $('unggah').addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('f-gambar').click(); } });
    $('f-gambar').addEventListener('change', function () {
        $('w-gambar').classList.remove('salah');
        var f = this.files && this.files[0];
        if (!f) { return; }
        if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) {
            salahkan('gambar', 'Format gambar harus JPG, PNG, atau WebP');
            this.value = '';
            return;
        }
        if (f.size > MAKS) {
            salahkan('gambar', 'Ukuran gambar maksimal 2 MB');
            this.value = '';
            return;
        }
        berkas = f;
        var fr = new FileReader();
        fr.onload = function () { gambarUnggah(fr.result); };
        fr.readAsDataURL(f);
    });

    /* ---------- editor ---------- */
    (function isiEditor() {
        var isi = ARTIKEL ? (ARTIKEL.isi || '') : '';
        if (isi && !/<\/?[a-z][\s\S]*>/i.test(isi)) {
            isi = esc(isi).replace(/\r?\n/g, '<br>');
        }
        $('editor').innerHTML = isi;
    })();

    document.querySelector('.bar').addEventListener('mousedown', function (e) {
        if (e.target.closest('button')) { e.preventDefault(); }
    });
    document.querySelector('.bar').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) { return; }
        $('editor').focus();
        var c = b.dataset.cmd;
        if (c === 'judul') {
            var sel = window.getSelection();
            var node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 3 ? sel.anchorNode.parentNode : sel.anchorNode) : null;
            var dalamH3 = node && node.closest && node.closest('h3');
            document.execCommand('formatBlock', false, dalamH3 ? 'p' : 'h3');
        } else if (c === 'tautan') {
            var url = prompt('Alamat tautan (diawali http:// atau https://):', 'https://');
            if (url && /^(https?:\/\/|mailto:)/i.test(url.trim())) {
                document.execCommand('createLink', false, url.trim());
            } else if (url) {
                toast('Tautan harus diawali http:// atau https://');
            }
        } else {
            document.execCommand(c, false, null);
        }
    });
    $('editor').addEventListener('paste', function (e) {
        e.preventDefault();
        var teks = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, teks);
    });

    /* ---------- simpan ---------- */
    async function kirim(status) {
        bersihkan();

        var judul = $('f-judul').value.trim();
        var isi = $('editor').innerHTML;
        var teks = $('editor').innerText.trim();
        var ada = false;
        if (!judul) { salahkan('judul', 'Judul wajib diisi'); ada = true; }
        if (!$('f-kategori').value) { salahkan('kategori', 'Kategori wajib dipilih'); ada = true; }
        if (!teks) { salahkan('isi', 'Isi artikel wajib diisi'); ada = true; }
        if (ada) { return; }

        var fd = new FormData();
        fd.append('judul', judul);
        fd.append('kategori', $('f-kategori').value);
        fd.append('status', status);
        fd.append('isi', isi);
        if (berkas) { fd.append('gambar', berkas); }

        $('btn-draft').disabled = true;
        $('btn-terbit').disabled = true;

        try {
            var r = await fetch(ARTIKEL ? '/edukasi/' + ARTIKEL.id + '/ubah' : '/edukasi', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            var j = {};
            try { j = await r.json(); } catch (e) {}
            if (r.status === 401 || r.status === 419) { location.href = '/masuk'; return; }
            if (!r.ok) {
                if (j.errors) {
                    Object.keys(j.errors).forEach(function (k) { salahkan(k, j.errors[k][0]); });
                } else {
                    $('f-galat').textContent = j.message || ('Terjadi kesalahan (' + r.status + ').');
                    $('f-galat').style.display = 'block';
                }
                $('btn-draft').disabled = false;
                $('btn-terbit').disabled = false;
                return;
            }
            toast(j.message);
            setTimeout(function () { location.href = '/edukasi'; }, 700);
        } catch (e) {
            $('f-galat').textContent = 'Tidak bisa terhubung ke server.';
            $('f-galat').style.display = 'block';
            $('btn-draft').disabled = false;
            $('btn-terbit').disabled = false;
        }
    }

    $('btn-draft').addEventListener('click', function () { kirim('draft'); });
    $('btn-terbit').addEventListener('click', function () { kirim('terbit'); });
</script>
</body>
</html>
