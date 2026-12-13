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
    <title>Monitoring Aktivitas - TrashPay Pengurus</title>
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

        .ringkas { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .kartu { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; padding: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .kartu small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 6px; }
        .kartu b { font-size: 28px; font-weight: 600; line-height: 1; }
        .kartu b.merah { color: #D92D20; }
        .ikon { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .i-hijau { background: #DDEFE0; color: #1B7A2E; }
        .i-biru { background: #DCEBFF; color: #1D5FC4; }
        .i-merah { background: #FFE3E5; color: #D92D20; }

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; overflow: hidden; }
        .alat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; flex-wrap: wrap; border-bottom: 1px solid #E3E8E5; }
        .kiri-alat, .kanan-alat { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .kanan-alat label { font-size: 13px; font-weight: 600; color: #3C4A43; }
        .cari { position: relative; width: 256px; max-width: 100%; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        .cari input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; color: #1F2A24; }
        select.sel { border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        input[type=date] { border: 1px solid #D5DCD8; border-radius: 8px; padding: 9px 12px; font-size: 14px; font-family: inherit; color: #1F2A24; background: #fff; }
        input:focus, select:focus { outline: 2px solid #9ED3A8; border-color: #237F32; }

        .bungkus { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: left; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; border-bottom: 1px solid #E3E8E5; white-space: nowrap; }
        td { padding: 16px; font-size: 14.5px; border-bottom: 1px solid #E3E8E5; vertical-align: middle; }
        td.waktu { color: #5E6B64; white-space: nowrap; }
        td.nama { font-weight: 600; white-space: nowrap; }
        td.abu { color: #5E6B64; }
        tbody tr:last-child td { border-bottom: 0; }
        .kosong { text-align: center; padding: 40px 16px; color: #5E6B64; font-size: 14.5px; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 3px 12px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-merah { background: #FFE3E5; color: #B3121C; }
        .r-petugas { background: #DCEBFF; color: #1D5FC4; }
        .r-pengurus { background: #DDF3E1; color: #1B7A2E; }
        .r-warga { background: #ECEFED; color: #3C4A43; }

        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; flex-wrap: wrap; border-top: 1px solid #E3E8E5; }
        .kaki .ket { font-size: 13px; color: #5E6B64; }
        .hal { display: flex; gap: 8px; }
        .hal button { border: 1px solid #D5DCD8; background: #fff; color: #1F2A24; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .hal button.aktif { background: #237F32; border-color: #237F32; color: #fff; }
        .hal button:disabled { opacity: .5; cursor: default; background: #F0F4F2; }

        .galat { margin-bottom: 16px; background: #FFE9EB; border: 1px solid #E5484D; color: #8A0F16; border-radius: 8px; padding: 12px 16px; font-size: 14px; display: none; }
        .catatan { padding: 10px 16px; font-size: 12.5px; color: #8A6500; background: #FFF8E0; border-top: 1px solid #E3E8E5; display: none; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .ringkas { grid-template-columns: 1fr; }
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
            <a href="/monitoring-aktivitas" class="aktif">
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
            <h1>Monitoring Aktivitas</h1>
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

            <div class="ringkas">
                <div class="kartu">
                    <div><small>Aktivitas Hari Ini</small><b id="k-hari">0</b></div>
                    <span class="ikon i-hijau"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 109-9 9 9 0 00-7 3.4L3 8M3 3v5h5M12 7v5l3 2"/></svg></span>
                </div>
                <div class="kartu">
                    <div><small>Pengguna Aktif</small><b id="k-aktif">0</b></div>
                    <span class="ikon i-biru"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5a3 3 0 010 6M18 14c2 .7 3 2.8 3 6"/></svg></span>
                </div>
                <div class="kartu">
                    <div><small>Aktivitas Gagal</small><b class="merah" id="k-gagal">0</b></div>
                    <span class="ikon i-merah"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg></span>
                </div>
            </div>

            <div class="card">
                <div class="alat">
                    <div class="kiri-alat">
                        <div class="cari">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                            <input type="text" id="cari" placeholder="Cari pengguna atau aktivitas" autocomplete="off">
                        </div>
                        <select class="sel" id="filter-role">
                            <option value="">Semua Role</option>
                            <option value="warga">Warga</option>
                            <option value="petugas">Petugas</option>
                            <option value="pengurus">Pengurus</option>
                        </select>
                    </div>
                    <div class="kanan-alat">
                        <label for="f-dari">Dari</label>
                        <input type="date" id="f-dari">
                        <label for="f-sampai">Sampai</label>
                        <input type="date" id="f-sampai">
                    </div>
                </div>

                <div class="bungkus">
                    <table>
                        <thead>
                            <tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aktivitas</th><th>Modul</th><th>Status</th></tr>
                        </thead>
                        <tbody id="isi-tabel"><tr><td colspan="6" class="kosong">Memuat data...</td></tr></tbody>
                    </table>
                </div>

                <div class="catatan" id="catatan">Hasil dibatasi pada 5.000 aktivitas terbaru. Persempit rentang tanggal untuk melihat yang lebih lama.</div>

                <div class="kaki">
                    <span class="ket" id="ket">Menampilkan 0 aktivitas</span>
                    <div class="hal" id="hal"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var $ = function (id) { return document.getElementById(id); };
    var halaman = 1;
    var tunda = null;
    var urutan = 0;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }

    function tampilGalat(pesan) {
        $('galat').textContent = pesan;
        $('galat').style.display = pesan ? 'block' : 'none';
    }

    function kelasRole(r) {
        var t = String(r).toLowerCase();
        return t === 'petugas' ? 'r-petugas' : (t === 'pengurus' ? 'r-pengurus' : 'r-warga');
    }

    function gambar(j) {
        $('k-hari').textContent = j.kartu.hari_ini.toLocaleString('id-ID');
        $('k-aktif').textContent = j.kartu.aktif.toLocaleString('id-ID');
        $('k-gagal').textContent = j.kartu.gagal.toLocaleString('id-ID');
        $('catatan').style.display = j.dibatasi ? 'block' : 'none';

        if (!j.baris.length) {
            $('isi-tabel').innerHTML = '<tr><td colspan="6" class="kosong">Tidak ada aktivitas pada filter ini.</td></tr>';
        } else {
            var h = '';
            j.baris.forEach(function (b) {
                var ok = b.status === 'Berhasil';
                h += '<tr>'
                    + '<td class="waktu">' + esc(b.waktu) + '</td>'
                    + '<td class="nama">' + esc(b.nama) + '</td>'
                    + '<td><span class="pill ' + kelasRole(b.role) + '">' + esc(b.role) + '</span></td>'
                    + '<td>' + esc(b.aktivitas) + '</td>'
                    + '<td class="abu">' + esc(b.modul) + '</td>'
                    + '<td><span class="pill ' + (ok ? 'p-hijau' : 'p-merah') + '"><i></i>' + (ok ? 'Berhasil' : 'Gagal') + '</span></td>'
                    + '</tr>';
            });
            $('isi-tabel').innerHTML = h;
        }

        var jumlahHal = Math.max(1, Math.ceil(j.total / j.per));
        var awal = (j.halaman - 1) * j.per;
        $('ket').textContent = j.total
            ? 'Menampilkan ' + (awal + 1) + '\u2013' + (awal + j.baris.length) + ' dari ' + j.total.toLocaleString('id-ID') + ' aktivitas'
            : 'Menampilkan 0 aktivitas';

        var p = '<button type="button" data-h="' + (j.halaman - 1) + '"' + (j.halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        for (var i = Math.max(1, j.halaman - 2); i <= Math.min(jumlahHal, j.halaman + 2); i++) {
            p += '<button type="button" data-h="' + i + '"' + (i === j.halaman ? ' class="aktif"' : '') + '>' + i + '</button>';
        }
        p += '<button type="button" data-h="' + (j.halaman + 1) + '"' + (j.halaman >= jumlahHal ? ' disabled' : '') + '>Berikutnya</button>';
        $('hal').innerHTML = p;
    }

    async function muat() {
        tampilGalat('');
        var dari = $('f-dari').value, sampai = $('f-sampai').value;
        if (!dari || !sampai) { tampilGalat('Isi tanggal "Dari" dan "Sampai" dulu.'); return; }
        if (sampai < dari) { tampilGalat('Tanggal "Sampai" tidak boleh sebelum "Dari".'); return; }

        var saya = ++urutan;
        var url = '/monitoring-aktivitas/data?dari=' + encodeURIComponent(dari)
            + '&sampai=' + encodeURIComponent(sampai)
            + '&role=' + encodeURIComponent($('filter-role').value)
            + '&q=' + encodeURIComponent($('cari').value.trim())
            + '&halaman=' + halaman;

        try {
            var r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            var j = {};
            try { j = await r.json(); } catch (e) {}
            if (saya !== urutan) { return; }
            if (r.status === 401 || r.status === 419) { location.href = '/masuk'; return; }
            if (!r.ok) {
                var pesan = j.message || ('Terjadi kesalahan (' + r.status + ').');
                if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' '); }
                throw new Error(pesan);
            }
            halaman = j.halaman;
            gambar(j);
        } catch (e) {
            tampilGalat(e.message);
            $('isi-tabel').innerHTML = '<tr><td colspan="6" class="kosong">Data tidak bisa ditampilkan.</td></tr>';
        }
    }

    function dariAwal() { halaman = 1; muat(); }

    $('cari').addEventListener('input', function () { clearTimeout(tunda); tunda = setTimeout(dariAwal, 350); });
    $('filter-role').addEventListener('change', dariAwal);
    $('f-dari').addEventListener('change', dariAwal);
    $('f-sampai').addEventListener('change', dariAwal);
    $('hal').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) { return; }
        halaman = parseInt(b.dataset.h, 10);
        muat();
    });

    (function awal() {
        var h = new Date(), k = new Date();
        k.setDate(h.getDate() - 1);
        $('f-dari').value = ymd(k);
        $('f-sampai').value = ymd(h);
        muat();
    })();
</script>
</body>
</html>
