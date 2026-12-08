<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    /** Accept a NIM/username or an email, but always deliver the reset link to the account email. */
    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Masukkan NIM, username, atau email akun Anda.',
        ]);

        $identifier = trim($data['identifier']);
        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        // Keep the response identical whether an account exists or not (prevents account enumeration).
        if ($user && $user->is_active && filled($user->email)) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', 'Jika akun aktif ditemukan dan memiliki email terdaftar, instruksi reset password telah dikirim ke email akun tersebut.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password berhasil direset. Silakan masuk menggunakan password baru.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status === Password::INVALID_TOKEN ? 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan reset baru.' : 'Email tidak ditemukan pada akun yang terdaftar.')]);
    }
}
