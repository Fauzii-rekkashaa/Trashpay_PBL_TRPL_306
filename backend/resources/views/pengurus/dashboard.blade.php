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
    <title>Dashboard - TrashPay Pengurus</title>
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

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; }

        .periode { display: flex; align-items: center; gap: 8px; padding: 16px 24px; flex-wrap: wrap; }
        .periode button.tab { border: 0; background: transparent; color: #3C4A43; font-size: 13px; font-weight: 600; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-family: inherit; }
        .periode button.tab.aktif { background: #E4F4E7; color: #1B7A2E; }
        .periode .tgl { display: none; align-items: center; gap: 8px; margin-left: 8px; font-size: 13px; }
        .periode .tgl input { border: 1px solid #D5DCD8; border-radius: 8px; padding: 7px 10px; font-size: 13px; font-family: inherit; }
        .periode .label { margin-left: auto; font-size: 12.5px; color: #5E6B64; }

        .kartu { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 24px; }
        .stat { padding: 20px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .stat small { display: block; font-size: 13px; color: #3C4A43; margin-bottom: 8px; }
        .stat .v { font-size: 28px; font-weight: 600; }
        .stat .v.hijau { color: #1B7A2E; }
        .ikon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .i-hijau { background: #E4F4E7; color: #1B7A2E; }
        .i-biru { background: #DCEBFF; color: #1E7BE0; }
        .i-kuning { background: #FFF3CC; color: #8A6500; }

        .baris2 { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; margin-top: 24px; }
        .panel { padding: 20px 24px; }
        .panel h2 { margin: 0; font-size: 17px; font-weight: 600; }
        .panel .sub { margin: 4px 0 0; font-size: 12.5px; color: #5E6B64; }
        .kepala { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .kepala .hijau { color: #1B7A2E; font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap; }

        .grafik { margin-top: 14px; }
        .grafik svg { width: 100%; height: auto; display: block; }

        .bar { margin-top: 14px; }
        .bar .a { display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 600; margin-bottom: 5px; }
        .bar .l { height: 8px; background: #E9EEEB; border-radius: 6px; overflow: hidden; }
        .bar .l i { display: block; height: 100%; border-radius: 6px; }

        .baris3 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px; }
        .status { display: grid; gap: 12px; margin-top: 16px; }
        .status.t3 { grid-template-columns: repeat(3, 1fr); }
        .status.t4 { grid-template-columns: repeat(4, 1fr); }
        .kotak { border-radius: 8px; padding: 12px 14px; }
        .kotak small { display: block; font-size: 12.5px; margin-bottom: 4px; }
        .kotak .v { font-size: 22px; font-weight: 600; }
        .k-hijau { background: #E4F4E7; color: #14501F; }
        .k-kuning { background: #FFF6D6; color: #6B4E00; }
        .k-merah { background: #FFE3E5; color: #8A0F16; }
        .k-biru { background: #DCEBFF; color: #0B3F73; }

        .baris4 { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; margin-top: 24px; align-items: start; }
        .rekap { overflow: hidden; }
        .rekap .kepala { padding: 18px 16px 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; font-size: 12.5px; font-weight: 600; color: #3C4A43; padding: 12px 16px; text-align: right; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; }
        td { padding: 14px 16px; font-size: 14px; text-align: right; border-bottom: 1px solid #E3E8E5; }
        tr:last-child td { border-bottom: 0; }
        th:first-child, td:first-child { text-align: left; }
        td:first-child { font-weight: 600; font-size: 13px; }
        td.hijau { color: #1B7A2E; font-weight: 600; }
        .kosong { text-align: center; color: #5E6B64; font-size: 13.5px; padding: 28px 8px; }

        .akt { margin-top: 12px; }
        .akt .item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #E3E8E5; }
        .akt .item:last-child { border-bottom: 0; }
        .akt .titik { width: 8px; height: 8px; border-radius: 50%; margin-top: 7px; flex-shrink: 0; }
        .t-hijau { background: #237F32; }
        .t-biru { background: #1E7BE0; }
        .t-merah { background: #E5484D; }
        .akt .teks { font-size: 14px; line-height: 1.45; }
        .akt .meta { font-size: 12px; color: #5E6B64; margin-top: 3px; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1100px) {
            .side { display: none; }
            .kartu { grid-template-columns: 1fr 1fr; }
            .baris2, .baris3, .baris4 { grid-template-columns: 1fr; }
            .status.t4 { grid-template-columns: 1fr 1fr; }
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
            <a href="/dashboard" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Dashboard
            </a>
            <a href="/verifikasi-akun">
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
            <h1>Dashboard</h1>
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
            <div class="card periode">
                <button type="button" class="tab" data-p="hari">Hari Ini</button>
                <button type="button" class="tab aktif" data-p="minggu">Minggu Ini</button>
                <button type="button" class="tab" data-p="bulan">Bulan Ini</button>
                <button type="button" class="tab" data-p="tanggal">Pilih Tanggal</button>
                <span class="tgl" id="tgl">
                    <input type="date" id="dari" value="{{ $dari }}">
                    <span>s/d</span>
                    <input type="date" id="sampai" value="{{ $sampai }}">
                </span>
                <span class="label" id="label-periode">Periode: -</span>
            </div>

            <div class="kartu">
                <div class="card stat">
                    <div><small>Jumlah Warga</small><div class="v" id="k-warga">-</div></div>
                    <span class="ikon i-hijau"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M15 14.5c3 0 6 1.5 6 5"/></svg></span>
                </div>
                <div class="card stat">
                    <div><small>Jumlah Antrean</small><div class="v" id="k-antrean">-</div></div>
                    <span class="ikon i-biru"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M9 10h6M9 14h6"/></svg></span>
                </div>
                <div class="card stat">
                    <div><small>Jumlah Setoran</small><div class="v" id="k-setoran">-</div></div>
                    <span class="ikon i-kuning"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/></svg></span>
                </div>
                <div class="card stat">
                    <div><small>Jumlah Transaksi</small><div class="v" id="k-transaksi">-</div></div>
                    <span class="ikon i-hijau"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6"/></svg></span>
                </div>
                <div class="card stat">
                    <div><small>Total Berat Sampah (kg)</small><div class="v" id="k-berat">-</div></div>
                    <span class="ikon i-hijau"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 7h10l3 13H4L7 7zM9 7a3 3 0 016 0"/></svg></span>
                </div>
                <div class="card stat">
                    <div><small>Total Nilai Transaksi (Rp)</small><div class="v hijau" id="k-nilai">-</div></div>
                    <span class="ikon i-hijau"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/></svg></span>
                </div>
            </div>

            <div class="baris2">
                <div class="card panel">
                    <div class="kepala">
                        <div>
                            <h2>Setoran per Hari</h2>
                            <p class="sub" id="sub-grafik">Tren jumlah setoran masuk</p>
                        </div>
                        <span class="hijau" id="rata" style="color:#1B7A2E;font-size:12.5px;font-weight:600">Rata-rata: -</span>
                    </div>
                    <div class="grafik" id="grafik"></div>
                </div>

                <div class="card panel">
                    <h2>Berat Sampah per Jenis</h2>
                    <p class="sub">Distribusi berat terkumpul (kg)</p>
                    <div id="berat-jenis"></div>
                </div>
            </div>

            <div class="baris3">
                <div class="card panel">
                    <h2>Status Setoran</h2>
                    <div class="status t3">
                        <div class="kotak k-hijau"><small>Selesai</small><div class="v" id="ss-selesai">0</div></div>
                        <div class="kotak k-kuning"><small>Menunggu / Diperiksa</small><div class="v" id="ss-menunggu">0</div></div>
                        <div class="kotak k-merah"><small>Ditolak</small><div class="v" id="ss-ditolak">0</div></div>
                    </div>
                </div>
                <div class="card panel">
                    <h2>Status Antrean</h2>
                    <div class="status t4">
                        <div class="kotak k-kuning"><small>Menunggu</small><div class="v" id="sa-menunggu">0</div></div>
                        <div class="kotak k-biru"><small>Dipanggil</small><div class="v" id="sa-dipanggil">0</div></div>
                        <div class="kotak k-hijau"><small>Selesai</small><div class="v" id="sa-selesai">0</div></div>
                        <div class="kotak k-merah"><small>Dibatalkan</small><div class="v" id="sa-dibatalkan">0</div></div>
                    </div>
                </div>
            </div>

            <div class="baris4">
                <div class="card rekap">
                    <div class="kepala">
                        <h2 style="font-size:19px">Rekap per Jenis Sampah</h2>
                        <a href="#" class="hijau">Lihat Rekap Lengkap</a>
                    </div>
                    <table>
                        <thead>
                            <tr><th>Jenis Sampah</th><th>Jumlah Setoran</th><th>Total (kg)</th><th>Total (Rp)</th></tr>
                        </thead>
                        <tbody id="rekap"></tbody>
                    </table>
                </div>

                <div class="card panel">
                    <div class="kepala">
                        <h2 style="font-size:17px">Aktivitas Terbaru</h2>
                        <a href="#" class="hijau">Semua</a>
                    </div>
                    <div class="akt" id="aktivitas"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var periode = 'minggu';
    var WARNA = ['#1B7A2E', '#7CCB85', '#1B7A2E', '#7CCB85', '#F5B921'];

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function kg(n) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 }) + ' kg'; }
    function ang(n) { return Number(n).toLocaleString('id-ID'); }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 3500);
    }

    function niceStep(x) {
        if (x <= 1) { return 1; }
        var p = Math.pow(10, Math.floor(Math.log10(x)));
        var m = [1, 2, 5, 10];
        for (var i = 0; i < m.length; i++) { if (m[i] * p >= x) { return m[i] * p; } }
        return 10 * p;
    }

    function gambarGrafik(g) {
        var W = 560, H = 230, L = 36, R = 14, T = 14, B = 30;
        var iw = W - L - R, ih = H - T - B, n = g.nilai.length;
        var maks = Math.max.apply(null, g.nilai.concat([1]));
        var step = niceStep(maks / 3), atas = step * 3;
        var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Grafik setoran per hari">';

        for (var k = 0; k <= 3; k++) {
            var y = T + ih - (k * step / atas) * ih;
            s += '<line x1="' + L + '" y1="' + y + '" x2="' + (W - R) + '" y2="' + y + '" stroke="#D5DCD8" stroke-dasharray="' + (k === 0 ? '0' : '4 4') + '"/>';
            s += '<text x="' + (L - 8) + '" y="' + (y + 4) + '" font-size="11" fill="#5E6B64" text-anchor="end">' + (k * step) + '</text>';
        }

        var titik = g.nilai.map(function (v, i) {
            return { x: L + iw * (i + 0.5) / n, y: T + ih - (v / atas) * ih, v: v };
        });

        var garis = titik.map(function (p, i) { return (i ? 'L' : 'M') + p.x.toFixed(1) + ' ' + p.y.toFixed(1); }).join(' ');
        s += '<path d="' + garis + ' L' + titik[n - 1].x.toFixed(1) + ' ' + (T + ih) + ' L' + titik[0].x.toFixed(1) + ' ' + (T + ih) + ' Z" fill="#E4F4E7" opacity="0.8"/>';
        s += '<path d="' + garis + '" fill="none" stroke="#1B7A2E" stroke-width="2"/>';

        var lompat = Math.ceil(n / 10);
        titik.forEach(function (p, i) {
            s += '<circle cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="3.5" fill="#1B7A2E"><title>' + esc(g.label[i]) + ': ' + p.v + ' setoran</title></circle>';
            if (i % lompat === 0 || i === n - 1) {
                s += '<text x="' + p.x.toFixed(1) + '" y="' + (H - 8) + '" font-size="11" fill="' + (i === n - 1 ? '#1F2A24' : '#5E6B64') + '" font-weight="' + (i === n - 1 ? '700' : '400') + '" text-anchor="middle">' + esc(g.label[i]) + '</text>';
            }
        });

        $('grafik').innerHTML = s + '</svg>';
    }

    function isi(D) {
        $('label-periode').textContent = 'Periode: ' + D.periode;

        $('k-warga').textContent = ang(D.kartu.warga);
        $('k-antrean').textContent = ang(D.kartu.antrean);
        $('k-setoran').textContent = ang(D.kartu.setoran);
        $('k-transaksi').textContent = ang(D.kartu.transaksi);
        $('k-berat').textContent = kg(D.kartu.berat);
        $('k-nilai').textContent = rp(D.kartu.nilai);

        $('sub-grafik').textContent = 'Tren jumlah setoran masuk ' + D.grafik.hari + ' hari terakhir';
        $('rata').textContent = 'Rata-rata: ' + Number(D.grafik.rata).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' / hari';
        gambarGrafik(D.grafik);

        var bj = '';
        var terbesar = D.berat_per_jenis.length ? D.berat_per_jenis[0].kg : 1;
        D.berat_per_jenis.forEach(function (x, i) {
            bj += '<div class="bar"><div class="a"><span>' + esc(x.nama) + '</span><span>' + esc(kg(x.kg)) + '</span></div>'
                + '<div class="l"><i style="width:' + Math.max(3, x.kg / terbesar * 100).toFixed(1) + '%;background:' + WARNA[i % WARNA.length] + '"></i></div></div>';
        });
        $('berat-jenis').innerHTML = bj || '<div class="kosong">Belum ada transaksi selesai pada periode ini.</div>';

        $('ss-selesai').textContent = ang(D.status_setoran.selesai);
        $('ss-menunggu').textContent = ang(D.status_setoran.menunggu);
        $('ss-ditolak').textContent = ang(D.status_setoran.ditolak);
        $('sa-menunggu').textContent = ang(D.status_antrean.menunggu);
        $('sa-dipanggil').textContent = ang(D.status_antrean.dipanggil);
        $('sa-selesai').textContent = ang(D.status_antrean.selesai);
        $('sa-dibatalkan').textContent = ang(D.status_antrean.dibatalkan);

        var rk = '';
        D.rekap.forEach(function (x) {
            rk += '<tr><td>' + esc(x.nama) + '</td><td>' + ang(x.setoran) + '</td><td>' + esc(kg(x.kg)) + '</td><td class="hijau">' + esc(rp(x.rp)) + '</td></tr>';
        });
        $('rekap').innerHTML = rk || '<tr><td colspan="4" class="kosong">Belum ada transaksi selesai pada periode ini.</td></tr>';

        var ak = '';
        D.aktivitas.forEach(function (x) {
            ak += '<div class="item"><span class="titik t-' + esc(x.warna) + '"></span><div><div class="teks">' + x.html + '</div><div class="meta">' + esc(x.meta) + '</div></div></div>';
        });
        $('aktivitas').innerHTML = ak || '<div class="kosong">Belum ada aktivitas.</div>';

        var b = $('badge-verif');
        b.textContent = D.menunggu_verifikasi;
        b.style.display = D.menunggu_verifikasi > 0 ? 'inline-block' : 'none';
    }

    async function muat() {
        var u = new URLSearchParams({ periode: periode, dari: $('dari').value, sampai: $('sampai').value });
        try {
            var r = await fetch('/dashboard/data?' + u.toString(), {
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
            isi(j);
        } catch (e) {
            toast('Gagal memuat data.');
        }
    }

    document.querySelectorAll('.tab').forEach(function (t) {
        t.addEventListener('click', function () {
            document.querySelectorAll('.tab').forEach(function (x) { x.classList.remove('aktif'); });
            t.classList.add('aktif');
            periode = t.dataset.p;
            $('tgl').style.display = periode === 'tanggal' ? 'inline-flex' : 'none';
            muat();
        });
    });
    $('dari').addEventListener('change', muat);
    $('sampai').addEventListener('change', muat);

    muat();
</script>
</body>
</html>
