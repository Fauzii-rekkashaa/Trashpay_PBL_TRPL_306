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
    <title>Riwayat Transaksi - TrashPay Petugas</title>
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

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; overflow: hidden; }
        .filter { display: flex; align-items: center; gap: 16px; padding: 16px; flex-wrap: wrap; }
        .cari { position: relative; width: 288px; max-width: 100%; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; color: #1F2A24; }
        .sisi { margin-left: auto; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .sisi label { font-size: 13px; font-weight: 600; }
        .sisi input, .sisi select { border: 1px solid #D5DCD8; border-radius: 8px; padding: 9px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        .sisi .gap { width: 6px; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }

        .kartu-tabel { margin-top: 24px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; }
        th.kanan, td.kanan { text-align: right; }
        td.abu { color: #5E6B64; }
        td.nama { font-weight: 600; }
        td.nilai { font-weight: 600; }
        td a { color: #1B7A2E; text-decoration: none; font-weight: 600; }
        td a:hover { text-decoration: underline; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-merah { background: #FFE3E5; color: #B3121C; }

        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; flex-wrap: wrap; }
        .kaki .ket { font-size: 13px; color: #5E6B64; }
        .hal { display: flex; gap: 8px; }
        .hal button { border: 1px solid #D5DCD8; background: #F0F4F2; color: #3C4A43; border-radius: 8px; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .hal button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .hal button:disabled { opacity: .5; cursor: default; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .sisi { margin-left: 0; }
            .tabel-bungkus { overflow-x: auto; }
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
            <a href="/pengajuan-setoran">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/></svg>
                Pengajuan Setoran
            </a>
            <a href="/harga-sampah">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                Harga Sampah
            </a>
            <a href="/riwayat-transaksi" class="aktif">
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
            <h1>Riwayat Transaksi</h1>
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
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    <input type="text" id="cari" placeholder="Cari nama warga atau ID transaksi" autocomplete="off">
                </div>
                <div class="sisi">
                    <label for="dari">Dari:</label>
                    <input type="date" id="dari" value="{{ $dari }}">
                    <span class="gap"></span>
                    <label for="sampai">Sampai:</label>
                    <input type="date" id="sampai" value="{{ $sampai }}">
                    <span class="gap"></span>
                    <label for="status">Status:</label>
                    <select id="status">
                        <option value="semua">Semua Status</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
            </div>

            <div class="card kartu-tabel">
                <div class="tabel-bungkus">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Transaksi</th>
                                <th>Nama Warga</th>
                                <th>Jenis Sampah</th>
                                <th class="kanan">Berat (kg)</th>
                                <th class="kanan">Nilai (Rp)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="isi-tabel">
                            <tr><td colspan="7" class="kosong">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 transaksi</span>
                    <div class="hal" id="hal"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var PER = 10;
    var SEMUA = [];
    var halaman = 1;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function kg(n) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 }) + ' kg'; }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 3500);
    }

    function disaring() {
        var q = $('cari').value.trim().toLowerCase();
        return SEMUA.filter(function (x) {
            return !q || x.nama.toLowerCase().indexOf(q) !== -1 || x.kode.toLowerCase().indexOf(q) !== -1;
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
            $('isi-tabel').innerHTML = '<tr><td colspan="7" class="kosong">Tidak ada transaksi pada filter ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (x) {
                var selesai = x.status === 'selesai';
                h += '<tr>'
                    + '<td class="abu">' + esc(x.tanggal) + '</td>'
                    + '<td><a href="' + esc(x.url) + '">' + esc(x.kode) + '</a></td>'
                    + '<td class="nama">' + esc(x.nama) + '</td>'
                    + '<td>' + esc(x.jenis) + '</td>'
                    + '<td class="kanan abu">' + esc(kg(x.berat)) + '</td>'
                    + '<td class="kanan nilai">' + esc(rp(x.nilai)) + '</td>'
                    + '<td><span class="pill ' + (selesai ? 'p-hijau' : 'p-merah') + '"><i></i>' + (selesai ? 'Selesai' : 'Ditolak') + '</span></td>'
                    + '</tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' transaksi'
            : 'Menampilkan 0 transaksi';

        var p = '<button type="button" data-h="' + (halaman - 1) + '"' + (halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        var dari = Math.max(1, halaman - 2), sampai = Math.min(jumlahHal, halaman + 2);
        for (var i = dari; i <= sampai; i++) {
            p += '<button type="button" data-h="' + i + '"' + (i === halaman ? ' class="aktif"' : '') + '>' + i + '</button>';
        }
        p += '<button type="button" data-h="' + (halaman + 1) + '"' + (halaman >= jumlahHal ? ' disabled' : '') + '>Berikutnya</button>';
        $('hal').innerHTML = p;
    }

    async function muat() {
        var u = new URLSearchParams({ dari: $('dari').value, sampai: $('sampai').value, status: $('status').value });
        try {
            var r = await fetch('/riwayat-transaksi/data?' + u.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (r.status === 401 || r.status === 419) { location.href = '/masuk'; return; }
            var j = await r.json();
            if (!r.ok) {
                var pesan = j.message || 'Terjadi kesalahan.';
                if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0]; }
                toast(pesan);
                return;
            }
            SEMUA = j.data;
            halaman = 1;
            gambar();
        } catch (e) {
            toast('Gagal memuat data.');
        }
    }

    $('cari').addEventListener('input', function () { halaman = 1; gambar(); });
    $('dari').addEventListener('change', muat);
    $('sampai').addEventListener('change', muat);
    $('status').addEventListener('change', muat);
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
