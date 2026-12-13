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
    <title>Jadwal dan Kuota - TrashPay Pengurus</title>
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
        .cari { position: relative; width: 256px; max-width: 100%; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; color: #1F2A24; }
        select.sel { border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }
        .btn-tambah { display: inline-flex; align-items: center; gap: 8px; background: #237F32; color: #fff; border: 0; border-radius: 8px; padding: 11px 16px; font-size: 13.5px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-tambah:hover { background: #1B6A29; }

        .bungkus { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        th.kanan, td.kanan { text-align: right; }
        th.tengah, td.aksi { text-align: center; }
        td.tgl { font-weight: 600; }
        td.b { font-weight: 700; }
        td.abu { color: #5E6B64; }
        td.sisa { font-weight: 700; color: #1B7A2E; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; white-space: normal; }

        .prog { display: flex; align-items: center; gap: 10px; }
        .trek { width: 100px; height: 8px; background: #E8ECEA; border-radius: 4px; overflow: hidden; }
        .trek i { display: block; height: 100%; border-radius: 4px; }
        .prog span { font-size: 12.5px; color: #5E6B64; min-width: 34px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-kuning { background: #FFF3CC; color: #8A6500; }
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
        .kotak.lebar { width: 512px; }
        .kotak .kepala { display: flex; align-items: center; justify-content: space-between; padding-bottom: 16px; border-bottom: 1px solid #E3E8E5; margin-bottom: 16px; }
        .kotak h3 { margin: 0; font-size: 20px; font-weight: 600; }
        .kotak p { margin: 0 0 8px; font-size: 14px; color: #5E6B64; }
        .x { background: none; border: 0; cursor: pointer; color: #1F2A24; padding: 6px; border-radius: 6px; display: flex; }
        .x:hover { background: #F0F4F2; }
        .kotak .tombol { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #E3E8E5; }
        .kotak .btn { padding: 10px 16px; font-size: 14px; }
        .baris2 { display: flex; gap: 12px; }
        .baris2 .fld { flex: 1; min-width: 0; }
        .fld { margin-bottom: 14px; }
        .fld label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .fld input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 11px 12px; font-size: 15px; font-family: inherit; color: #1F2A24; background: #fff; }
        .fld.salah input { border-color: #D92D20; }
        .fld.salah input:focus { outline: 2px solid #F5B5B0; border-color: #D92D20; }
        .fld .err { display: none; margin-top: 5px; font-size: 13px; color: #D92D20; }
        .fld.salah .err { display: block; }

        .ringkas { background: #F6F8F7; border: 1px solid #E3E8E5; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px; }
        .ringkas .dua { display: flex; gap: 24px; padding-bottom: 12px; border-bottom: 1px solid #E3E8E5; }
        .ringkas .dua > div { flex: 1; }
        .ringkas small { display: block; font-size: 13px; color: #5E6B64; margin-bottom: 3px; }
        .ringkas b { font-size: 15.5px; font-weight: 600; }
        .ringkas .satu { display: flex; justify-content: space-between; align-items: center; padding-top: 12px; font-size: 13px; color: #5E6B64; }
        .ringkas .satu b { font-size: 14px; color: #1F2A24; }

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
            <a href="/jenis-harga">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                Jenis dan Harga Sampah
            </a>
            <a href="/jadwal-kuota" class="aktif">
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
            <h1>Jadwal dan Kuota</h1>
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
                            <input type="text" id="cari" placeholder="Cari tanggal jadwal..." autocomplete="off">
                        </div>
                        <select class="sel" id="filter-status">
                            <option value="semua">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="penuh">Penuh</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <button type="button" class="btn-tambah" id="btn-tambah">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Jadwal
                    </button>
                </div>

                <div class="bungkus">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th><th>Jam Mulai</th><th>Jam Selesai</th>
                                <th class="kanan">Kuota</th><th class="kanan">Terisi</th><th class="kanan">Sisa</th>
                                <th>Progress Kuota</th><th>Status</th><th class="tengah">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="isi-tabel">
                            <tr><td colspan="9" class="kosong">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 jadwal</span>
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
    var SEMUA = [];
    var halaman = 1;
    var IKON_X = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    var LABEL = { aktif: 'Aktif', penuh: 'Penuh', nonaktif: 'Nonaktif' };
    var PILL = { aktif: 'p-hijau', penuh: 'p-kuning', nonaktif: 'p-merah' };
    var WARNA = { aktif: '#237F32', penuh: '#F5B800', nonaktif: '#C9D1CD' };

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
        var s = $('filter-status').value;
        return SEMUA.filter(function (x) {
            if (s !== 'semua' && x.status !== s) { return false; }
            return !q || x.label.toLowerCase().indexOf(q) !== -1;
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
            $('isi-tabel').innerHTML = '<tr><td colspan="9" class="kosong">Tidak ada jadwal pada daftar ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (x) {
                var nonaktif = x.status === 'nonaktif';
                h += '<tr>'
                    + '<td class="tgl">' + esc(x.label) + '</td>'
                    + '<td>' + esc(x.mulai) + '</td>'
                    + '<td>' + esc(x.selesai) + '</td>'
                    + '<td class="kanan b">' + x.kuota + '</td>'
                    + '<td class="kanan abu">' + x.terisi + '</td>'
                    + '<td class="kanan sisa">' + x.sisa + '</td>'
                    + '<td><div class="prog"><div class="trek"><i style="width:' + x.persen + '%;background:' + WARNA[x.status] + '"></i></div><span>' + x.persen + '%</span></div></td>'
                    + '<td><span class="pill ' + PILL[x.status] + '"><i></i>' + LABEL[x.status] + '</span></td>'
                    + '<td class="aksi">'
                    + '<button type="button" class="btn b-garis" data-a="kuota" data-id="' + x.id + '">Edit Kuota</button> '
                    + '<button type="button" class="btn b-garis" data-a="' + (nonaktif ? 'aktifkan' : 'nonaktifkan') + '" data-id="' + x.id + '">' + (nonaktif ? 'Aktifkan' : 'Nonaktifkan') + '</button>'
                    + '</td></tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' jadwal'
            : 'Menampilkan 0 jadwal';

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
            var j = await api('/jadwal-kuota/data');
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
    function buka(html, lebar) {
        $('kotak').className = 'kotak' + (lebar ? ' lebar' : '');
        $('kotak').innerHTML = html;
        $('tirai').style.display = 'flex';
    }

    function salahkan(kolom, pesan) {
        var f = $('w-' + kolom);
        if (!f) { return; }
        f.classList.add('salah');
        f.querySelector('.err').textContent = pesan;
    }
    function bersihkan(daftar) {
        daftar.forEach(function (k) { if ($('w-' + k)) { $('w-' + k).classList.remove('salah'); } });
        $('f-galat').style.display = 'none';
    }
    function galatServer(e) {
        if (e.errors) {
            Object.keys(e.errors).forEach(function (k) { salahkan(k, e.errors[k][0]); });
        } else {
            $('f-galat').textContent = e.message;
            $('f-galat').style.display = 'block';
        }
    }
    function kepala(judul) {
        return '<div class="kepala"><h3>' + judul + '</h3><button type="button" class="x" id="m-x" aria-label="Tutup">' + IKON_X + '</button></div>';
    }
    function hariIni() {
        var d = new Date();
        var p = function (n) { return (n < 10 ? '0' : '') + n; };
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    }

    function bukaTambah() {
        buka(kepala('Tambah Jadwal Penyetoran')
            + '<div class="galat-form" id="f-galat"></div>'
            + '<div class="fld" id="w-tanggal"><label for="f-tanggal">Tanggal</label><input id="f-tanggal" type="date" min="' + hariIni() + '"><div class="err"></div></div>'
            + '<div class="baris2">'
            + '<div class="fld" id="w-jam_mulai"><label for="f-mulai">Jam Mulai</label><input id="f-mulai" type="time"><div class="err"></div></div>'
            + '<div class="fld" id="w-jam_selesai"><label for="f-selesai">Jam Selesai</label><input id="f-selesai" type="time"><div class="err"></div></div>'
            + '</div>'
            + '<div class="fld" id="w-kuota"><label for="f-kuota">Kuota Antrean</label><input id="f-kuota" type="number" min="0" step="1" inputmode="numeric" value="0"><div class="err"></div></div>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button><button type="button" class="btn b-hijau" id="m-simpan">Simpan Jadwal</button></div>', true);
        $('m-batal').onclick = tutup;
        $('m-x').onclick = tutup;

        $('m-simpan').onclick = async function () {
            bersihkan(['tanggal', 'jam_mulai', 'jam_selesai', 'kuota']);
            var tgl = $('f-tanggal').value, mulai = $('f-mulai').value, selesai = $('f-selesai').value;
            var kuota = parseInt($('f-kuota').value, 10);
            var ada = false;
            if (!tgl) { salahkan('tanggal', 'Tanggal wajib diisi'); ada = true; }
            else if (tgl < hariIni()) { salahkan('tanggal', 'Tanggal tidak boleh sebelum hari ini'); ada = true; }
            if (!mulai) { salahkan('jam_mulai', 'Jam mulai wajib diisi'); ada = true; }
            if (!selesai) { salahkan('jam_selesai', 'Jam selesai wajib diisi'); ada = true; }
            else if (mulai && selesai <= mulai) { salahkan('jam_selesai', 'Jam selesai harus setelah jam mulai'); ada = true; }
            if (!(kuota > 0)) { salahkan('kuota', 'Kuota harus lebih dari 0'); ada = true; }
            if (ada) { return; }

            $('m-simpan').disabled = true;
            try {
                var r = await api('/jadwal-kuota', {
                    method: 'POST',
                    body: JSON.stringify({ tanggal: tgl, jam_mulai: mulai, jam_selesai: selesai, kuota: kuota })
                });
                tutup();
                toast(r.message);
                muat();
            } catch (e) {
                galatServer(e);
                $('m-simpan').disabled = false;
            }
        };
    }

    function bukaKuota(x) {
        buka(kepala('Edit Kuota Antrean')
            + '<div class="galat-form" id="f-galat"></div>'
            + '<div class="ringkas">'
            + '<div class="dua"><div><small>Tanggal</small><b>' + esc(x.label) + '</b></div>'
            + '<div><small>Jam</small><b>' + esc(x.mulai) + ' &ndash; ' + esc(x.selesai) + ' WIB</b></div></div>'
            + '<div class="satu"><span>Status Pengisian</span><b>Terisi ' + x.terisi + ' dari ' + x.kuota + '</b></div>'
            + '</div>'
            + '<div class="fld" id="w-kuota"><label for="f-kuota">Kuota Antrean</label><input id="f-kuota" type="number" min="0" step="1" inputmode="numeric" value="' + x.kuota + '"><div class="err"></div></div>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button><button type="button" class="btn b-hijau" id="m-simpan">Simpan</button></div>', false);
        $('m-batal').onclick = tutup;
        $('m-x').onclick = tutup;

        $('m-simpan').onclick = async function () {
            bersihkan(['kuota']);
            var kuota = parseInt($('f-kuota').value, 10);
            if (!(kuota > 0)) { salahkan('kuota', 'Kuota harus lebih dari 0'); return; }
            if (kuota < x.terisi) { salahkan('kuota', 'Kuota tidak boleh kurang dari jumlah antrean yang sudah terisi'); return; }

            $('m-simpan').disabled = true;
            try {
                var r = await api('/jadwal-kuota/' + x.id + '/kuota', { method: 'POST', body: JSON.stringify({ kuota: kuota }) });
                tutup();
                toast(r.message);
                muat();
            } catch (e) {
                galatServer(e);
                $('m-simpan').disabled = false;
            }
        };
    }

    function bukaStatus(x, aksi) {
        var non = aksi === 'nonaktifkan';
        buka(kepala(non ? 'Nonaktifkan jadwal ini?' : 'Aktifkan jadwal ini?')
            + '<p><b>' + esc(x.label) + '</b> (' + esc(x.mulai) + ' &ndash; ' + esc(x.selesai) + ')<br>'
            + (non ? 'Jadwal ditandai Nonaktif. Data antrean yang sudah ada tidak dihapus.' : 'Jadwal kembali berstatus Aktif.') + '</p>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn ' + (non ? 'b-merah' : 'b-hijau') + '" id="m-ya">' + (non ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan') + '</button></div>', false);
        $('m-batal').onclick = tutup;
        $('m-x').onclick = tutup;
        $('m-ya').onclick = async function () {
            $('m-ya').disabled = true;
            try {
                var r = await api('/jadwal-kuota/' + x.id + '/status', { method: 'POST', body: JSON.stringify({ aksi: aksi }) });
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
        if (b.dataset.a === 'kuota') { bukaKuota(x); } else { bukaStatus(x, b.dataset.a); }
    });

    $('btn-tambah').addEventListener('click', bukaTambah);
    $('tirai').addEventListener('click', function (e) { if (e.target === $('tirai')) { tutup(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { tutup(); } });
    $('cari').addEventListener('input', function () { halaman = 1; gambar(); });
    $('filter-status').addEventListener('change', function () { halaman = 1; gambar(); });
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
