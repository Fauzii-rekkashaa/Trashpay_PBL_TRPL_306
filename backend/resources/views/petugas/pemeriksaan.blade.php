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
    <title>Pemeriksaan Setoran - TrashPay Petugas</title>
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
        .p-diajukan, .p-diperiksa { background: #FFF3CC; color: #8A6500; }
        .p-selesai { background: #DDF3E1; color: #1B7A2E; }
        .p-ditolak { background: #FFE3E5; color: #B3121C; }

        .card { background: #fff; border: 1px solid #E3E8E5; border-radius: 12px; }

        .stepper { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; padding: 20px 24px; margin-top: 20px; }
        .langkah { display: flex; align-items: center; gap: 12px; }
        .bulat { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; background: #E9EEEB; color: #5E6B64; }
        .langkah.selesai .bulat { background: #237F32; color: #fff; }
        .langkah.sekarang .bulat { background: #fff; border: 2px solid #F5B301; color: #1F2A24; }
        .langkah.gagal .bulat { background: #FFE3E5; border: 2px solid #E5484D; color: #B3121C; }
        .langkah b { display: block; font-size: 13px; }
        .langkah small { font-size: 12.5px; color: #5E6B64; }
        .langkah.selesai b { color: #1B7A2E; }

        .grid { display: grid; grid-template-columns: 5fr 7fr; gap: 24px; margin-top: 24px; align-items: start; }
        .panel { padding: 28px 24px; }
        .panel h2 { margin: 0; font-size: 20px; font-weight: 600; }
        .panel .ket { font-size: 13px; color: #5E6B64; margin: 4px 0 0; }
        .panel hr { border: 0; border-top: 1px solid #E3E8E5; margin: 18px 0; }
        .item { margin-bottom: 18px; }
        .item small { display: block; font-size: 12.5px; color: #5E6B64; margin-bottom: 2px; }
        .item .nilai { font-size: 17px; font-weight: 600; }
        .item .nilai.hijau { color: #1B7A2E; }
        .item .biasa { font-size: 15px; }

        label.jdl { display: block; font-size: 13px; font-weight: 600; margin: 18px 0 8px; }
        label.jdl:first-of-type { margin-top: 0; }
        select.besar, textarea { width: 100%; border: 1px solid #D5DCD8; border-radius: 8px; padding: 12px 14px; font-size: 15px; font-family: inherit; color: #1F2A24; background: #fff; }
        textarea { min-height: 82px; resize: vertical; }
        .kondisi { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .kondisi label { display: flex; align-items: center; gap: 10px; border: 1px solid #D5DCD8; border-radius: 8px; padding: 12px; cursor: pointer; font-size: 13px; }
        .kondisi label b { display: block; font-size: 13.5px; }
        .kondisi label span { color: #5E6B64; }
        .kondisi input { accent-color: #237F32; width: 18px; height: 18px; }
        .kondisi label:has(input:checked) { border-color: #237F32; background: #E4F4E7; }
        .aksi { display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #E3E8E5; margin-top: 18px; padding-top: 18px; }
        .aksi button { border: 0; border-radius: 8px; padding: 13px 20px; font-size: 14.5px; font-weight: 600; color: #fff; cursor: pointer; font-family: inherit; }
        .b-tolak { background: #D92D20; } .b-tolak:hover { background: #B42318; }
        .b-terima { background: #237F32; } .b-terima:hover { background: #1B6A29; }
        .aksi button:disabled { opacity: .55; cursor: default; }
        .catatan-status { margin-top: 14px; font-size: 13px; color: #5E6B64; }

        .toast { position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%); background: #1F2A24; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 14px; display: none; z-index: 10; }

        @media (max-width: 1000px) {
            .side { display: none; }
            .grid { grid-template-columns: 1fr; }
            .stepper { grid-template-columns: 1fr 1fr; }
            .kondisi { grid-template-columns: 1fr; }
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
            <h1>Pemeriksaan Setoran</h1>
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
                <span class="pill p-diperiksa" id="pill"><i></i><span id="pill-teks">Diperiksa</span></span>
            </div>

            <div class="card stepper" id="stepper"></div>

            <div class="grid">
                <div class="card panel">
                    <h2>Informasi Setoran</h2>
                    <p class="ket">Data pengajuan warga untuk keperluan pemeriksaan fisik</p>
                    <hr>
                    <div class="item"><small>ID Setoran</small><div class="nilai" id="i-kode">-</div></div>
                    <div class="item"><small>Nama Warga</small><div class="nilai" id="i-nama">-</div></div>
                    <div class="item"><small>No. Antrean</small><div class="nilai hijau" id="i-nomor">-</div></div>
                    <div class="item"><small>Jadwal</small><div class="biasa" id="i-jadwal">-</div></div>
                    <div class="item"><small>Jenis Sampah yang Diajukan</small><div class="biasa" id="i-jenis">-</div></div>
                </div>

                <div class="card panel">
                    <h2>Formulir Pemeriksaan Sampah</h2>
                    <p class="ket">Konfirmasi jenis dan kelayakan sampah sebelum proses penimbangan</p>
                    <hr>

                    <label class="jdl" for="jenis">Jenis Sampah (Konfirmasi)</label>
                    <select class="besar" id="jenis"></select>

                    <label class="jdl">Kondisi Sampah</label>
                    <div class="kondisi">
                        <label><input type="radio" name="kondisi" value="baik" checked><div><b>Baik</b><span>Bersih &amp; terpilah</span></div></label>
                        <label><input type="radio" name="kondisi" value="cukup"><div><b>Cukup</b><span>Perlu pilah ringan</span></div></label>
                        <label><input type="radio" name="kondisi" value="kurang"><div><b>Kurang</b><span>Kotor / basah</span></div></label>
                    </div>

                    <label class="jdl" for="catatan">Catatan Pemeriksaan</label>
                    <textarea id="catatan" maxlength="200" placeholder="Tulis catatan pemeriksaan..."></textarea>

                    <div class="aksi">
                        <button type="button" class="b-tolak" id="btn-tolak">Tolak Setoran</button>
                        <button type="button" class="b-terima" id="btn-terima">Terima dan Lanjut Timbang</button>
                    </div>
                    <div class="catatan-status" id="info-status"></div>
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
    var sudahMulai = false;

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
        if (!r.ok) {
            var pesan = j.message || ('Terjadi kesalahan (' + r.status + ').');
            if (j.errors) { pesan = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0]; }
            throw new Error(pesan);
        }
        return j;
    }

    function stepper(d) {
        var s = d.status;
        var L = [
            { n: 'Diajukan', k: d.jam_diajukan, c: 'selesai' },
            { n: 'Diperiksa', k: 'Sedang berlangsung', c: 'sekarang' },
            { n: 'Ditimbang', k: 'Menunggu', c: '' },
            { n: 'Dihitung', k: 'Menunggu', c: '' },
            { n: 'Selesai', k: 'Menunggu', c: '' }
        ];
        if (s === 'ditolak') {
            L[1] = { n: 'Ditolak', k: 'Setoran ditolak', c: 'gagal' };
            for (var i = 2; i < 5; i++) { L[i].k = 'Tidak dilanjutkan'; }
        }
        if (s === 'selesai') {
            L.forEach(function (x) { x.c = 'selesai'; });
            L[1].k = 'Selesai'; L[2].k = 'Selesai'; L[3].k = 'Selesai'; L[4].k = 'Selesai';
        }
        var h = '';
        L.forEach(function (x, i) {
            var isi = x.c === 'selesai' ? '&#10003;' : (x.c === 'gagal' ? '&times;' : (i + 1));
            h += '<div class="langkah ' + x.c + '"><span class="bulat">' + isi + '</span><div><b>' + esc(x.n) + '</b><small>' + esc(x.k) + '</small></div></div>';
        });
        $('stepper').innerHTML = h;
    }

    function isi(d) {
        $('i-kode').textContent = d.kode;
        $('i-nama').textContent = d.nama;
        $('i-nomor').textContent = d.nomor;
        $('i-jadwal').textContent = d.jadwal;
        $('i-jenis').textContent = d.jenis_diajukan;

        var o = '';
        d.jenis.forEach(function (j) {
            o += '<option value="' + esc(j.id) + '">' + esc(j.label) + '</option>';
        });
        $('jenis').innerHTML = o;
        $('jenis').value = d.jenis_id;

        if (d.kondisi) {
            var r = document.querySelector('input[name=kondisi][value=' + d.kondisi + ']');
            if (r) { r.checked = true; }
        }
        $('catatan').value = d.catatan || '';

        var nama = { diajukan: 'Diajukan', diperiksa: 'Diperiksa', selesai: 'Selesai', ditolak: 'Ditolak' }[d.status] || d.status;
        $('pill-teks').textContent = nama;
        $('pill').className = 'pill p-' + d.status;

        var bisa = d.status === 'diperiksa';
        ['jenis', 'catatan', 'btn-tolak', 'btn-terima'].forEach(function (x) { $(x).disabled = !bisa; });
        document.querySelectorAll('input[name=kondisi]').forEach(function (x) { x.disabled = !bisa; });
        $('info-status').textContent = bisa ? '' : 'Setoran ini berstatus "' + nama + '", jadi tidak bisa diperiksa lagi.';

        stepper(d);
    }

    async function muat() {
        try {
            var d = await api('/setoran/' + ID + '/pemeriksaan/data');
            if (d.status === 'diajukan' && !sudahMulai) {
                sudahMulai = true;
                await api('/setoran/' + ID + '/mulai-periksa', { method: 'POST' });
                d = await api('/setoran/' + ID + '/pemeriksaan/data');
            }
            isi(d);
        } catch (e) {
            toast(e.message);
        }
    }

    function kondisiDipilih() {
        return document.querySelector('input[name=kondisi]:checked').value;
    }

    $('btn-terima').addEventListener('click', async function () {
        $('btn-terima').disabled = true;
        try {
            var r = await api('/setoran/' + ID + '/terima', {
                method: 'POST',
                body: JSON.stringify({ jenis_id: $('jenis').value, kondisi: kondisiDipilih(), catatan: $('catatan').value })
            });
            toast(r.message);
            setTimeout(function () { location.href = '/setoran/' + ID + '/penimbangan'; }, 600);
            return;
        } catch (e) {
            toast(e.message);
        }
        muat();
    });

    $('btn-tolak').addEventListener('click', async function () {
        if ($('catatan').value.trim() === '') { toast('Isi catatan alasan penolakan.'); $('catatan').focus(); return; }
        if (!confirm('Tolak setoran ini?')) { return; }
        $('btn-tolak').disabled = true;
        try {
            var r = await api('/setoran/' + ID + '/tolak', {
                method: 'POST',
                body: JSON.stringify({ kondisi: kondisiDipilih(), catatan: $('catatan').value })
            });
            toast(r.message);
        } catch (e) {
            toast(e.message);
        }
        muat();
    });

    muat();
</script>
</body>
</html>
