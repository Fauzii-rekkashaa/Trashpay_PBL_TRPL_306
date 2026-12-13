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
    <title>Rekapitulasi - TrashPay Pengurus</title>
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

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; overflow: hidden; margin-bottom: 24px; }

        /* filter */
        .filter { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; flex-wrap: wrap; }
        .preset { display: flex; gap: 8px; }
        .preset button { border: 1px solid #D5DCD8; background: #fff; color: #1F2A24; border-radius: 6px; padding: 7px 14px; font-size: 12.5px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .preset button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .rentang { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .rentang label { font-size: 13px; color: #5E6B64; }
        .rentang input[type=date] { border: 1px solid #D5DCD8; border-radius: 8px; padding: 8px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }
        .btn-terap { background: #237F32; color: #fff; border: 0; border-radius: 6px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-terap:hover { background: #1B6A29; }

        /* tab */
        .tabs { display: flex; gap: 8px; padding: 0 16px; border-bottom: 1px solid #E3E8E5; overflow-x: auto; }
        .tabs button { background: none; border: 0; border-bottom: 2px solid transparent; padding: 16px 16px 14px; font-size: 14.5px; font-weight: 600; color: #3C4A43; cursor: pointer; font-family: inherit; margin-bottom: -1px; white-space: nowrap; }
        .tabs button.aktif { color: #1B7A2E; border-bottom-color: #1B7A2E; }

        /* kartu ringkasan */
        .ringkas { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; padding: 16px; background: #F6F8F7; border-bottom: 1px solid #E3E8E5; }
        .kartu { background: #fff; border: 1px solid #E3E8E5; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .kartu small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 4px; }
        .kartu b { font-size: 24px; font-weight: 600; }
        .kartu b.hj { color: #1B7A2E; }
        .ikon { width: 38px; height: 38px; border-radius: 8px; background: #DDEFE0; color: #1B7A2E; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        .bungkus { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; }
        th.kanan, td.kanan { text-align: right; }
        td.tebal { font-weight: 600; }
        td.abu { color: #3C4A43; }
        td .hj { color: #1B7A2E; font-weight: 600; white-space: nowrap; }
        tbody tr:last-child td { border-bottom: 0; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-kuning { background: #FFF3CC; color: #8A6500; }
        .p-merah { background: #FFE3E5; color: #B3121C; }
        .p-abu { background: #ECEFED; color: #3C4A43; }

        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; flex-wrap: wrap; border-top: 1px solid #E3E8E5; }
        .kaki .ket { font-size: 13px; color: #5E6B64; }
        .hal { display: flex; gap: 8px; }
        .hal button { border: 1px solid #D5DCD8; background: #fff; color: #1F2A24; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .hal button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .hal button:disabled { opacity: .5; cursor: default; background: #F0F4F2; }

        .judul-kartu { display: flex; align-items: center; justify-content: space-between; padding: 16px; gap: 12px; flex-wrap: wrap; }
        .judul-kartu h2 { margin: 0; font-size: 18px; font-weight: 600; }
        .judul-kartu span { font-size: 13px; color: #5E6B64; }

        .galat { margin-bottom: 16px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 12px 16px; font-size: 14px; display: none; }
        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 30; max-width: 90vw; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .ringkas { grid-template-columns: 1fr; }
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
            <a href="/edukasi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h7a2 2 0 012 2v13a2 2 0 00-2-2H3V5zM21 5h-7a2 2 0 00-2 2v13a2 2 0 012-2h7V5z"/></svg>
                Edukasi
            </a>
            <a href="/rekapitulasi" class="aktif">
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
            <h1>Rekapitulasi</h1>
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
                <div class="filter">
                    <div class="preset" id="preset">
                        <button type="button" data-p="hari">Hari Ini</button>
                        <button type="button" data-p="minggu">Minggu Ini</button>
                        <button type="button" data-p="bulan" class="aktif">Bulan Ini</button>
                    </div>
                    <div class="rentang">
                        <label for="f-dari">Dari</label>
                        <input type="date" id="f-dari">
                        <label for="f-sampai">Sampai</label>
                        <input type="date" id="f-sampai">
                        <button type="button" class="btn-terap" id="btn-terap">Terapkan</button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="tabs" id="tabs">
                    <button type="button" data-t="warga" class="aktif">Warga</button>
                    <button type="button" data-t="antrean">Antrean</button>
                    <button type="button" data-t="setoran">Setoran</button>
                    <button type="button" data-t="penimbangan">Penimbangan</button>
                    <button type="button" data-t="transaksi">Transaksi</button>
                </div>

                <div class="ringkas" id="ringkas"></div>

                <div class="bungkus">
                    <table>
                        <thead id="kepala-tabel"></thead>
                        <tbody id="isi-tabel"><tr><td class="kosong">Memuat data...</td></tr></tbody>
                    </table>
                </div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 data</span>
                    <div class="hal" id="hal"></div>
                </div>
            </div>

            <div class="card">
                <div class="judul-kartu">
                    <h2>Rekap per Jenis Sampah</h2>
                    <span id="periode"></span>
                </div>
                <div class="bungkus">
                    <table>
                        <thead>
                            <tr>
                                <th>Jenis Sampah</th><th>Kategori</th>
                                <th class="kanan">Jumlah Setoran</th><th class="kanan">Total Berat (kg)</th>
                                <th class="kanan">Total Nilai (Rp)</th><th class="kanan">Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody id="isi-jenis"><tr><td colspan="6" class="kosong">Memuat data...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var PER = 10;
    var tab = 'warga';
    var dari = '', sampai = '';
    var DATA = null;
    var halaman = 1;
    var IKON = [
        '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/>',
        '<path d="M12 3v3M5 9h14l-1.5 11h-11L5 9zM9 9a3 3 0 006 0"/>',
        '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>'
    ];

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function num(n) { return Math.round(n).toLocaleString('id-ID'); }
    function rp(n) { return 'Rp ' + num(n); }
    function kg(n) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' kg'; }
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 4000);
    }

    function tampilGalat(pesan) {
        $('galat').textContent = pesan;
        $('galat').style.display = pesan ? 'block' : 'none';
    }

    /* ---------- periode ---------- */
    function atur(p) {
        var h = new Date(), a = new Date();
        if (p === 'minggu') { a.setDate(h.getDate() - ((h.getDay() + 6) % 7)); }
        if (p === 'bulan') { a = new Date(h.getFullYear(), h.getMonth(), 1); }
        dari = ymd(a);
        sampai = ymd(h);
        $('f-dari').value = dari;
        $('f-sampai').value = sampai;
        Array.prototype.forEach.call($('preset').children, function (b) {
            b.classList.toggle('aktif', b.dataset.p === p);
        });
        halaman = 1;
        muat();
    }

    /* ---------- tampilan ---------- */
    function pill(v) {
        var t = String(v).toLowerCase();
        var k = 'p-abu';
        if (['aktif', 'selesai'].indexOf(t) !== -1) { k = 'p-hijau'; }
        else if (['menunggu', 'diajukan', 'diperiksa', 'dipanggil'].indexOf(t) !== -1) { k = 'p-kuning'; }
        else if (['nonaktif', 'ditolak', 'batal', 'dibatalkan', 'dilewati'].indexOf(t) !== -1) { k = 'p-merah'; }
        return '<span class="pill ' + k + '"><i></i>' + esc(v) + '</span>';
    }

    function sel(f, v) {
        switch (f) {
            case 'angka': return num(v);
            case 'kg': return kg(v);
            case 'rp': return '<span class="hj">' + rp(v) + '</span>';
            case 'status': return pill(v);
            default: return esc(v);
        }
    }

    function gambarRingkas() {
        var h = '';
        DATA.kartu.forEach(function (k, i) {
            h += '<div class="kartu"><div><small>' + esc(k.label) + '</small><b' + (k.hijau ? ' class="hj"' : '') + '>' + esc(k.nilai) + '</b></div>'
                + '<span class="ikon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' + IKON[i] + '</svg></span></div>';
        });
        $('ringkas').innerHTML = h;
    }

    function gambarTabel() {
        var kol = DATA.kolom;
        var total = DATA.baris.length;
        var jumlahHal = Math.max(1, Math.ceil(total / PER));
        if (halaman > jumlahHal) { halaman = jumlahHal; }
        var awal = (halaman - 1) * PER;
        var tampil = DATA.baris.slice(awal, awal + PER);

        var th = '<tr>';
        kol.forEach(function (c) { th += '<th' + (c.a === 'kanan' ? ' class="kanan"' : '') + '>' + esc(c.t) + '</th>'; });
        $('kepala-tabel').innerHTML = th + '</tr>';

        if (!tampil.length) {
            $('isi-tabel').innerHTML = '<tr><td class="kosong" colspan="' + kol.length + '">Tidak ada data pada periode ini.</td></tr>';
        } else {
            var h = '';
            tampil.forEach(function (r) {
                h += '<tr>';
                kol.forEach(function (c) {
                    var kelas = (c.a === 'kanan' ? 'kanan ' : '') + (c.f === 'tebal' ? 'tebal' : (c.f === 'teks' ? 'abu' : ''));
                    h += '<td class="' + kelas + '">' + sel(c.f, r[c.k]) + '</td>';
                });
                h += '</tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        $('ket').textContent = total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + tampil.length) + ' dari ' + total + ' data'
            : 'Menampilkan 0 data';

        var p = '<button type="button" data-h="' + (halaman - 1) + '"' + (halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        for (var i = Math.max(1, halaman - 2); i <= Math.min(jumlahHal, halaman + 2); i++) {
            p += '<button type="button" data-h="' + i + '"' + (i === halaman ? ' class="aktif"' : '') + '>' + i + '</button>';
        }
        p += '<button type="button" data-h="' + (halaman + 1) + '"' + (halaman >= jumlahHal ? ' disabled' : '') + '>Berikutnya</button>';
        $('hal').innerHTML = p;
    }

    function gambarJenis() {
        $('periode').textContent = DATA.periode;
        if (!DATA.jenis.length) {
            $('isi-jenis').innerHTML = '<tr><td colspan="6" class="kosong">Belum ada setoran selesai pada periode ini.</td></tr>';
            return;
        }
        var h = '';
        DATA.jenis.forEach(function (j) {
            h += '<tr>'
                + '<td class="tebal">' + esc(j.nama) + '</td>'
                + '<td class="abu">' + esc(j.kategori) + '</td>'
                + '<td class="kanan">' + num(j.jumlah) + '</td>'
                + '<td class="kanan">' + kg(j.berat) + '</td>'
                + '<td class="kanan"><span class="hj">' + rp(j.nilai) + '</span></td>'
                + '<td class="kanan abu">' + Number(j.kontribusi).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%</td>'
                + '</tr>';
        });
        $('isi-jenis').innerHTML = h;
    }

    /* ---------- muat data ---------- */
    async function muat() {
        tampilGalat('');
        $('isi-tabel').innerHTML = '<tr><td class="kosong">Memuat data...</td></tr>';

        var url = '/rekapitulasi/data?tab=' + encodeURIComponent(tab)
            + '&dari=' + encodeURIComponent(dari) + '&sampai=' + encodeURIComponent(sampai);

        try {
            var r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            var j = {};
            try { j = await r.json(); } catch (e) {}
            if (r.status === 401 || r.status === 419) { location.href = '/masuk'; return; }
            if (!r.ok) {
                var pesan = j.message || ('Terjadi kesalahan (' + r.status + ').');
                if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' '); }
                throw new Error(pesan);
            }
            DATA = j;
            gambarRingkas();
            gambarTabel();
            gambarJenis();
        } catch (e) {
            tampilGalat(e.message);
            $('isi-tabel').innerHTML = '<tr><td class="kosong">Data tidak bisa ditampilkan.</td></tr>';
        }
    }

    $('preset').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-p]');
        if (b) { atur(b.dataset.p); }
    });

    $('btn-terap').addEventListener('click', function () {
        var d = $('f-dari').value, s = $('f-sampai').value;
        if (!d || !s) { tampilGalat('Isi tanggal "Dari" dan "Sampai" dulu.'); return; }
        if (s < d) { tampilGalat('Tanggal "Sampai" tidak boleh sebelum "Dari".'); return; }
        dari = d;
        sampai = s;
        Array.prototype.forEach.call($('preset').children, function (b) { b.classList.remove('aktif'); });
        halaman = 1;
        muat();
    });

    $('tabs').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-t]');
        if (!b || b.dataset.t === tab) { return; }
        tab = b.dataset.t;
        Array.prototype.forEach.call($('tabs').children, function (x) { x.classList.toggle('aktif', x === b); });
        halaman = 1;
        muat();
    });

    $('hal').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled || !DATA) { return; }
        halaman = parseInt(b.dataset.h, 10);
        gambarTabel();
    });

    atur('bulan');
</script>
</body>
</html>
