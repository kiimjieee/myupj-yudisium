<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['username' => ['required','string'], 'password' => ['required','string']]);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'NIM / username atau password tidak sesuai.'])->onlyInput('username');
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['username' => 'Akun ini sudah tidak aktif. Hubungi Tim ICT jika memerlukan akses.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->forget(['active_role', 'active_program_id', 'active_unit_id', 'active_module']);

        if (count($user->assignedRoleNames()) > 1) {
            return redirect()->route('gate.roles');
        }

        return redirect()->route('gate.menu');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
