<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk ke Dashboard Petugas - TrashPay</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; background: #E8F5E9; margin: 0; padding: 24px 16px; color: #1F2A24; min-height: 100vh; }
        .wrap { max-width: 446px; margin: 70px auto 0; }
        .card { background: #fff; border-radius: 18px; padding: 32px; box-shadow: 0 4px 18px rgba(0,0,0,.08); }
        .brand { display: flex; align-items: center; justify-content: center; gap: 10px; color: #1B7A2E; font-size: 22px; font-weight: 600; }
        .logo { width: 40px; height: 40px; border-radius: 10px; background: #237F32; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        h1 { text-align: center; font-size: 26px; margin: 18px 0 4px; }
        .sub { text-align: center; color: #5E6B64; font-size: 15px; margin: 0 0 22px; }

        .tabs { display: flex; gap: 4px; background: #E6EBE8; border: 1px solid #D5DCD8; border-radius: 10px; padding: 4px; }
        .tabs input { position: absolute; opacity: 0; pointer-events: none; }
        .tabs label { flex: 1; text-align: center; padding: 9px 0; border-radius: 8px; font-size: 13px; font-weight: 600; color: #5E6B64; cursor: pointer; }
        .tabs input:checked + label { background: #fff; color: #1B7A2E; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .tabs input:focus-visible + label { outline: 2px solid #237F32; }

        .alert { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 18px; padding: 12px 14px; border: 1px solid #E5484D; background: #FFE9EB; color: #8A0F16; border-radius: 8px; font-size: 13px; }
        .alert button { background: none; border: 0; color: #8A0F16; font-size: 18px; cursor: pointer; padding: 0 4px; }

        label.lbl { display: block; font-size: 13px; font-weight: 600; margin: 18px 0 8px; }
        .row { display: flex; justify-content: space-between; align-items: baseline; }
        .row a { color: #1B7A2E; font-size: 13px; font-weight: 600; text-decoration: none; }
        .field { position: relative; }
        .field input[type=text], .field input[type=password] { width: 100%; padding: 13px 44px 13px 14px; border: 1px solid #D5DCD8; border-radius: 8px; font-size: 15px; background: #fff; color: #1F2A24; }
        .field input:focus { outline: 2px solid #237F32; border-color: #237F32; }
        .field .eye { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: 0; color: #5E6B64; cursor: pointer; padding: 6px; line-height: 0; }

        .ingat { display: flex; align-items: center; gap: 8px; margin-top: 16px; font-size: 13px; color: #5E6B64; }
        .btn { width: 100%; margin-top: 20px; padding: 14px; border: 0; border-radius: 8px; background: #237F32; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #1B6A29; }
        .info { margin-top: 22px; padding-top: 14px; border-top: 1px solid #E6EBE8; text-align: center; font-size: 12.5px; color: #5E6B64; }
        .foot { text-align: center; margin-top: 22px; font-size: 12.5px; color: #1B4D25; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="brand"><span class="logo">&#9851;</span> TrashPay</div>
        <h1>Masuk ke Dashboard Pengelola</h1>
        <p class="sub">Bank Sampah Plamo Garden</p>

        <form method="POST" action="{{ route('login.proses') }}" id="form">
            @csrf

            @php $peran = old('peran', 'petugas'); @endphp
            <div class="tabs">
                <input type="radio" name="peran" id="p-petugas" value="petugas" {{ $peran === 'petugas' ? 'checked' : '' }}>
                <label for="p-petugas">Petugas</label>
                <input type="radio" name="peran" id="p-pengurus" value="pengurus" {{ $peran === 'pengurus' ? 'checked' : '' }}>
                <label for="p-pengurus">Pengurus</label>
            </div>

            @if (session('galat') || $errors->any())
                <div class="alert" id="alert" role="alert">
                    <span>{{ session('galat') ?? $errors->first() }}</span>
                    <button type="button" aria-label="Tutup" onclick="document.getElementById('alert').remove()">&times;</button>
                </div>
            @endif

            <label class="lbl" for="identitas">Email/Username</label>
            <div class="field">
                <input type="text" id="identitas" name="identitas" value="{{ old('identitas') }}"
                       placeholder="petugas@plamogarden.id" autocomplete="username" required>
            </div>

            <div class="row">
                <label class="lbl" for="password">Kata Sandi</label>
                <a href="#">Lupa kata sandi?</a>
            </div>
            <div class="field">
                <input type="password" id="password" name="password" placeholder="Masukkan kata sandi"
                       autocomplete="current-password" required>
                <button type="button" class="eye" id="eye" aria-label="Tampilkan kata sandi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>

            <label class="ingat">
                <input type="checkbox" name="ingat" value="1" {{ old('ingat') ? 'checked' : '' }}>
                Ingat sesi saya di perangkat ini
            </label>

            <button type="submit" class="btn" id="btn">Masuk sebagai Petugas</button>
        </form>

        <div class="info">Akun Warga hanya dapat masuk melalui aplikasi mobile</div>
    </div>
    <div class="foot">&copy; 2026 TrashPay &bull; Bank Sampah Plamo Garden</div>
</div>

<script>
    var btn = document.getElementById('btn');
    function ubahTombol() {
        var p = document.querySelector('input[name=peran]:checked').value;
        btn.textContent = 'Masuk sebagai ' + (p === 'pengurus' ? 'Pengurus' : 'Petugas');
    }
    document.querySelectorAll('input[name=peran]').forEach(function (r) { r.addEventListener('change', ubahTombol); });
    ubahTombol();

    document.getElementById('eye').addEventListener('click', function () {
        var i = document.getElementById('password');
        i.type = i.type === 'password' ? 'text' : 'password';
    });
</script>
</body>
</html>
