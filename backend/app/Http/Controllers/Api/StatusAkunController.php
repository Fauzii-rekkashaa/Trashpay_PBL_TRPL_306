<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusAkunController extends Controller
{
    /**
     * GET /api/status-akun?identitas=email atau no HP
     * Respons: { "diterima": true|false }
     * true hanya jika akun warga tersebut sudah aktif. Selain itu selalu false.
     */
    public function diterima(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:150'],
        ]);

        $identitas = trim($data['identitas']);

        $user = str_contains($identitas, '@')
            ? User::where('email', strtolower($identitas))->first()
            : User::where('no_hp', $this->normalizePhone($identitas))->first();

        $diterima = $user !== null
            && $user->role === 'warga'
            && $user->status_akun === 'aktif';

        return response()->json(['diterima' => $diterima]);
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
