<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);
        if (! str_contains($credentials['email'], '@')) {
            $credentials['email'] .= '@example.test';
        }

        if (! Auth::attempt($credentials + ['locked' => false])) {
            return back()->withErrors('Tên đăng nhập hoặc mật khẩu không đúng.');
        }
        $request->session()->regenerate();
        $request->session()->put('access_version', (int) $request->user()->access_version);
        \App\Services\AdminDashboard::log($request->user(), 'Đăng nhập', 'Truy cập hệ thống');

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
