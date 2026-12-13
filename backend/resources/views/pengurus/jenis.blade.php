@php
    $nama = \Illuminate\Support\Facades\Auth::user()->name;
    $inisial = collect(explode(' ', trim($nama)))
        ->filter()
        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Jenis dan Harga Sampah - TrashPay Pengurus</title>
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

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; overflow: hidden; }
        .alat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; flex-wrap: wrap; }
        .kiri-alat { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .cari { position: relative; width: 288px; max-width: 100%; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; color: #1F2A24; }
        select.sel { border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }
        .btn-tambah { display: inline-flex; align-items: center; gap: 8px; background: #237F32; color: #fff; border: 0; border-radius: 8px; padding: 11px 16px; font-size: 13.5px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-tambah:hover { background: #1B6A29; }

        .bungkus { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; }
        td.nama { font-weight: 600; }
        td.abu { color: #3C4A43; }
        td.harga { font-weight: 600; white-space: nowrap; }
        th.tengah, td.aksi { text-align: center; }
        td.aksi { white-space: nowrap; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-merah { background: #FFE3E5; color: #B3121C; }

        .btn { border-radius: 6px; padding: 7px 12px; font-size: 12.5px; font-weight: 600; cursor: pointer; font-family: inherit; border: 1px solid transparent; }
        .b-garis { background: #fff; color: #1F2A24; border-color: #D5DCD8; }
        .b-hijau { background: #237F32; color: #fff; }
        .b-merah { background: #D92D20; color: #fff; }
        .btn:disabled { opacity: .5; cursor: default; }

        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; flex-wrap: wrap; }
        .kaki .ket { font-size: 13px; color: #5E6B64; }
        .hal { display: flex; gap: 8px; }
        .hal button { border: 1px solid #D5DCD8; background: #F0F4F2; color: #3C4A43; border-radius: 8px; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .hal button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .hal button:disabled { opacity: .5; cursor: default; }

        /* modal */
        .tirai { position: fixed; inset: 0; background: rgba(31, 42, 36, .45); display: none; align-items: center; justify-content: center; z-index: 20; padding: 16px; overflow-y: auto; }
        .kotak { background: #fff; border-radius: 16px; width: 448px; max-width: 100%; padding: 24px; box-shadow: 0 10px 30px rgba(0, 0, 0, .15); }
        .kotak .kepala { display: flex; align-items: center; justify-content: space-between; padding-bottom: 16px; border-bottom: 1px solid #E3E8E5; margin-bottom: 16px; }
        .kotak h3 { margin: 0; font-size: 20px; font-weight: 600; }
        .kotak p { margin: 0 0 8px; font-size: 14px; color: #5E6B64; }
        .x { background: none; border: 0; cursor: pointer; color: #1F2A24; padding: 6px; border-radius: 6px; display: flex; }
        .x:hover { background: #F0F4F2; }
        .kotak .tombol { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #E3E8E5; }
        .kotak .btn { padding: 10px 16px; font-size: 14px; }
        .fld { margin-bottom: 14px; }
        .fld label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .fld input, .fld select { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 11px 12px; font-size: 15px; font-family: inherit; color: #1F2A24; background: #fff; }
        .fld input::placeholder { color: #8A958F; }
        .fld.salah input, .fld.salah select { border-color: #D92D20; }
        .fld.salah input:focus, .fld.salah select:focus { outline: 2px solid #F5B5B0; border-color: #D92D20; }
        .fld .err { display: none; margin-top: 5px; font-size: 13px; color: #D92D20; }
        .fld.salah .err { display: block; }
        .galat-form { display: none; margin-bottom: 8px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 10px 12px; font-size: 13.5px; }

        .galat { margin-bottom: 16px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 12px 16px; font-size: 14px; display: none; }
        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 30; max-width: 90vw; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .cari { width: 100%; }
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
            <a href="/jenis-harga" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                Jenis dan Harga Sampah
            </a>
            <a href="/jadwal-kuota">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/></svg>
                Jadwal dan Kuota
            </a>
            <a href="/edukasi">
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
            <h1>Jenis dan Harga Sampah</h1>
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
            <div class="galat" id="galat"></div>

            <div class="card">
                <div class="alat">
                    <div class="kiri-alat">
                        <div class="cari">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                            <input type="text" id="cari" placeholder="Cari nama jenis sampah..." autocomplete="off">
                        </div>
                        <select class="sel" id="filter-kategori">
                            <option value="semua">Semua Kategori</option>
                            <option>Plastik</option>
                            <option>Kertas</option>
                            <option>Logam</option>
                            <option>Kaca</option>
                            <option>Lainnya</option>
                        </select>
                    </div>
                    <button type="button" class="btn-tambah" id="btn-tambah">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Jenis Sampah
                    </button>
                </div>

                <div class="bungkus">
                    <table>
                        <thead>
                            <tr><th>Nama Jenis</th><th>Kategori</th><th>Harga per kg (Rp)</th><th>Status</th><th>Terakhir Diubah</th><th class="tengah">Aksi</th></tr>
                        </thead>
                        <tbody id="isi-tabel">
                            <tr><td colspan="6" class="kosong">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 jenis sampah</span>
                    <div class="hal" id="hal"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="tirai" id="tirai">
    <div class="kotak" id="kotak"></div>
</div>
<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var PER = 10;
    var KATEGORI = ['Plastik', 'Kertas', 'Logam', 'Kaca', 'Lainnya'];
    var SEMUA = [];
    var halaman = 1;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 4000);
    }

    async function api(url, opsi) {
        var r = await fetch(url, Object.assign({
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            }
        }, opsi || {}));
        var j = {};
        try { j = await r.json(); } catch (e) {}
        if (r.status === 401 || r.status === 419) { location.href = '/masuk'; throw new Error('Sesi habis.'); }
        if (!r.ok) {
            var pesan = j.message || ('Terjadi kesalahan (' + r.status + ').');
            if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join('. '); }
            var e = new Error(pesan);
            e.errors = j.errors || null;
            throw e;
        }
        return j;
    }

    function disaring() {
        var q = $('cari').value.trim().toLowerCase();
        var k = $('filter-kategori').value;
        return SEMUA.filter(function (x) {
            if (k !== 'semua' && x.kategori !== k) { return false; }
            return !q || x.nama.toLowerCase().indexOf(q) !== -1 || x.kategori.toLowerCase().indexOf(q) !== -1;
        });
    }

    function gambar() {
        var daftar = disaring();
        var total = daftar.length;
        var jumlahHal = Math.max(1, Math.ceil(total / PER));
        if (halaman > jumlahHal) { halaman = jumlahHal; }
        var awal = (halaman - 1) * PER;
        var tampil = daftar.slice(awal, awal + PER);

        if (!tampil.length) {
            $('isi-tabel').innerHTML = '<tr><td colspan="6" class="kosong">Tidak ada jenis sampah pada daftar ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (x) {
                h += '<tr>'
                    + '<td class="nama">' + esc(x.nama) + '</td>'
                    + '<td class="abu">' + esc(x.kategori) + '</td>'
                    + '<td class="harga">' + esc(rp(x.harga)) + '</td>'
                    + '<td><span class="pill ' + (x.diterima ? 'p-hijau' : 'p-merah') + '"><i></i>' + (x.diterima ? 'Diterima' : 'Tidak Diterima') + '</span></td>'
                    + '<td class="abu">' + esc(x.diubah) + '</td>'
                    + '<td class="aksi">'
                    + '<button type="button" class="btn b-garis" data-a="edit" data-id="' + x.id + '">Edit</button> '
                    + '<button type="button" class="btn b-merah" data-a="hapus" data-id="' + x.id + '">Hapus</button>'
                    + '</td></tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' jenis sampah'
            : 'Menampilkan 0 jenis sampah';

        var p = '<button type="button" data-h="' + (halaman - 1) + '"' + (halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        for (var i = Math.max(1, halaman - 2); i <= Math.min(jumlahHal, halaman + 2); i++) {
            p += '<button type="button" data-h="' + i + '"' + (i === halaman ? ' class="aktif"' : '') + '>' + i + '</button>';
        }
        p += '<button type="button" data-h="' + (halaman + 1) + '"' + (halaman >= jumlahHal ? ' disabled' : '') + '>Berikutnya</button>';
        $('hal').innerHTML = p;
    }

    async function muat() {
        $('galat').style.display = 'none';
        try {
            var j = await api('/jenis-harga/data');
            SEMUA = j.data;
            gambar();
        } catch (e) {
            SEMUA = [];
            gambar();
            $('galat').textContent = e.message;
            $('galat').style.display = 'block';
        }
    }

    function cari(id) {
        for (var i = 0; i < SEMUA.length; i++) { if (String(SEMUA[i].id) === String(id)) { return SEMUA[i]; } }
        return null;
    }

    function tutup() { $('tirai').style.display = 'none'; }
    function buka(html) { $('kotak').innerHTML = html; $('tirai').style.display = 'flex'; }

    var IKON_X = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 6l12 12M18 6L6 18"/></svg>';

    function salahkan(kolom, pesan) {
        var f = $('w-' + kolom);
        if (!f) { return; }
        f.classList.add('salah');
        f.querySelector('.err').textContent = pesan;
    }

    function bukaForm(x) {
        var edit = !!x;
        var kat = edit ? x.kategori : 'Plastik';
        var opsiKat = KATEGORI.map(function (k) {
            return '<option' + (k === kat ? ' selected' : '') + '>' + k + '</option>';
        }).join('');

        buka('<div class="kepala"><h3>' + (edit ? 'Edit Jenis Sampah' : 'Tambah Jenis Sampah') + '</h3>'
            + '<button type="button" class="x" id="m-x" aria-label="Tutup">' + IKON_X + '</button></div>'
            + '<div class="galat-form" id="f-galat"></div>'
            + '<div class="fld" id="w-nama"><label for="f-nama">Nama Jenis</label>'
            + '<input id="f-nama" maxlength="100" placeholder="Contoh: Botol Plastik PET" autocomplete="off" value="' + esc(edit ? x.nama : '') + '">'
            + '<div class="err"></div></div>'
            + '<div class="fld" id="w-kategori"><label for="f-kategori">Kategori</label>'
            + '<select id="f-kategori">' + opsiKat + '</select><div class="err"></div></div>'
            + '<div class="fld" id="w-harga"><label for="f-harga">Harga per kg (Rp)</label>'
            + '<input id="f-harga" type="number" min="0" step="100" inputmode="numeric" value="' + esc(edit ? x.harga : 0) + '">'
            + '<div class="err"></div></div>'
            + '<div class="fld" id="w-diterima"><label for="f-status">Status</label>'
            + '<select id="f-status">'
            + '<option value="1"' + (!edit || x.diterima ? ' selected' : '') + '>Diterima</option>'
            + '<option value="0"' + (edit && !x.diterima ? ' selected' : '') + '>Tidak Diterima</option></select><div class="err"></div></div>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn b-hijau" id="m-simpan">Simpan</button></div>');

        $('m-batal').onclick = tutup;
        $('m-x').onclick = tutup;
        $('f-nama').focus();

        $('m-simpan').onclick = async function () {
            ['nama', 'kategori', 'harga', 'diterima'].forEach(function (k) { $('w-' + k).classList.remove('salah'); });
            $('f-galat').style.display = 'none';

            var nama = $('f-nama').value.trim();
            var harga = parseFloat($('f-harga').value);
            var ada = false;
            if (!nama) { salahkan('nama', 'Nama jenis wajib diisi'); ada = true; }
            if (!(harga > 0)) { salahkan('harga', 'Harga harus lebih dari 0'); ada = true; }
            if (ada) { return; }

            $('m-simpan').disabled = true;
            try {
                var r = await api(edit ? '/jenis-harga/' + x.id + '/ubah' : '/jenis-harga', {
                    method: 'POST',
                    body: JSON.stringify({
                        nama: nama,
                        kategori: $('f-kategori').value,
                        harga: harga,
                        diterima: $('f-status').value === '1'
                    })
                });
                tutup();
                toast(r.message);
                muat();
            } catch (e) {
                if (e.errors) {
                    Object.keys(e.errors).forEach(function (k) { salahkan(k, e.errors[k][0]); });
                } else {
                    $('f-galat').textContent = e.message;
                    $('f-galat').style.display = 'block';
                }
                $('m-simpan').disabled = false;
            }
        };
    }

    function bukaHapus(x) {
        buka('<div class="kepala"><h3>Hapus jenis sampah ini?</h3>'
            + '<button type="button" class="x" id="m-x" aria-label="Tutup">' + IKON_X + '</button></div>'
            + '<p><b>' + esc(x.nama) + '</b> (' + esc(rp(x.harga)) + ' / kg)<br>Dihapus permanen. Jenis yang sudah pernah dipakai di transaksi tidak bisa dihapus.</p>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn b-merah" id="m-ya">Ya, Hapus</button></div>');
        $('m-batal').onclick = tutup;
        $('m-x').onclick = tutup;
        $('m-ya').onclick = async function () {
            $('m-ya').disabled = true;
            try {
                var r = await api('/jenis-harga/' + x.id + '/hapus', { method: 'POST' });
                toast(r.message);
            } catch (e) {
                toast(e.message);
            }
            tutup();
            muat();
        };
    }

    $('isi-tabel').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-a]');
        if (!b) { return; }
        var x = cari(b.dataset.id);
        if (!x) { return; }
        if (b.dataset.a === 'edit') { bukaForm(x); } else { bukaHapus(x); }
    });

    $('btn-tambah').addEventListener('click', function () { bukaForm(null); });
    $('tirai').addEventListener('click', function (e) { if (e.target === $('tirai')) { tutup(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { tutup(); } });
    $('cari').addEventListener('input', function () { halaman = 1; gambar(); });
    $('filter-kategori').addEventListener('change', function () { halaman = 1; gambar(); });
    $('hal').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) { return; }
        halaman = parseInt(b.dataset.h, 10);
        gambar();
    });

    muat();
</script>
</body>
</html>
