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
        .p-kuning { background: #FFF3CC; color: #8A6500; }
        .p-biru { background: #DCEBFF; color: #0B5CBF; }
        .p-hijau { background: #DDF3E1; color: #1B7A2E; }
        .p-merah { background: #FFE3E5; color: #B3121C; }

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
        .langkah.gagal .bulat { background: #FFE3E5; border: 2px solid #E5484D; color: #B3121C; }
        .langkah b { display: block; font-size: 13px; }
        .langkah small { font-size: 12.5px; color: #5E6B64; }
        .langkah.selesai b { color: #1B7A2E; }

        .panel { padding: 28px 24px; }
        .kepala { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid #E3E8E5; }
        .kepala h2 { margin: 0; font-size: 20px; font-weight: 600; }
        .kepala p { margin: 4px 0 0; font-size: 13px; color: #5E6B64; }
        .btn-tambah { background: #fff; color: #1B7A2E; border: 1px solid #237F32; border-radius: 8px; padding: 10px 16px; font-size: 13.5px; font-weight: 600; cursor: pointer; font-family: inherit; white-space: nowrap; }
        .btn-tambah:disabled { opacity: .5; cursor: default; }

        .judul-kolom, .baris { display: grid; grid-template-columns: 1.7fr 1.3fr 1fr 1fr 36px; gap: 16px; align-items: center; }
        .judul-kolom { padding: 18px 16px 8px; font-size: 13px; font-weight: 600; color: #3C4A43; }
        .baris { background: #F6F8F7; border: 1px solid #E3E8E5; border-radius: 10px; padding: 12px 16px; margin-bottom: 12px; }
        .baris select, .baris input { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 11px 12px; font-size: 15px; font-family: inherit; color: #1F2A24; background: #fff; }
        .baris input.baca { background: #E9EEEB; color: #5E6B64; }
        .baris .sub { font-weight: 600; font-size: 15.5px; }
        .baris .hapus { background: none; border: 0; cursor: pointer; color: #5E6B64; padding: 4px; line-height: 0; }
        .baris .hapus:disabled { opacity: .3; cursor: default; }

        .bawah { display: flex; align-items: center; justify-content: space-between; gap: 16px; border-top: 1px solid #E3E8E5; margin-top: 8px; padding-top: 20px; flex-wrap: wrap; }
        .total { border: 1px solid #237F32; background: #E4F4E7; border-radius: 10px; padding: 14px 20px; display: flex; align-items: center; gap: 28px; }
        .total small { display: block; font-size: 12.5px; color: #1F2A24; }
        .total b { font-size: 12.5px; }
        .total .angka { font-size: 28px; font-weight: 700; color: #1B7A2E; }
        .btn-isi { background: #237F32; color: #fff; border: 0; border-radius: 8px; padding: 14px 22px; font-size: 15px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-isi:hover { background: #1B6A29; }
        .btn-isi:disabled { opacity: .5; cursor: default; }

        .ringkas { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .ringkas h2 { margin: 0 0 6px; font-size: 20px; font-weight: 600; }
        .ringkas p { margin: 0; font-size: 15px; }
        .catatan { margin-top: 10px; font-size: 13px; color: #5E6B64; }
        .galat { display: none; align-items: center; justify-content: space-between; gap: 16px; margin-top: 18px; border: 1px solid #E5484D; background: #FFE9EB; border-radius: 8px; padding: 12px 16px; font-size: 13px; color: #8A0F16; }
        .galat b { display: block; }
        .btn-ulang { background: #D92D20; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; white-space: nowrap; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .info { grid-template-columns: 1fr 1fr; }
            .stepper { grid-template-columns: 1fr 1fr; }
            .judul-kolom { display: none; }
            .baris { grid-template-columns: 1fr 1fr; }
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
                <span class="pill p-biru" id="pill"><i></i><span id="pill-teks">Ditimbang</span></span>
            </div>

            <div class="card info">
                <div><small>ID Setoran</small><div class="n" id="i-kode">-</div></div>
                <div><small>Nama Warga</small><div class="n" id="i-nama">-</div></div>
                <div><small>No. Antrean</small><div class="n hijau" id="i-nomor">-</div></div>
                <div><small>Jadwal</small><div class="n" id="i-jadwal">-</div></div>
            </div>

            <div class="card stepper" id="stepper"></div>

            <div class="card panel">
                <div class="kepala">
                    <div>
                        <h2>Input Penimbangan Sampah</h2>
                        <p>Masukkan berat aktual hasil timbangan untuk menghitung nilai saldo warga</p>
                    </div>
                    <button type="button" class="btn-tambah" id="btn-tambah">+ Tambah Jenis Sampah</button>
                </div>

                <div class="judul-kolom">
                    <span>Jenis Sampah</span><span>Harga berlaku (per kg)</span><span>Berat (kg)</span><span>Subtotal</span><span></span>
                </div>
                <div id="daftar"></div>

                <div class="bawah">
                    <div class="total">
                        <div>
                            <small><b>Total Nilai Transaksi</b></small>
                            <small id="total-berat">Total berat: 0 kg (0 jenis sampah)</small>
                        </div>
                        <div class="angka" id="total-nilai">Rp 0</div>
                    </div>
                    <button type="button" class="btn-isi" id="btn-simpan">Simpan Hasil Penimbangan</button>
                </div>
                <div class="catatan" id="info-status"></div>
            </div>

            <div class="card panel">
                <div class="ringkas">
                    <div>
                        <h2>Ringkasan Verifikasi Transaksi</h2>
                        <p id="ringkas-teks">-</p>
                    </div>
                    <button type="button" class="btn-isi" id="btn-selesai">Selesaikan Transaksi</button>
                </div>
                <div class="galat" id="galat">
                    <div><b>Gagal menyelesaikan transaksi</b><span id="galat-teks"></span></div>
                    <button type="button" class="btn-ulang" id="btn-ulang">Coba Lagi</button>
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

    var D = null;          // data dari server
    var JENIS = [];
    var rows = [];         // [{jenis_id, berat}]
    var dirty = false;     // ada perubahan yang belum disimpan
    var bisaUbah = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function kg(n) { return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
    function angka(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
    function harga(id) {
        for (var i = 0; i < JENIS.length; i++) { if (String(JENIS[i].id) === String(id)) { return JENIS[i].harga; } }
        return 0;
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
        if (!r.ok) {
            var pesan = j.message || ('Terjadi kesalahan (' + r.status + ').');
            if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0]; }
            throw new Error(pesan);
        }
        return j;
    }

    // ---------- stepper + pill ----------
    function gambarStepper() {
        var s = D.status, sudahTimbang = D.timbang && !dirty;
        var L = [
            { n: 'Diajukan', k: D.jam_diajukan, c: 'selesai' },
            { n: 'Diperiksa', k: D.jam_diperiksa, c: 'selesai' },
            { n: 'Ditimbang', k: 'Sedang berlangsung', c: 'sekarang' },
            { n: 'Dihitung', k: 'Menunggu', c: '' },
            { n: 'Selesai', k: 'Menunggu', c: '' }
        ];
        var pill = ['Ditimbang', 'p-biru'];

        if (s === 'diperiksa' && sudahTimbang) {
            L[2] = { n: 'Ditimbang', k: 'Selesai', c: 'selesai' };
            L[3] = { n: 'Dihitung', k: 'Sedang berlangsung', c: 'sekarang' };
            pill = ['Dihitung', 'p-biru'];
        }
        if (s === 'selesai') {
            L.forEach(function (x) { x.c = 'selesai'; });
            L[2].k = 'Selesai'; L[3].k = 'Selesai'; L[4].k = 'Selesai';
            pill = ['Selesai', 'p-hijau'];
        }
        if (s === 'ditolak') {
            L[1] = { n: 'Ditolak', k: 'Setoran ditolak', c: 'gagal' };
            L[2].c = ''; L[2].k = 'Tidak dilanjutkan';
            L[3].k = 'Tidak dilanjutkan'; L[4].k = 'Tidak dilanjutkan';
            pill = ['Ditolak', 'p-merah'];
        }
        if (s === 'diajukan') {
            L[1] = { n: 'Diperiksa', k: 'Menunggu', c: '' };
            L[2] = { n: 'Ditimbang', k: 'Menunggu', c: '' };
            pill = ['Diajukan', 'p-kuning'];
        }

        var h = '';
        L.forEach(function (x, i) {
            var isi = x.c === 'selesai' ? '&#10003;' : (x.c === 'gagal' ? '&times;' : (i + 1));
            h += '<div class="langkah ' + x.c + '"><span class="bulat">' + isi + '</span><div><b>' + esc(x.n) + '</b><small>' + esc(x.k) + '</small></div></div>';
        });
        $('stepper').innerHTML = h;
        $('pill-teks').textContent = pill[0];
        $('pill').className = 'pill ' + pill[1];
    }

    // ---------- baris penimbangan ----------
    function gambarBaris() {
        var h = '';
        rows.forEach(function (r, i) {
            var opsi = '';
            JENIS.forEach(function (j) {
                opsi += '<option value="' + esc(j.id) + '"' + (String(j.id) === String(r.jenis_id) ? ' selected' : '') + '>' + esc(j.nama) + '</option>';
            });
            h += '<div class="baris" data-i="' + i + '">'
                + '<select class="p-jenis"' + (bisaUbah ? '' : ' disabled') + '>' + opsi + '</select>'
                + '<input type="text" class="baca p-harga" readonly value="' + esc(rp(harga(r.jenis_id))) + '">'
                + '<input type="number" class="p-berat" step="0.01" min="0" value="' + esc(r.berat) + '"' + (bisaUbah ? '' : ' disabled') + '>'
                + '<div class="sub p-sub">' + esc(rp(angka(r.berat) * harga(r.jenis_id))) + '</div>'
                + '<button type="button" class="hapus"' + ((bisaUbah && rows.length > 1) ? '' : ' disabled') + ' aria-label="Hapus">'
                + '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg></button>'
                + '</div>';
        });
        $('daftar').innerHTML = h;
        hitung();
    }

    function hitung() {
        var total = 0, berat = 0;
        rows.forEach(function (r) {
            total += Math.round(angka(r.berat) * harga(r.jenis_id));
            berat += angka(r.berat);
        });
        $('total-nilai').textContent = rp(total);
        $('total-berat').textContent = 'Total berat: ' + kg(berat) + ' kg (' + rows.length + ' jenis sampah)';
        $('ringkas-teks').innerHTML = D.status === 'selesai'
            ? 'Transaksi selesai. Saldo sebesar <b>' + esc(rp(D.nilai_tersimpan)) + '</b> sudah dikreditkan ke akun warga <b>' + esc(D.nama) + '</b>.'
            : 'Saldo sebesar <b>' + esc(rp(total)) + '</b> (total <b>' + esc(kg(berat)) + ' kg</b>) akan dikreditkan ke akun warga <b>' + esc(D.nama) + '</b>.';

        $('btn-selesai').disabled = !(bisaUbah && D.timbang && !dirty && total > 0);
        $('btn-simpan').disabled = !bisaUbah;
        $('btn-tambah').disabled = !bisaUbah || rows.length >= 10;

        var info = '';
        if (D.status === 'diajukan') { info = 'Selesaikan pemeriksaan dulu di halaman Pemeriksaan Setoran.'; }
        else if (D.status === 'ditolak') { info = 'Setoran ini ditolak, jadi tidak bisa ditimbang.'; }
        else if (D.status === 'selesai') { info = 'Transaksi ini sudah selesai.'; }
        else if (!D.pemeriksaan) { info = 'Simpan hasil pemeriksaan dulu sebelum menimbang.'; }
        else if (dirty || !D.timbang) { info = 'Tekan "Simpan Hasil Penimbangan" dulu sebelum menyelesaikan transaksi.'; }
        $('info-status').textContent = info;
        gambarStepper();
    }

    function isi() {
        $('i-kode').textContent = D.kode;
        $('i-nama').textContent = D.nama;
        $('i-nomor').textContent = D.nomor;
        $('i-jadwal').textContent = D.jadwal;
        JENIS = D.jenis;
        rows = D.items.map(function (x) { return { jenis_id: x.jenis_id, berat: x.berat }; });
        bisaUbah = D.status === 'diperiksa' && D.pemeriksaan;

        // kalau harga berubah sejak disimpan, nilai di server beda dengan hitungan layar -> wajib simpan ulang
        var total = 0;
        rows.forEach(function (r) { total += Math.round(angka(r.berat) * harga(r.jenis_id)); });
        dirty = D.timbang && Math.round(D.nilai_tersimpan) !== total;

        gambarBaris();
    }

    async function muat() {
        try {
            D = await api('/setoran/' + ID + '/penimbangan/data');
            isi();
        } catch (e) {
            toast(e.message);
        }
    }

    // ---------- aksi ----------
    $('daftar').addEventListener('input', function (e) {
        var baris = e.target.closest('.baris');
        if (!baris) { return; }
        var r = rows[baris.dataset.i];
        if (e.target.classList.contains('p-berat')) { r.berat = e.target.value; }
        baris.querySelector('.p-sub').textContent = rp(angka(r.berat) * harga(r.jenis_id));
        dirty = true;
        hitung();
    });

    $('daftar').addEventListener('change', function (e) {
        var baris = e.target.closest('.baris');
        if (!baris || !e.target.classList.contains('p-jenis')) { return; }
        rows[baris.dataset.i].jenis_id = e.target.value;
        baris.querySelector('.p-harga').value = rp(harga(e.target.value));
        baris.querySelector('.p-sub').textContent = rp(angka(rows[baris.dataset.i].berat) * harga(e.target.value));
        dirty = true;
        hitung();
    });

    $('daftar').addEventListener('click', function (e) {
        var tombol = e.target.closest('.hapus');
        if (!tombol || tombol.disabled) { return; }
        rows.splice(tombol.closest('.baris').dataset.i, 1);
        dirty = true;
        gambarBaris();
    });

    $('btn-tambah').addEventListener('click', function () {
        var dipakai = rows.map(function (r) { return String(r.jenis_id); });
        var baru = JENIS.filter(function (j) { return dipakai.indexOf(String(j.id)) === -1; })[0] || JENIS[0];
        rows.push({ jenis_id: baru ? baru.id : '', berat: '' });
        dirty = true;
        gambarBaris();
    });

    $('btn-simpan').addEventListener('click', async function () {
        var pakai = {};
        for (var i = 0; i < rows.length; i++) {
            if (angka(rows[i].berat) <= 0) { toast('Isi berat untuk semua jenis sampah.'); return; }
            if (pakai[rows[i].jenis_id]) { toast('Jenis sampah tidak boleh dobel.'); return; }
            pakai[rows[i].jenis_id] = true;
        }
        $('btn-simpan').disabled = true;
        try {
            var r = await api('/setoran/' + ID + '/simpan-timbangan', {
                method: 'POST',
                body: JSON.stringify({ items: rows.map(function (x) { return { jenis_id: x.jenis_id, berat: angka(x.berat) }; }) })
            });
            toast(r.message);
            setTimeout(function () { location.href = '/setoran/' + ID + '/perhitungan'; }, 600);
            return;
        } catch (e) {
            toast(e.message);
        }
        muat();
    });

    async function selesaikan() {
        $('galat').style.display = 'none';
        $('btn-selesai').disabled = true;
        try {
            var r = await api('/setoran/' + ID + '/selesaikan', { method: 'POST' });
            toast(r.message);
            muat();
        } catch (e) {
            $('galat-teks').textContent = e.message;
            $('galat').style.display = 'flex';
            $('btn-selesai').disabled = false;
        }
    }
    $('btn-selesai').addEventListener('click', selesaikan);
    $('btn-ulang').addEventListener('click', selesaikan);

    muat();
</script>
</body>
</html>
