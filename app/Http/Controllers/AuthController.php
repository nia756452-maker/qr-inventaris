<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session('is_admin')) {
            return redirect()->route('inventory.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated =$request->validate([
            'access_code' => 'required|string',
            'password'    => 'required|string',
        ]);

        $expectedCode = strtoupper(trim((string) env('ADMIN_ACCESS_CODE', 'FAIR')));$expectedPassword = (string) env('ADMIN_PASSWORD', 'F@ir2026#QR!9');

        $inputCode = strtoupper(trim($validated['access_code']));
        $inputPassword =$validated['password'];

        if ($inputCode ===$expectedCode && hash_equals($expectedPassword,$inputPassword)) {
            $request->session()->regenerate();$request->session()->put('is_admin', true);
            $request->session()->put('admin_code',$inputCode);

            return redirect()->route('inventory.index')->with('success', 'Berhasil masuk ke akun utama.');
        }

        return back()->withInput()->with('error', 'Kode akses atau kata sandi salah.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['is_admin', 'admin_code']);
        $request->session()->invalidate();$request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun utama.');
    }
}