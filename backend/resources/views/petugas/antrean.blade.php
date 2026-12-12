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
    <title>Antrean - TrashPay Petugas</title>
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
        .filter label { font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .filter input, .filter select { border: 1px solid #D5DCD8; border-radius: 8px; padding: 9px 12px; font-size: 14px; background: #fff; color: #1F2A24; font-family: inherit; }
        .filter .upd { margin-left: auto; font-size: 12.5px; color: #5E6B64; }

        .stat { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; margin-top: 24px; }
        .stat .card { padding: 16px 16px 12px; }
        .stat .t { display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 600; color: #3C4A43; }
        .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        .c-menunggu { background: #F5B301; } .c-dipanggil, .c-dilayani { background: #1E7BE0; } .c-selesai { background: #237F32; } .c-dibatalkan { background: #E5484D; }
        .stat .n { font-size: 28px; font-weight: 600; margin-top: 8px; }
        .stat .n.hijau { color: #237F32; }

        .sorot { border: 2px solid #237F32; border-radius: 12px; background: #fff; padding: 24px; margin-top: 24px; display: flex; align-items: center; gap: 24px; }
        .nomor { background: #E4F4E7; border-radius: 10px; padding: 14px 22px; text-align: center; color: #1B7A2E; }
        .nomor small { display: block; font-size: 13px; font-weight: 600; }
        .nomor b { font-size: 40px; letter-spacing: 1px; }
        .sorot .info { flex: 1; }
        .sorot .nm { font-size: 22px; font-weight: 600; margin: 6px 0 4px; }
        .sorot .sub { color: #5E6B64; font-size: 14.5px; }
        .sorot .sesi { font-size: 12.5px; color: #5E6B64; margin-left: 8px; }
        .btn-utama { background: #237F32; color: #fff; border: 0; border-radius: 8px; padding: 14px 22px; font-size: 15px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-utama:hover { background: #1B6A29; }
        .btn-utama:disabled { opacity: .6; cursor: default; }

        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 4px 11px; font-size: 12.5px; font-weight: 600; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-menunggu { background: #FFF3CC; color: #8A6500; }
        .p-dipanggil, .p-dilayani { background: #DCEBFF; color: #0B5CBF; }
        .p-selesai { background: #DDF3E1; color: #1B7A2E; }
        .p-dibatalkan { background: #FFE3E5; color: #B3121C; }

        .tabel { margin-top: 24px; overflow: hidden; }
        .tabs { display: flex; align-items: center; gap: 6px; padding: 16px 20px; flex-wrap: wrap; }
        .tabs button { border: 0; background: none; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 8px 14px; border-radius: 8px; cursor: pointer; font-family: inherit; }
        .tabs button.aktif { background: #E4F4E7; color: #1B7A2E; }
        .cari { margin-left: auto; position: relative; }
        .cari input { width: 288px; border: 1px solid #D5DCD8; border-radius: 8px; padding: 10px 12px 10px 38px; font-size: 14px; font-family: inherit; }
        .cari svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #5E6B64; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12.5px; color: #5E6B64; font-weight: 600; padding: 14px 12px; background: #F6F8F7; border-top: 1px solid #E3E8E5; border-bottom: 1px solid #E3E8E5; }
        th:first-child, td:first-child { padding-left: 20px; }
        th:last-child, td:last-child { padding-right: 20px; text-align: right; }
        td { padding: 14px 12px; border-bottom: 1px solid #E3E8E5; font-size: 14.5px; vertical-align: middle; }
        td .alamat { display: block; font-size: 12.5px; color: #5E6B64; margin-top: 2px; }
        td .warga { font-weight: 600; }
        td.no { font-weight: 600; }
        td.aksi { white-space: nowrap; }
        .btn-isi, .btn-garis { border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; margin-right: 8px; }
        .btn-isi { background: #237F32; color: #fff; border: 1px solid #237F32; }
        .btn-garis { background: #fff; color: #1B7A2E; border: 1px solid #237F32; }
        .ubah { border: 1px solid #D5DCD8; border-radius: 8px; padding: 8px 10px; font-size: 13px; font-weight: 600; background: #fff; color: #1F2A24; font-family: inherit; cursor: pointer; }
        .kosong { text-align: center; color: #5E6B64; padding: 32px 0; }
        .kaki { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; font-size: 12.5px; color: #5E6B64; }
        .kaki button { border: 0; background: #EDF1EF; border-radius: 8px; padding: 8px 14px; font-size: 12.5px; font-weight: 600; color: #3C4A43; margin-left: 6px; font-family: inherit; }
        .kaki button.h { background: #237F32; color: #fff; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1000px) {
            .stat { grid-template-columns: repeat(2, 1fr); }
            .side { display: none; }
            .sorot { flex-wrap: wrap; }
            .cari input { width: 200px; }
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
            <a href="/antrean" class="aktif">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M15 14.5c3 0 6 1.5 6 5"/></svg>
                Antrean <span class="lencana" id="lencana">0</span>
            </a>
            <a href="/pengajuan-setoran">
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
            <h1>Antrean</h1>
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
                <label>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Tanggal:
                    <input type="date" id="tanggal">
                </label>
                <label>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Jadwal:
                    <select id="jadwal"><option value="">Semua Jadwal</option></select>
                </label>
                <span class="upd" id="diperbarui"></span>
            </div>

            <div class="stat">
                <div class="card"><div class="t">Menunggu <span class="dot c-menunggu"></span></div><div class="n" id="s-menunggu">0</div></div>
                <div class="card"><div class="t">Dipanggil <span class="dot c-dipanggil"></span></div><div class="n" id="s-dipanggil">0</div></div>
                <div class="card"><div class="t">Sedang Dilayani <span class="dot c-dilayani"></span></div><div class="n" id="s-dilayani">0</div></div>
                <div class="card"><div class="t">Selesai <span class="dot c-selesai"></span></div><div class="n hijau" id="s-selesai">0</div></div>
                <div class="card"><div class="t">Dibatalkan <span class="dot c-dibatalkan"></span></div><div class="n" id="s-dibatalkan">0</div></div>
            </div>

            <div class="sorot" id="sorot"></div>

            <div class="card tabel">
                <div class="tabs" id="tabs">
                    <button data-f="semua" class="aktif">Semua</button>
                    <button data-f="menunggu">Menunggu</button>
                    <button data-f="dipanggil">Dipanggil</button>
                    <button data-f="dilayani">Sedang Dilayani</button>
                    <button data-f="selesai">Selesai</button>
                    <button data-f="dibatalkan">Dibatalkan</button>
                    <div class="cari">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                        <input type="text" id="cari" placeholder="Cari no. antrean atau nama warga">
                    </div>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>No. Antrean</th>
                        <th>Nama Warga</th>
                        <th>Jenis Sampah</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="baris"></tbody>
                </table>
                <div class="kaki">
                    <span id="info-jumlah">Menampilkan 0 antrean</span>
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
    var LABEL = { menunggu: 'Menunggu', dipanggil: 'Dipanggil', dilayani: 'Sedang Dilayani', selesai: 'Selesai', dibatalkan: 'Dibatalkan' };
    var semua = [];
    var filter = 'semua';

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

    function parameter() {
        var p = new URLSearchParams();
        p.set('tanggal', $('tanggal').value);
        if ($('jadwal').value) { p.set('jadwal_id', $('jadwal').value); }
        return p;
    }

    async function muat() {
        try {
            var d = await api('/antrean/data?' + parameter().toString());
            semua = d.antrean;

            var pilih = $('jadwal').value;
            var opsi = '<option value="">Semua Jadwal</option>';
            d.jadwal.forEach(function (j) {
                opsi += '<option value="' + esc(j.id) + '">' + esc(j.label) + '</option>';
            });
            $('jadwal').innerHTML = opsi;
            $('jadwal').value = pilih;

            ['menunggu', 'dipanggil', 'dilayani', 'selesai', 'dibatalkan'].forEach(function (k) {
                $('s-' + k).textContent = d.stat[k];
            });
            $('lencana').textContent = d.stat.menunggu;

            var w = new Date().toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            $('diperbarui').textContent = 'Diperbarui: ' + w + ' WIB';
            gambar();
        } catch (e) {
            toast(e.message);
        }
    }

    function gambar() {
        // kartu "sedang dipanggil"
        var p = semua.filter(function (a) { return a.status === 'dipanggil'; })[0];
        var h = '';
        if (p) {
            h += '<div class="nomor"><small>No. Antrean</small><b>' + esc(p.nomor) + '</b></div>';
            h += '<div class="info"><span class="pill p-dipanggil"><i></i>Sedang Dipanggil</span><span class="sesi">' + esc(p.sesi) + '</span>';
            h += '<div class="nm">' + esc(p.nama) + '</div><div class="sub">' + esc(p.alamat) + ' &bull; ' + esc(p.jenis) + '</div></div>';
        } else {
            h += '<div class="nomor"><small>No. Antrean</small><b>&ndash;</b></div>';
            h += '<div class="info"><div class="nm">Belum ada antrean yang dipanggil</div><div class="sub">Tekan tombol di kanan untuk memanggil antrean berikutnya.</div></div>';
        }
        h += '<button type="button" class="btn-utama" id="btn-berikut">Panggil Antrean Berikutnya</button>';
        $('sorot').innerHTML = h;

        // tabel
        var kata = $('cari').value.trim().toLowerCase();
        var tampil = semua.filter(function (a) {
            if (filter !== 'semua' && a.status !== filter) { return false; }
            if (!kata) { return true; }
            return a.nomor.toLowerCase().indexOf(kata) > -1 || a.nama.toLowerCase().indexOf(kata) > -1;
        });

        var b = '';
        tampil.forEach(function (a) {
            var sid = a.setoran_id ? a.setoran_id : '';
            var aksi = '';
            if (a.status === 'menunggu') {
                aksi = '<button type="button" class="btn-garis" data-aksi="dipanggil" data-id="' + a.id + '">Panggil</button>';
            }
            if (a.status === 'dipanggil') {
                aksi = '<button type="button" class="btn-isi" data-aksi="dilayani" data-id="' + a.id + '" data-setoran="' + sid + '">Mulai Layani</button>';
            }
            if (a.status === 'dilayani') {
                if (sid) { aksi += '<button type="button" class="btn-garis" data-periksa="' + sid + '">Periksa</button>'; }
                aksi += '<button type="button" class="btn-isi" data-aksi="selesai" data-id="' + a.id + '">Selesaikan</button>';
            }

            var s = '<select class="ubah" data-id="' + a.id + '"><option value="">Ubah Status</option>';
            Object.keys(LABEL).forEach(function (k) {
                if (k !== a.status) { s += '<option value="' + k + '">' + LABEL[k] + '</option>'; }
            });
            s += '</select>';

            b += '<tr>'
                + '<td class="no">' + esc(a.nomor) + '</td>'
                + '<td><span class="warga">' + esc(a.nama) + '</span><span class="alamat">' + esc(a.alamat) + '</span></td>'
                + '<td>' + esc(a.jenis) + '</td>'
                + '<td>' + esc(a.sesi) + '</td>'
                + '<td><span class="pill p-' + a.status + '"><i></i>' + LABEL[a.status] + '</span></td>'
                + '<td class="aksi">' + aksi + s + '</td>'
                + '</tr>';
        });
        $('baris').innerHTML = b || '<tr><td colspan="6" class="kosong">Tidak ada antrean.</td></tr>';
        $('info-jumlah').textContent = 'Menampilkan ' + tampil.length + ' dari ' + semua.length + ' antrean';
    }

    // setoranId diisi kalau setelah status berubah harus pindah ke halaman pemeriksaan
    async function ubah(id, status, setoranId) {
        try {
            var r = await api('/antrean/' + id + '/status', { method: 'POST', body: JSON.stringify({ status: status }) });
            if (status === 'dilayani' && setoranId) {
                location.href = '/setoran/' + setoranId + '/pemeriksaan';
                return;
            }
            toast(status === 'dilayani' ? r.message + ' Warga ini belum punya setoran hari ini.' : r.message);
        } catch (e) {
            toast(e.message);
        }
        muat();
    }

    document.addEventListener('click', async function (e) {
        var t = e.target;
        if (t.id === 'btn-berikut') {
            t.disabled = true;
            try {
                var body = { tanggal: $('tanggal').value };
                if ($('jadwal').value) { body.jadwal_id = $('jadwal').value; }
                var r = await api('/antrean/panggil-berikutnya', { method: 'POST', body: JSON.stringify(body) });
                toast(r.message);
            } catch (er) {
                toast(er.message);
            }
            muat();
            return;
        }
        if (t.dataset && t.dataset.periksa) {
            location.href = '/setoran/' + t.dataset.periksa + '/pemeriksaan';
            return;
        }
        if (t.dataset && t.dataset.aksi) { ubah(t.dataset.id, t.dataset.aksi, t.dataset.setoran); }
    });

    document.addEventListener('change', function (e) {
        var t = e.target;
        if (t.classList.contains('ubah') && t.value) { ubah(t.dataset.id, t.value); }
    });

    $('tabs').addEventListener('click', function (e) {
        var f = e.target.dataset && e.target.dataset.f;
        if (!f) { return; }
        filter = f;
        document.querySelectorAll('#tabs button').forEach(function (x) { x.classList.toggle('aktif', x.dataset.f === f); });
        gambar();
    });

    $('cari').addEventListener('input', gambar);
    $('tanggal').addEventListener('change', muat);
    $('jadwal').addEventListener('change', muat);

    $('tanggal').value = new Date().toLocaleDateString('en-CA');
    muat();
</script>
</body>
</html>
