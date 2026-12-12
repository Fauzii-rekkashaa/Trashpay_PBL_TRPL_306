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
        .pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 12px; padding: 5px 12px; font-size: 12.5px; font-weight: 600; }
        .pill i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .p-biru { background: #DCEBFF; color: #0B5CBF; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; margin-top: 20px; }
        .info { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 20px 24px; }
        .info small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 3px; }
        .info .n { font-size: 17px; font-weight: 600; }
        .info .n.hijau { color: #1B7A2E; }

        .stepper { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; padding: 20px 24px; }
        .langkah { display: flex; align-items: center; gap: 12px; }
        .bulat { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; background: #E9EEEB; color: #5E6B64; }
        .langkah.selesai .bulat { background: #237F32; color: #fff; }
        .langkah.sekarang .bulat { background: #fff; border: 2px solid #1E7BE0; color: #1F2A24; }
        .langkah b { display: block; font-size: 13px; }
        .langkah small { font-size: 12.5px; color: #5E6B64; }
        .langkah.selesai b { color: #1B7A2E; }

        .dua { display: grid; grid-template-columns: 1fr 440px; gap: 24px; align-items: start; }
        .dua .card { margin-top: 24px; }
        .panel { padding: 28px 24px; }
        .panel h2 { margin: 0; font-size: 20px; font-weight: 600; }
        .panel .sub { margin: 4px 0 0; font-size: 13px; color: #5E6B64; }
        .garis { border-bottom: 1px solid #E3E8E5; margin: 16px 0 24px; }

        table { width: 100%; border-collapse: collapse; }
        .tabel { border: 1px solid #E3E8E5; border-radius: 10px; overflow: hidden; }
        th { background: #F6F8F7; text-align: right; font-size: 13px; font-weight: 600; color: #3C4A43; padding: 14px 16px; }
        td { text-align: right; padding: 16px; font-size: 15px; border-top: 1px solid #E3E8E5; }
        th:first-child, td:first-child { text-align: left; }
        td:first-child { font-weight: 600; }
        td.abu { color: #5E6B64; }
        td.tebal { font-weight: 600; }

        .total { margin-top: 24px; border: 1px solid #237F32; background: #E4F4E7; border-radius: 10px; padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .total b { font-size: 17px; font-weight: 600; }
        .total small { display: block; font-size: 12.5px; margin-top: 2px; }
        .total .angka { font-size: 38px; font-weight: 700; color: #1B7A2E; }

        .cek { display: flex; align-items: center; gap: 12px; background: #F6F8F7; border: 1px solid #E3E8E5; border-radius: 8px; padding: 16px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .cek input { width: 18px; height: 18px; accent-color: #237F32; }
        .banner { margin-top: 16px; background: #DCEBFF; color: #0B4A99; border-radius: 8px; padding: 12px 16px; font-size: 13px; display: flex; align-items: center; gap: 10px; }
        .aksi { border-top: 1px solid #E3E8E5; margin-top: 24px; padding-top: 16px; }
        .btn { width: 100%; border-radius: 8px; padding: 12px; font-size: 15px; font-weight: 600; cursor: pointer; font-family: inherit; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
        .btn-isi { background: #237F32; color: #fff; border: 0; }
        .btn-isi:hover { background: #1B6A29; }
        .btn-isi:disabled { background: #E3E8E5; color: #5E6B64; cursor: default; }
        .btn-garis { background: #fff; color: #1F2A24; border: 1px solid #D5DCD8; margin-top: 12px; }
        .btn-garis.mati { opacity: .5; pointer-events: none; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1100px) {
            .side { display: none; }
            .info { grid-template-columns: 1fr 1fr; }
            .stepper { grid-template-columns: 1fr 1fr; }
            .dua { grid-template-columns: 1fr; }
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
                <span class="pill p-biru" id="pill"><i></i><span id="pill-teks">Dihitung</span></span>
            </div>

            <div class="card info">
                <div><small>ID Setoran</small><div class="n" id="i-kode">-</div></div>
                <div><small>Nama Warga</small><div class="n" id="i-nama">-</div></div>
                <div><small>No. Antrean</small><div class="n hijau" id="i-nomor">-</div></div>
                <div><small>Jadwal</small><div class="n" id="i-jadwal">-</div></div>
            </div>

            <div class="card stepper" id="stepper"></div>

            <div class="dua">
                <div class="card panel">
                    <h2>Rincian Perhitungan</h2>
                    <p class="sub">Rekapitulasi hasil penimbangan dan nilai Rupiah yang akan dikreditkan ke warga</p>
                    <div class="garis"></div>

                    <div class="tabel">
                        <table>
                            <thead>
                                <tr><th>Jenis Sampah</th><th>Berat (kg)</th><th>Harga per kg</th><th>Subtotal (Rp)</th></tr>
                            </thead>
                            <tbody id="rincian"></tbody>
                        </table>
                    </div>

                    <div class="total">
                        <div>
                            <b>Total Nilai Transaksi</b>
                            <small id="total-berat">Total berat: 0 kg (0 jenis sampah)</small>
                        </div>
                        <div class="angka" id="total-nilai">Rp 0</div>
                    </div>
                </div>

                <div class="card panel">
                    <h2>Verifikasi</h2>
                    <p class="sub">Pastikan seluruh data perhitungan sudah sesuai sebelum menyelesaikan transaksi</p>
                    <div class="garis"></div>

                    <label class="cek">
                        <input type="checkbox" id="cek">
                        <span>Data penimbangan dan nilai sudah saya periksa</span>
                    </label>

                    <div class="banner">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <span id="banner-teks">Saldo warga akan diperbarui setelah transaksi selesai.</span>
                    </div>

                    <div class="aksi">
                        <button type="button" class="btn btn-isi" id="btn-selesai" disabled>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                            <span id="btn-selesai-teks">Selesaikan Transaksi</span>
                        </button>
                        <a href="/setoran/{{ $id }}/penimbangan" class="btn btn-garis" id="btn-ubah">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20h4L19 9l-4-4L4 16v4zM13 7l4 4"/></svg>
                            Kembali Ubah Penimbangan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    var ID = @json($id);
    var $ = function (id) { return document.getElementById(id); };
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var D = null;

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

    function gambarStepper() {
        var selesai = D.status === 'selesai';
        var L = [
            { n: 'Diajukan', k: D.jam_diajukan, c: 'selesai' },
            { n: 'Diperiksa', k: D.jam_diperiksa, c: 'selesai' },
            { n: 'Ditimbang', k: D.jam_ditimbang, c: 'selesai' },
            { n: 'Dihitung', k: selesai ? 'Selesai' : 'Sedang berlangsung', c: selesai ? 'selesai' : 'sekarang' },
            { n: 'Selesai', k: selesai ? 'Selesai' : 'Menunggu', c: selesai ? 'selesai' : '' }
        ];
        var h = '';
        L.forEach(function (x, i) {
            h += '<div class="langkah ' + x.c + '"><span class="bulat">' + (x.c === 'selesai' ? '&#10003;' : (i + 1)) + '</span><div><b>' + esc(x.n) + '</b><small>' + esc(x.k) + '</small></div></div>';
        });
        $('stepper').innerHTML = h;
        $('pill-teks').textContent = selesai ? 'Selesai' : 'Dihitung';
        $('pill').className = 'pill ' + (selesai ? 'p-hijau' : 'p-biru');
    }

    function atur() {
        var selesai = D.status === 'selesai';
        var bisa = D.status === 'diperiksa' && D.timbang;

        $('cek').checked = selesai ? true : $('cek').checked;
        $('cek').disabled = !bisa;
        $('btn-selesai').disabled = !(bisa && $('cek').checked);
        $('btn-selesai-teks').textContent = selesai ? 'Transaksi Selesai' : 'Selesaikan Transaksi';
        $('banner-teks').textContent = selesai
            ? 'Transaksi selesai. Saldo warga sudah diperbarui.'
            : 'Saldo warga akan diperbarui setelah transaksi selesai.';
        $('btn-ubah').className = 'btn btn-garis' + (bisa ? '' : ' mati');
    }

    function isi() {
        // sudah selesai -> pindah ke halaman Selesai (langkah 5)
        if (D.status === 'selesai') {
            location.href = '/setoran/' + ID + '/selesai';
            return;
        }

        // belum waktunya di langkah ini -> arahkan ke halaman yang benar
        if (D.status !== 'selesai' && !(D.status === 'diperiksa' && D.timbang)) {
            location.href = '/setoran/' + ID + (D.status === 'diperiksa' ? '/penimbangan' : '/pemeriksaan');
            return;
        }

        $('i-kode').textContent = D.kode;
        $('i-nama').textContent = D.nama;
        $('i-nomor').textContent = D.nomor;
        $('i-jadwal').textContent = D.jadwal;

        var h = '';
        D.items.forEach(function (x) {
            h += '<tr><td>' + esc(x.nama) + '</td><td>' + esc(kg(x.berat)) + ' kg</td><td class="abu">' + esc(rp(x.harga)) + '</td><td class="tebal">' + esc(rp(x.subtotal)) + '</td></tr>';
        });
        $('rincian').innerHTML = h;
        $('total-berat').textContent = 'Total berat: ' + kg(D.total_berat) + ' kg (' + D.items.length + ' jenis sampah)';
        $('total-nilai').textContent = rp(D.total_nilai);

        gambarStepper();
        atur();
    }

    async function muat() {
        try {
            D = await api('/setoran/' + ID + '/perhitungan/data');
            isi();
        } catch (e) {
            toast(e.message);
        }
    }

    $('cek').addEventListener('change', function () {
        $('btn-selesai').disabled = !(D && D.status === 'diperiksa' && D.timbang && $('cek').checked);
    });

    $('btn-selesai').addEventListener('click', async function () {
        $('btn-selesai').disabled = true;
        try {
            var r = await api('/setoran/' + ID + '/selesaikan', { method: 'POST' });
            toast(r.message);
            setTimeout(function () { location.href = '/setoran/' + ID + '/selesai'; }, 600);
            return;
        } catch (e) {
            toast(e.message);
        }
        muat();
    });

    muat();
</script>
</body>
</html>
