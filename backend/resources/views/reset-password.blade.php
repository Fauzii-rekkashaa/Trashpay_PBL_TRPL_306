<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Kata Sandi - TrashPay</title>
    <style>
        body { font-family: Arial, sans-serif; background: #E8F5E9; margin: 0; padding: 24px 16px; color: #1A1A1A; }
        .card { max-width: 420px; margin: 40px auto; background: #fff; border-radius: 16px; padding: 28px 24px; box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        h1 { color: #1B5E20; font-size: 22px; margin: 0 0 6px; }
        p.sub { color: #757575; font-size: 14px; margin: 0 0 20px; line-height: 1.5; }
        label { display: block; font-size: 13px; font-weight: bold; margin: 14px 0 6px; }
        input { width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #ccc; border-radius: 10px; font-size: 15px; background: #EEF1F8; }
        button { width: 100%; margin-top: 22px; padding: 14px; border: 0; border-radius: 12px; background: #2E7D32; color: #fff; font-size: 16px; font-weight: bold; cursor: pointer; }
        button:disabled { opacity: .6; cursor: default; }
        .pw { position: relative; }
        .pw input { padding-right: 48px; }
        .pw .eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: auto; margin: 0; padding: 8px; background: transparent; border: 0; border-radius: 8px; color: #757575; cursor: pointer; line-height: 0; }
        .pw .eye:hover { color: #2E7D32; }
        .err { background: #FDECEA; color: #C62828; padding: 10px 12px; border-radius: 10px; font-size: 13px; margin-bottom: 12px; display: none; }
        .ok { background: #E8F5E9; color: #1B5E20; padding: 16px; border-radius: 12px; font-size: 15px; line-height: 1.5; display: none; }
    </style>
</head>
<body>
<div class="card">
    <h1>TrashPay</h1>

    <div id="ok" class="ok">
        <strong>Kata sandi berhasil diubah.</strong><br>
        Silakan kembali ke aplikasi TrashPay lalu masuk dengan kata sandi baru.
    </div>

    <div id="formArea">
        <p class="sub">Buat kata sandi baru untuk akun Anda. Minimal 8 karakter, mengandung huruf dan angka.</p>
        <div id="err" class="err"></div>

        <form id="form">
            <label for="password">Kata sandi baru</label>
            <div class="pw">
                <input id="password" type="password" required autocomplete="new-password">
                <button type="button" class="eye" data-target="password" aria-label="Tampilkan kata sandi"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>

            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <div class="pw">
                <input id="password_confirmation" type="password" required autocomplete="new-password">
                <button type="button" class="eye" data-target="password_confirmation" aria-label="Tampilkan kata sandi"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>

            <button id="btn" type="submit">Simpan Kata Sandi</button>
        </form>
    </div>
</div>

<script>
    // Token dan email dibaca dari tautan: /reset-password?token=...&email=...
    const q = new URLSearchParams(location.search);
    const token = q.get('token');
    const email = q.get('email');

    const err = document.getElementById('err');
    const btn = document.getElementById('btn');

    function showErr(msg) { err.textContent = msg; err.style.display = 'block'; }

    if (!token || !email) {
        showErr('Tautan tidak lengkap. Minta tautan baru dari aplikasi.');
        btn.disabled = true;
    }

    const ICON_EYE = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
    const ICON_EYE_OFF = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

    // Ikon mata: tampilkan/sembunyikan kata sandi (tiap kolom sendiri-sendiri)
    document.querySelectorAll('.eye').forEach((b) => {
        b.addEventListener('click', () => {
            const input = document.getElementById(b.dataset.target);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.innerHTML = show ? ICON_EYE_OFF : ICON_EYE;
            b.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    document.getElementById('form').addEventListener('submit', async (e) => {
        e.preventDefault();
        err.style.display = 'none';
        btn.disabled = true;

        try {
            const res = await fetch('/api/reset-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    token: token,
                    email: email,
                    password: document.getElementById('password').value,
                    password_confirmation: document.getElementById('password_confirmation').value,
                }),
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok) {
                document.getElementById('formArea').style.display = 'none';
                document.getElementById('ok').style.display = 'block';
                return;
            }
            if (res.status === 429) {
                showErr('Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');
            } else if (data.errors) {
                showErr(Object.values(data.errors).flat().join(' '));
            } else {
                showErr(data.message || 'Terjadi kesalahan. Coba lagi.');
            }
        } catch (ex) {
            showErr('Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
        }
        btn.disabled = false;
    });
</script>
</body>
</html>
