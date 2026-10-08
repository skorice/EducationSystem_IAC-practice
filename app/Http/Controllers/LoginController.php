<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LoginController extends Controller
{
    public function show()
    {
        return Inertia::render('Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt([
            'login' => $credentials['login'],
            'password' => $credentials['password'],
            'status' => 'Активен',
        ])) {
            return back()->withErrors([
                'login' => 'Неверный логин или пароль.',
            ]);
        }

        $request->session()->regenerate();
        $request->user()->update([
            'last_login_at' => now(),
        ]);

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
