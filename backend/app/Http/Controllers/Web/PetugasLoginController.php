<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PetugasLoginController extends Controller
{
    private const PESAN_SALAH = 'Email atau kata sandi salah';

    /** GET /masuk */
    public function form(): View
    {
        return view('petugas.login');
    }

    /** POST /masuk  { identitas, password, peran: petugas|pengurus, ingat } */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:150'],
            'password'  => ['required', 'string', 'max:255'],
            'peran'     => ['required', 'in:petugas,pengurus'],
        ]);

        $identitas = trim($data['identitas']);
        $kunci = 'web-login:' . $request->ip() . '|' . strtolower($identitas);

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            return $this->gagal("Terlalu banyak percobaan. Coba lagi dalam {$detik} detik.");
        }

        $user = str_contains($identitas, '@')
            ? User::where('email', strtolower($identitas))->first()
            : User::where('no_hp', $this->normalizePhone($identitas))->first();

        // Hash::check tetap dipanggil walau user tidak ada, supaya waktu respons relatif sama.
        $hashPembanding = $user?->password
            ?? '$2y$12$usesomesillystringforsalt.invalidhashinvalidhashinvalidhashxx';

        $cocok = Hash::check($data['password'], $hashPembanding)
            && $user
            && $user->role === $data['peran'];

        if (! $cocok) {
            RateLimiter::hit($kunci, 60);

            return $this->gagal(self::PESAN_SALAH);
        }

        if ($user->status_akun !== 'aktif') {
            RateLimiter::hit($kunci, 60);

            $pesan = $user->status_akun === 'menunggu_verifikasi'
                ? 'Akun Anda masih menunggu verifikasi.'
                : 'Akun Anda tidak aktif. Hubungi pengurus RT / admin.';

            return $this->gagal($pesan);
        }

        RateLimiter::clear($kunci);

        Auth::login($user, $request->boolean('ingat'));
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    /** POST /keluar */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function gagal(string $pesan): RedirectResponse
    {
        return back()
            ->withInput(request()->only('identitas', 'peran', 'ingat'))
            ->with('galat', $pesan);
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }
}
