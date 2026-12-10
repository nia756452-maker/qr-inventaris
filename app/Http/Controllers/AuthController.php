<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    // Contoh akun utama (bisa disesuaikan di .env atau langsung di sini)
    private const ADMIN_CODE = 'ADMIN01';
    private const ADMIN_PASS = 'admin123';

    public function showLogin()
    {
        if (session('is_admin')) {
            return redirect()->route('inventory.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'access_code' => 'required|string',
            'password'    => 'required|string',
        ]);

        $code = strtoupper(trim($request->access_code));
        $pass = $request->password;

        if ($code === self::ADMIN_CODE && $pass === self::ADMIN_PASS) {
            $request->session()->put('is_admin', true);
            $request->session()->put('admin_code', $code);

            return redirect()->route('inventory.index')->with('success', 'Berhasil masuk ke akun utama.');
        }

        return back()->withInput()->with('error', 'Kode atau kata sandi salah.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['is_admin', 'admin_code']);

        return redirect()->route('inventory.scan')->with('success', 'Keluar dari akun utama.');
    }
}