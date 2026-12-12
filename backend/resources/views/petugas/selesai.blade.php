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
    <title>Penimbangan dan Hitung Nilai - TrashPay Petugas</title>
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

        .atas { display: flex; align-items: center; justify-content: space-between; }
        .kembali { color: #1B7A2E; text-decoration: none; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 5px 12px; font-size: 12.5px; font-weight: 600; background: #DDF3E1; color: #1B7A2E; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; margin-top: 20px; }
        .info { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 20px 24px; }
        .info small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 3px; }
        .info .n { font-size: 17px; font-weight: 600; }
        .info .n.hijau { color: #1B7A2E; }

        .stepper { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; padding: 20px 24px; }
        .langkah { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border-radius: 8px; border: 1px solid transparent; }
        .langkah.akhir { border-color: #237F32; background: #E4F4E7; }
        .bulat { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; flex-shrink: 0; background: #237F32; color: #fff; }
        .langkah b { display: block; font-size: 13px; color: #1B7A2E; }
        .langkah small { font-size: 12.5px; color: #5E6B64; }

        .sukses { display: flex; align-items: center; gap: 12px; margin-top: 20px; background: #E4F4E7; border: 1px solid #237F32; border-radius: 8px; padding: 14px 16px; font-size: 14.5px; color: #1F2A24; }
        .sukses svg { color: #1B7A2E; flex-shrink: 0; }

        .panel { padding: 28px 24px; }
        .kepala { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid #E3E8E5; }
        .kepala h2 { margin: 0; font-size: 20px; font-weight: 600; }
        .kepala p { margin: 4px 0 0; font-size: 13px; color: #5E6B64; }

        .ringkas { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 24px; }
        .kotak { background: #F6F8F7; border: 1px solid #E3E8E5; border-radius: 8px; padding: 18px 16px; }
        .kotak small { display: block; font-size: 13px; color: #5E6B64; margin-bottom: 6px; }
        .kotak .v { font-size: 22px; font-weight: 600; }
        .kotak.hijau { background: #E4F4E7; border-color: #237F32; }
        .kotak.hijau .v { color: #1B7A2E; }

        .tabel { margin-top: 24px; border: 1px solid #E3E8E5; border-radius: 10px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F6F8F7; text-align: right; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; }
        td { text-align: right; padding: 16px; font-size: 15px; border-top: 1px solid #E3E8E5; }
        th:first-child, td:first-child { text-align: left; }
        td:first-child, td.tebal { font-weight: 600; }
        td.abu { color: #5E6B64; }

        .aksi { display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #E3E8E5; margin-top: 24px; padding-top: 20px; }
        .btn { border-radius: 8px; padding: 12px 18px; font-size: 14.5px; font-weight: 600; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-isi { background: #237F32; color: #fff; border: 0; }
        .btn-isi:hover { background: #1B6A29; }
        .btn-garis { background: #fff; color: #1F2A24; border: 1px solid #D5DCD8; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1100px) {
            .side { display: none; }
            .info { grid-template-columns: 1fr 1fr; }
            .stepper { grid-template-columns: 1fr 1fr; }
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
            <h1>Penimbangan dan Hitung Nilai</h1>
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
            <div class="atas">
                <a href="/pengajuan-setoran" class="kembali">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    Kembali ke Pengajuan Setoran
                </a>
                <span class="pill"><i></i>Selesai</span>
            </div>

            <div class="card info">
                <div><small>ID Setoran</small><div class="n" id="i-kode">-</div></div>
                <div><small>Nama Warga</small><div class="n" id="i-nama">-</div></div>
                <div><small>No. Antrean</small><div class="n hijau" id="i-nomor">-</div></div>
                <div><small>Jadwal</small><div class="n" id="i-jadwal">-</div></div>
            </div>

            <div class="card stepper" id="stepper"></div>

            <div class="sukses">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                Transaksi berhasil disimpan dan saldo warga sudah diperbarui.
            </div>

            <div class="card panel">
                <div class="kepala">
                    <div>
                        <h2>Hasil Transaksi</h2>
                        <p>Ringkasan final penimbangan dan perhitungan saldo warga (baca-saja)</p>
                    </div>
                    <span class="pill"><i></i>Selesai</span>
                </div>

                <div class="ringkas">
                    <div class="kotak"><small>ID Transaksi</small><div class="v" id="r-kode">-</div></div>
                    <div class="kotak"><small>Total Berat (kg)</small><div class="v" id="r-berat">-</div></div>
                    <div class="kotak hijau"><small>Total Nilai (Rp)</small><div class="v" id="r-nilai">-</div></div>
                </div>

                <div class="tabel">
                    <table>
                        <thead>
                            <tr><th>Jenis Sampah</th><th>Berat (kg)</th><th>Harga per kg</th><th>Subtotal (Rp)</th></tr>
                        </thead>
                        <tbody id="rincian"></tbody>
                    </table>
                </div>

                <div class="aksi">
                    <a href="#" class="btn btn-garis">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6"/></svg>
                        Lihat Riwayat Transaksi
                    </a>
                    <a href="/antrean" class="btn btn-isi">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M15 14.5c3 0 6 1.5 6 5"/></svg>
                        Kembali ke Antrean
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var ID = @json($id);
    var $ = function (id) { return document.getElementById(id); };

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function kg(n) { return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }

    function toast(pesan) {
        var t = $('toast');
        t.textContent = pesan;
        t.style.display = 'block';
        clearTimeout(toast.h);
        toast.h = setTimeout(function () { t.style.display = 'none'; }, 3500);
    }

    async function muat() {
        try {
            var r = await fetch('/setoran/' + ID + '/perhitungan/data', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (r.status === 401 || r.status === 419) { location.href = '/masuk'; return; }
            var D = await r.json();
            if (!r.ok) { toast(D.message || 'Terjadi kesalahan.'); return; }

            // belum selesai -> arahkan ke langkah yang benar
            if (D.status !== 'selesai') {
                var tujuan = D.status === 'diperiksa' ? (D.timbang ? '/perhitungan' : '/penimbangan') : '/pemeriksaan';
                location.href = '/setoran/' + ID + tujuan;
                return;
            }

            $('i-kode').textContent = D.kode;
            $('i-nama').textContent = D.nama;
            $('i-nomor').textContent = D.nomor;
            $('i-jadwal').textContent = D.jadwal;

            var L = [
                ['Diajukan', D.jam_diajukan], ['Diperiksa', D.jam_diperiksa], ['Ditimbang', D.jam_ditimbang],
                ['Dihitung', D.jam_ditimbang], ['Selesai', D.jam_selesai]
            ];
            var h = '';
            L.forEach(function (x, i) {
                h += '<div class="langkah' + (i === 4 ? ' akhir' : '') + '"><span class="bulat">&#10003;</span><div><b>' + esc(x[0]) + '</b><small>' + esc(x[1]) + '</small></div></div>';
            });
            $('stepper').innerHTML = h;

            $('r-kode').textContent = D.kode_transaksi;
            $('r-berat').textContent = kg(D.total_berat) + ' kg';
            $('r-nilai').textContent = rp(D.total_nilai);

            var b = '';
            D.items.forEach(function (x) {
                b += '<tr><td>' + esc(x.nama) + '</td><td>' + esc(kg(x.berat)) + ' kg</td><td class="abu">' + esc(rp(x.harga)) + '</td><td class="tebal">' + esc(rp(x.subtotal)) + '</td></tr>';
            });
            $('rincian').innerHTML = b;
        } catch (e) {
            toast('Gagal memuat data.');
        }
    }

    muat();
</script>
</body>
</html>
