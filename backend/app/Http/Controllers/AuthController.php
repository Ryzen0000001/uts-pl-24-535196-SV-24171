<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ValidationMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], ValidationMessages::messages(), ValidationMessages::attributes());

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            // warning: percobaan masuk gagal. Email dan kata sandi tidak
            // dicatat karena keduanya data pribadi/rahasia.
            Log::warning('auth.login_gagal', [
                'aksi' => 'masuk ke aplikasi',
                'sebab' => 'kredensial tidak cocok',
            ]);

            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        Log::info('auth.login_berhasil', [
            'user_id' => $user->id,
            'aksi' => 'masuk ke aplikasi',
        ]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('spa')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
