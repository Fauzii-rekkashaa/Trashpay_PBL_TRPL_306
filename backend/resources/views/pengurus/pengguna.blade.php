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
    <title>Data Pengguna - TrashPay Pengurus</title>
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
        .tabs { display: flex; gap: 8px; }
        .tab { border: 0; background: transparent; color: #3C4A43; font-size: 13px; font-weight: 600; padding: 9px 14px; border-radius: 8px; cursor: pointer; font-family: inherit; }
        .tab.aktif { background: #E4F4E7; color: #14501F; }
        .kanan-alat { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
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
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; }
        td.nama { font-weight: 600; }
        td.abu { color: #3C4A43; }
        th.tengah, td.aksi { text-align: center; }
        td.aksi { white-space: nowrap; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-merah { background: #FFE3E5; color: #B3121C; }

        .btn { border-radius: 6px; padding: 7px 12px; font-size: 12.5px; font-weight: 600; cursor: pointer; font-family: inherit; border: 1px solid transparent; }
        .b-garis { background: #fff; color: #1F2A24; border-color: #D5DCD8; }
        .b-hijau { background: #237F32; color: #fff; }
        .b-merah { background: #D92D20; color: #fff; }
        .btn:disabled { opacity: .45; cursor: default; }

        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; flex-wrap: wrap; }
        .kaki .ket { font-size: 13px; color: #5E6B64; }
        .hal { display: flex; gap: 8px; }
        .hal button { border: 1px solid #D5DCD8; background: #F0F4F2; color: #3C4A43; border-radius: 8px; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .hal button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .hal button:disabled { opacity: .5; cursor: default; }

        .tirai { position: fixed; inset: 0; background: rgba(31, 42, 36, .45); display: none; align-items: center; justify-content: center; z-index: 20; padding: 16px; overflow-y: auto; }
        .kotak { background: #fff; border-radius: 12px; width: 460px; max-width: 100%; padding: 24px; }
        .kotak h3 { margin: 0 0 4px; font-size: 18px; }
        .kotak p { margin: 0 0 16px; font-size: 14px; color: #5E6B64; }
        .kotak .tombol { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        .kotak .btn { padding: 10px 16px; font-size: 14px; }
        .fld { margin-top: 12px; }
        .fld label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .fld label small { font-weight: 400; color: #5E6B64; }
        .fld input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px; font-size: 14.5px; font-family: inherit; color: #1F2A24; }
        .galat-form { display: none; margin-top: 12px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 10px 12px; font-size: 13.5px; }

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
            <a href="/data-pengguna" class="aktif">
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
            <h1>Data Pengguna</h1>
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
                        <button type="button" class="tab aktif" data-p="warga">Warga</button>
                        <button type="button" class="tab" data-p="petugas">Petugas</button>
                        <button type="button" class="tab" data-p="pengurus">Pengurus</button>
                    </div>
                    <div class="kanan-alat">
                        <div class="cari">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                            <input type="text" id="cari" placeholder="Cari nama, email, atau no. HP" autocomplete="off">
                        </div>
                        <select class="sel" id="filter-status">
                            <option value="semua">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                        <button type="button" class="btn-tambah" id="btn-tambah">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M19 8v6M16 11h6"/></svg>
                            <span id="teks-tambah">Tambah Pengguna</span>
                        </button>
                    </div>
                </div>

                <div class="bungkus">
                    <table>
                        <thead id="kepala-tabel"></thead>
                        <tbody id="isi-tabel">
                            <tr><td colspan="6" class="kosong">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 pengguna</span>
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
    var peran = 'warga';
    var SEMUA = [];
    var halaman = 1;

    var NAMA = {
        warga:    { kolom: 'Nama',          tambah: 'Tambah Pengguna', hitung: 'pengguna' },
        petugas:  { kolom: 'Nama Petugas',  tambah: 'Tambah Petugas',  hitung: 'petugas' },
        pengurus: { kolom: 'Nama Pengurus', tambah: 'Tambah Pengurus', hitung: 'pengurus' }
    };

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function hp(n) {
        var d = String(n || '').replace(/\D/g, '');
        return d.length >= 10 ? d.slice(0, 4) + '-' + d.slice(4, 8) + '-' + d.slice(8) : (d || '-');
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
            if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' '); }
            throw new Error(pesan);
        }
        return j;
    }

    function disaring() {
        var q = $('cari').value.trim().toLowerCase();
        var st = $('filter-status').value;
        return SEMUA.filter(function (x) {
            if (st !== 'semua' && x.status !== st) { return false; }
            return !q || x.nama.toLowerCase().indexOf(q) !== -1 || x.email.toLowerCase().indexOf(q) !== -1 || String(x.no_hp).indexOf(q.replace(/\D/g, '') || '\u0000') !== -1;
        });
    }

    function gambarKepala() {
        var h = '<tr><th>' + NAMA[peran].kolom + '</th><th>Email</th><th>No. HP</th>'
            + (peran === 'warga' ? '<th>Role</th>' : '')
            + '<th>Status</th><th class="tengah">Aksi</th></tr>';
        $('kepala-tabel').innerHTML = h;
        $('teks-tambah').textContent = NAMA[peran].tambah;
    }

    function gambar() {
        var daftar = disaring();
        var total = daftar.length;
        var jumlahHal = Math.max(1, Math.ceil(total / PER));
        if (halaman > jumlahHal) { halaman = jumlahHal; }
        var awal = (halaman - 1) * PER;
        var tampil = daftar.slice(awal, awal + PER);
        var kolom = peran === 'warga' ? 7 : 6;

        if (!tampil.length) {
            $('isi-tabel').innerHTML = '<tr><td colspan="' + kolom + '" class="kosong">Tidak ada data pada daftar ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (x) {
                var aktif = x.status === 'aktif';
                h += '<tr>'
                    + '<td class="nama">' + esc(x.nama) + '</td>'
                    + '<td class="abu">' + esc(x.email) + '</td>'
                    + '<td>' + esc(hp(x.no_hp)) + '</td>'
                    + (peran === 'warga' ? '<td>Warga</td>' : '')
                    + '<td><span class="pill ' + (aktif ? 'p-hijau' : 'p-merah') + '"><i></i>' + (aktif ? 'Aktif' : 'Nonaktif') + '</span></td>'
                    + '<td class="aksi">'
                    + '<button type="button" class="btn b-garis" data-a="edit" data-id="' + x.id + '">Edit</button> '
                    + '<button type="button" class="btn b-garis" data-a="' + (aktif ? 'nonaktifkan' : 'aktifkan') + '" data-id="' + x.id + '"' + (x.saya ? ' disabled title="Tidak bisa untuk akunmu sendiri"' : '') + '>' + (aktif ? 'Nonaktifkan' : 'Aktifkan') + '</button> '
                    + '<button type="button" class="btn b-merah" data-a="hapus" data-id="' + x.id + '"' + (x.saya ? ' disabled title="Tidak bisa untuk akunmu sendiri"' : '') + '>Hapus</button>'
                    + '</td></tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' ' + NAMA[peran].hitung
            : 'Menampilkan 0 ' + NAMA[peran].hitung;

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
            var j = await api('/data-pengguna/data?role=' + peran);
            SEMUA = j.data;
            gambarKepala();
            gambar();
        } catch (e) {
            SEMUA = [];
            gambarKepala();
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

    // ---------- formulir tambah / edit ----------
    function bukaForm(x) {
        var edit = !!x;
        var judul = edit ? 'Edit Akun' : NAMA[peran].tambah;
        buka('<h3>' + esc(judul) + '</h3><p>' + (edit ? 'Ubah data akun. NIK tidak bisa diubah.' : 'Akun baru langsung aktif.') + '</p>'
            + '<div class="fld"><label for="f-nama">Nama Lengkap</label><input id="f-nama" maxlength="100" value="' + esc(edit ? x.nama : '') + '"></div>'
            + '<div class="fld"><label for="f-email">Email</label><input id="f-email" type="email" maxlength="150" value="' + esc(edit ? x.email : '') + '"></div>'
            + '<div class="fld"><label for="f-hp">No. HP</label><input id="f-hp" inputmode="numeric" maxlength="20" value="' + esc(edit ? x.no_hp : '') + '"></div>'
            + (edit ? '' : '<div class="fld"><label for="f-nik">NIK <small>(16 angka)</small></label><input id="f-nik" inputmode="numeric" maxlength="20"></div>')
            + '<div class="fld"><label for="f-alamat">Alamat <small>(opsional)</small></label><input id="f-alamat" maxlength="255" value="' + esc(edit ? x.alamat : '') + '"></div>'
            + '<div class="fld"><label for="f-sandi">' + (edit ? 'Kata Sandi Baru <small>(kosongkan jika tidak diubah)</small>' : 'Kata Sandi <small>(minimal 8 karakter)</small>') + '</label><input id="f-sandi" type="password" autocomplete="new-password" maxlength="72"></div>'
            + '<div class="galat-form" id="f-galat"></div>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn b-hijau" id="m-simpan">Simpan</button></div>');

        $('m-batal').onclick = tutup;
        $('m-simpan').onclick = async function () {
            var badan = {
                name: $('f-nama').value, email: $('f-email').value, no_hp: $('f-hp').value,
                alamat: $('f-alamat').value, password: $('f-sandi').value
            };
            if (!edit) { badan.role = peran; badan.nik = $('f-nik').value; }

            $('m-simpan').disabled = true;
            $('f-galat').style.display = 'none';
            try {
                var r = await api(edit ? '/data-pengguna/' + x.id + '/ubah' : '/data-pengguna', { method: 'POST', body: JSON.stringify(badan) });
                tutup();
                toast(r.message);
                muat();
            } catch (e) {
                $('f-galat').textContent = e.message;
                $('f-galat').style.display = 'block';
                $('m-simpan').disabled = false;
            }
        };
    }

    // ---------- konfirmasi nonaktifkan / aktifkan / hapus ----------
    function bukaKonfirmasi(x, jenis) {
        var teks = {
            nonaktifkan: ['Nonaktifkan akun ini?', 'tidak bisa masuk sampai diaktifkan kembali.', 'Ya, Nonaktifkan', 'b-merah'],
            aktifkan:    ['Aktifkan akun ini?', 'akan bisa masuk kembali.', 'Ya, Aktifkan', 'b-hijau'],
            hapus:       ['Hapus akun ini?', 'dihapus permanen dan tidak bisa dikembalikan.', 'Ya, Hapus', 'b-merah']
        }[jenis];

        buka('<h3>' + teks[0] + '</h3>'
            + '<p><b>' + esc(x.nama) + '</b> (' + esc(x.email) + ')<br>Akun ini ' + teks[1] + '</p>'
            + '<div class="tombol"><button type="button" class="btn b-garis" id="m-batal">Batal</button>'
            + '<button type="button" class="btn ' + teks[3] + '" id="m-ya">' + teks[2] + '</button></div>');

        $('m-batal').onclick = tutup;
        $('m-ya').onclick = async function () {
            $('m-ya').disabled = true;
            try {
                var url = jenis === 'hapus' ? '/data-pengguna/' + x.id + '/hapus' : '/data-pengguna/' + x.id + '/status';
                var badan = jenis === 'hapus' ? {} : { aksi: jenis };
                var r = await api(url, { method: 'POST', body: JSON.stringify(badan) });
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
        if (!b || b.disabled) { return; }
        var x = cari(b.dataset.id);
        if (!x) { return; }
        if (b.dataset.a === 'edit') { bukaForm(x); } else { bukaKonfirmasi(x, b.dataset.a); }
    });

    $('btn-tambah').addEventListener('click', function () { bukaForm(null); });
    $('tirai').addEventListener('click', function (e) { if (e.target === $('tirai')) { tutup(); } });

    document.querySelectorAll('.tab').forEach(function (t) {
        t.addEventListener('click', function () {
            document.querySelectorAll('.tab').forEach(function (x) { x.classList.remove('aktif'); });
            t.classList.add('aktif');
            peran = t.dataset.p;
            $('cari').value = '';
            $('filter-status').value = 'semua';
            halaman = 1;
            muat();
        });
    });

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
