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
    <title>Verifikasi Akun - TrashPay Pengurus</title>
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
        .nav a .lencana { margin-left: auto; background: #FFF3CC; color: #8A6500; border-radius: 12px; font-size: 12px; padding: 2px 8px; display: none; }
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
        .alat { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px; flex-wrap: wrap; }
        .tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .tab { border: 0; background: transparent; color: #3C4A43; font-size: 13px; font-weight: 600; padding: 9px 14px; border-radius: 8px; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 8px; }
        .tab.aktif { background: #E4F4E7; color: #14501F; }
        .tab .n { background: #FFF3CC; color: #6B4E00; border-radius: 10px; font-size: 12px; padding: 1px 8px; }
        .cari { position: relative; width: 320px; max-width: 100%; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; color: #1F2A24; }
        input:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }

        .bungkus { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; }
        td.nama { font-weight: 600; }
        td.email { word-break: break-all; color: #3C4A43; }
        th.tengah, td.aksi { text-align: center; }
        td.aksi { white-space: nowrap; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-kuning { background: #FFF3CC; color: #6B4E00; }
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

        .tirai { position: fixed; inset: 0; background: rgba(31, 42, 36, .45); display: none; align-items: center; justify-content: center; z-index: 20; padding: 16px; }
        .kotak { background: #fff; border-radius: 12px; width: 460px; max-width: 100%; padding: 24px; }
        .kotak h3 { margin: 0 0 4px; font-size: 18px; }
        .kotak p { margin: 0 0 16px; font-size: 14px; color: #5E6B64; }
        .kotak .tombol { display: flex; justify-content: flex-end; gap: 10px; }
        .kotak .btn { padding: 10px 16px; font-size: 14px; }

        .kotak.lebar { width: 512px; padding: 0; }
        .kotak.lebar .btn { padding: 10px 16px; font-size: 14px; }
        .dh { display: flex; align-items: center; gap: 12px; padding: 20px 24px; border-bottom: 1px solid #E3E8E5; }
        .dh h3 { margin: 0; font-size: 19px; font-weight: 600; }
        .dx { margin-left: auto; border: 0; background: transparent; font-size: 26px; line-height: 1; cursor: pointer; color: #5E6B64; padding: 0 4px; }
        .dbd { padding: 20px 24px 6px; }
        .dk { margin-bottom: 18px; }
        .dk small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 4px; }
        .dk div { font-size: 15px; word-break: break-word; }
        .dk .dn { font-size: 17px; font-weight: 600; }
        .dua { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .dft { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #E3E8E5; }

        .galat { margin-bottom: 16px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 12px 16px; font-size: 14px; display: none; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 30; }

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
            <a href="/verifikasi-akun" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3zM9 12l2 2 4-4"/></svg>
                Verifikasi Akun <span class="lencana" id="badge-verif">0</span>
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
            <h1>Verifikasi Akun</h1>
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
                    <div class="tabs">
                        <button type="button" class="tab aktif" data-s="menunggu">Menunggu Verifikasi <span class="n" id="n-menunggu">0</span></button>
                        <button type="button" class="tab" data-s="terverifikasi">Terverifikasi</button>
                        <button type="button" class="tab" data-s="ditolak">Ditolak</button>
                    </div>
                    <div class="cari">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                        <input type="text" id="cari" placeholder="Cari nama, email, atau no. HP..." autocomplete="off">
                    </div>
                </div>

                <div class="bungkus">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th><th>Email</th><th>No. HP</th><th>Alamat</th><th>Tanggal Daftar</th><th>Status</th><th class="tengah">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="isi-tabel">
                            <tr><td colspan="7" class="kosong">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 akun</span>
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
    var tab = 'menunggu';
    var SEMUA = [];
    var halaman = 1;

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
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 3500);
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
        if (!r.ok) { throw new Error(j.message || ('Terjadi kesalahan (' + r.status + ').')); }
        return j;
    }

    function disaring() {
        var q = $('cari').value.trim().toLowerCase();
        return SEMUA.filter(function (x) {
            return !q || x.nama.toLowerCase().indexOf(q) !== -1 || x.email.toLowerCase().indexOf(q) !== -1 || String(x.no_hp).toLowerCase().indexOf(q) !== -1;
        });
    }

    function pill() {
        if (tab === 'menunggu') { return '<span class="pill p-kuning"><i></i>Menunggu</span>'; }
        if (tab === 'ditolak') { return '<span class="pill p-merah"><i></i>Ditolak</span>'; }
        return '<span class="pill p-hijau"><i></i>Terverifikasi</span>';
    }

    function gambar() {
        var daftar = disaring();
        var total = daftar.length;
        var jumlahHal = Math.max(1, Math.ceil(total / PER));
        if (halaman > jumlahHal) { halaman = jumlahHal; }
        var awal = (halaman - 1) * PER;
        var tampil = daftar.slice(awal, awal + PER);

        if (!tampil.length) {
            $('isi-tabel').innerHTML = '<tr><td colspan="7" class="kosong">Tidak ada akun pada daftar ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (x) {
                h += '<tr>'
                    + '<td class="nama">' + esc(x.nama) + '</td>'
                    + '<td class="email">' + esc(x.email) + '</td>'
                    + '<td>' + esc(x.no_hp) + '</td>'
                    + '<td>' + esc(x.alamat) + '</td>'
                    + '<td>' + esc(x.tanggal) + '</td>'
                    + '<td>' + pill() + '</td>'
                    + '<td class="aksi">'
                    + '<button type="button" class="btn b-garis" data-a="detail" data-id="' + x.id + '">Lihat Detail</button>'
                    + (tab === 'menunggu'
                        ? ' <button type="button" class="btn b-hijau" data-a="verifikasi" data-id="' + x.id + '">Verifikasi</button>'
                        + ' <button type="button" class="btn b-merah" data-a="tolak" data-id="' + x.id + '">Tolak</button>'
                        : '')
                    + '</td></tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' akun'
            : 'Menampilkan 0 akun';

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
            var j = await api('/verifikasi-akun/data?status=' + tab);
            SEMUA = j.data;
            halaman = 1;
            $('n-menunggu').textContent = j.jumlah.menunggu;
            var b = $('badge-verif');
            b.textContent = j.jumlah.menunggu;
            b.style.display = j.jumlah.menunggu > 0 ? 'inline-block' : 'none';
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

    function buka(html, lebar) {
        $('kotak').className = 'kotak' + (lebar ? ' lebar' : '');
        $('kotak').innerHTML = html;
        $('tirai').style.display = 'flex';
    }

    function bukaDetail(x) {
        var kls  = tab === 'menunggu' ? 'p-kuning' : (tab === 'ditolak' ? 'p-merah' : 'p-hijau');
        var teks = tab === 'menunggu' ? 'Menunggu Verifikasi' : (tab === 'ditolak' ? 'Ditolak' : 'Terverifikasi');
        var aksi = tab === 'menunggu'
            ? '<button type="button" class="btn b-merah" id="m-tolak">Tolak</button>'
            + '<button type="button" class="btn b-hijau" id="m-verif">Verifikasi Akun</button>'
            : '';

        buka('<div class="dh"><h3>Detail Akun Warga</h3>'
            + '<span class="pill ' + kls + '"><i></i>' + teks + '</span>'
            + '<button type="button" class="dx" id="m-x" aria-label="Tutup">&times;</button></div>'
            + '<div class="dbd">'
            + '<div class="dk"><small>Nama Lengkap</small><div class="dn">' + esc(x.nama) + '</div></div>'
            + '<div class="dua">'
            + '<div class="dk"><small>Email</small><div>' + esc(x.email) + '</div></div>'
            + '<div class="dk"><small>No. HP</small><div>' + esc(x.no_hp) + '</div></div>'
            + '</div>'
            + '<div class="dk"><small>Alamat</small><div>' + esc(x.alamat) + '</div></div>'
            + '<div class="dk"><small>Tanggal Daftar</small><div>' + esc(x.tanggal) + '</div></div>'
            + '</div>'
            + '<div class="dft"><button type="button" class="btn b-garis" id="m-tutup">Tutup</button>' + aksi + '</div>', true);

        $('m-x').onclick = tutup;
        $('m-tutup').onclick = tutup;
        if (tab === 'menunggu') {
            $('m-tolak').onclick = function () { bukaKonfirmasi(x, 'tolak'); };
            $('m-verif').onclick = function () { bukaKonfirmasi(x, 'verifikasi'); };
        }
    }

    function bukaKonfirmasi(x, jenis) {
        var ok = jenis === 'verifikasi';
        buka('<h3>' + (ok ? 'Verifikasi akun ini?' : 'Tolak akun ini?') + '</h3>'
            + '<p><b>' + esc(x.nama) + '</b> (' + esc(x.email) + ')<br>'
            + (ok ? 'Akun akan aktif dan warga bisa memakai aplikasi.' : 'Akun akan ditandai ditolak.') + '</p>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn ' + (ok ? 'b-hijau' : 'b-merah') + '" id="m-ya">' + (ok ? 'Ya, Verifikasi' : 'Ya, Tolak') + '</button></div>');
        $('m-batal').onclick = tutup;
        $('m-ya').onclick = async function () {
            $('m-ya').disabled = true;
            try {
                var r = await api('/verifikasi-akun/' + x.id + '/' + jenis, { method: 'POST' });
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
        if (b.dataset.a === 'detail') { bukaDetail(x); } else { bukaKonfirmasi(x, b.dataset.a); }
    });

    $('tirai').addEventListener('click', function (e) { if (e.target === $('tirai')) { tutup(); } });

    document.querySelectorAll('.tab').forEach(function (t) {
        t.addEventListener('click', function () {
            document.querySelectorAll('.tab').forEach(function (x) { x.classList.remove('aktif'); });
            t.classList.add('aktif');
            tab = t.dataset.s;
            muat();
        });
    });

    $('cari').addEventListener('input', function () { halaman = 1; gambar(); });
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
