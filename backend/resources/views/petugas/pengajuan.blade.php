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
    <title>Pengajuan Setoran - TrashPay Petugas</title>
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
        .nav a .lencana { margin-left: auto; background: #237F32; color: #fff; border-radius: 12px; font-size: 12px; padding: 2px 8px; }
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

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; }
        .filter { display: flex; align-items: center; gap: 18px; padding: 16px 20px; flex-wrap: wrap; }
        .cari { position: relative; flex: 0 1 320px; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 11px 12px 11px 38px; font-size: 14px; font-family: inherit; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .filter .kanan { margin-left: auto; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        .filter label { font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .filter select, .filter input[type=date] { border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px; font-size: 14px; background: #fff; color: #1F2A24; font-family: inherit; }

        .tabel { margin-top: 24px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12.5px; color: #5E6B64; font-weight: 600; padding: 14px 12px; background: #F6F8F7; border-bottom: 1px solid #E3E8E5; }
        th:first-child, td:first-child { padding-left: 20px; }
        th:last-child, td:last-child { padding-right: 20px; text-align: right; }
        td { padding: 14px 12px; border-bottom: 1px solid #E3E8E5; font-size: 14.5px; vertical-align: middle; }
        td.kode { font-weight: 600; }
        td.warga { font-weight: 600; }
        td.abu { color: #3C4A43; }
        td.no { font-weight: 600; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 11px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-diajukan, .p-menunggu_antrean, .p-diperiksa { background: #FFF3CC; color: #8A6500; }
        .p-dipanggil { background: #DCEBFF; color: #0B5CBF; }
        .p-selesai { background: #DDF3E1; color: #1B7A2E; }
        .p-ditolak { background: #FFE3E5; color: #B3121C; }

        .btn-periksa { display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 600; text-decoration: none; }
        .btn-periksa.isi { background: #237F32; color: #fff; border: 1px solid #237F32; }
        .btn-periksa.garis { background: #fff; color: #1F2A24; border: 1px solid #D5DCD8; }

        .kosong { text-align: center; color: #5E6B64; padding: 32px 0; }
        .kaki { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; font-size: 12.5px; color: #5E6B64; }
        .kaki button { border: 0; background: #EDF1EF; border-radius: 8px; padding: 8px 14px; font-size: 12.5px; font-weight: 600; color: #3C4A43; margin-left: 6px; font-family: inherit; }
        .kaki button.h { background: #237F32; color: #fff; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .tabel { overflow-x: auto; }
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
            <a href="/antrean">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M15 14.5c3 0 6 1.5 6 5"/></svg>
                Antrean <span class="lencana">{{ $menunggu }}</span>
            </a>
            <a href="/pengajuan-setoran" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/></svg>
                Pengajuan Setoran
            </a>
            <a href="/harga-sampah">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                Harga Sampah
            </a>
            <a href="/riwayat-transaksi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6"/></svg>
                Riwayat Transaksi
            </a>
        </nav>
        <div class="side-foot">
            <div><b>Bank Sampah Plamo Garden</b>Operasional: 08:00 &ndash; 16:00 WIB</div>
        </div>
    </aside>

    <div class="main">
        <header class="top">
            <h1>Pengajuan Setoran</h1>
            <div class="user">
                <span class="avatar">{{ $inisial }}</span>
                <span>{{ $nama }}</span>
                <span class="peran">Petugas Bank Sampah</span>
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
            <div class="card filter">
                <div class="cari">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                    <input type="text" id="cari" placeholder="Cari ID setoran, nama warga, no. antrean">
                </div>
                <div class="kanan">
                    <label>
                        Status:
                        <select id="status">
                            <option value="semua">Semua Status</option>
                            <option value="diajukan">Diajukan</option>
                            <option value="menunggu_antrean">Menunggu Antrean</option>
                            <option value="dipanggil">Dipanggil</option>
                            <option value="diperiksa">Diperiksa</option>
                            <option value="selesai">Selesai</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </label>
                    <label>
                        Tanggal:
                        <input type="date" id="tanggal">
                    </label>
                </div>
            </div>

            <div class="card tabel">
                <table>
                    <thead>
                    <tr>
                        <th>ID Setoran</th>
                        <th>Nama Warga</th>
                        <th>Jenis Sampah</th>
                        <th>Jadwal</th>
                        <th>No. Antrean</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="baris"></tbody>
                </table>
                <div class="kaki">
                    <span id="info-jumlah">Menampilkan 0 pengajuan</span>
                    <div><button type="button">Sebelumnya</button><button type="button" class="h">1</button><button type="button">Berikutnya</button></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var LABEL = {
        diajukan: 'Diajukan', menunggu_antrean: 'Menunggu Antrean', dipanggil: 'Dipanggil',
        diperiksa: 'Diperiksa', selesai: 'Selesai', ditolak: 'Ditolak'
    };
    var AKTIF = ['diajukan', 'menunggu_antrean', 'dipanggil', 'diperiksa'];
    var semua = [];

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

    async function api(url) {
        var r = await fetch(url, {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }
        });
        var j = {};
        try { j = await r.json(); } catch (e) {}
        if (r.status === 401 || r.status === 419) { location.href = '/masuk'; throw new Error('Sesi habis.'); }
        if (!r.ok) { throw new Error(j.message || ('Terjadi kesalahan (' + r.status + ').')); }
        return j;
    }

    async function muat() {
        try {
            var q = $('tanggal').value ? '?tanggal=' + encodeURIComponent($('tanggal').value) : '';
            var d = await api('/pengajuan-setoran/data' + q);
            semua = d.setoran;
            gambar();
        } catch (e) {
            toast(e.message);
        }
    }

    function gambar() {
        var kata = $('cari').value.trim().toLowerCase();
        var st = $('status').value;

        var tampil = semua.filter(function (a) {
            if (st !== 'semua' && a.status !== st) { return false; }
            if (!kata) { return true; }
            return a.kode.toLowerCase().indexOf(kata) > -1
                || a.nama.toLowerCase().indexOf(kata) > -1
                || a.nomor.toLowerCase().indexOf(kata) > -1;
        });

        var b = '';
        tampil.forEach(function (a) {
            var kelas = AKTIF.indexOf(a.status) > -1 ? 'isi' : 'garis';
            b += '<tr>'
                + '<td class="kode">' + esc(a.kode) + '</td>'
                + '<td class="warga">' + esc(a.nama) + '</td>'
                + '<td>' + esc(a.jenis) + '</td>'
                + '<td class="abu">' + esc(a.jadwal) + '</td>'
                + '<td class="no">' + esc(a.nomor) + '</td>'
                + '<td><span class="pill p-' + a.status + '"><i></i>' + LABEL[a.status] + '</span></td>'
                + '<td><a class="btn-periksa ' + kelas + '" href="/setoran/' + a.id + '/pemeriksaan">'
                + '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6"/></svg>'
                + 'Periksa</a></td>'
                + '</tr>';
        });
        $('baris').innerHTML = b || '<tr><td colspan="7" class="kosong">Tidak ada pengajuan setoran.</td></tr>';
        $('info-jumlah').textContent = 'Menampilkan ' + tampil.length + ' dari ' + semua.length + ' pengajuan';
    }

    $('cari').addEventListener('input', gambar);
    $('status').addEventListener('change', gambar);
    $('tanggal').addEventListener('change', muat);

    $('tanggal').value = new Date().toLocaleDateString('en-CA');
    muat();
</script>
</body>
</html>
