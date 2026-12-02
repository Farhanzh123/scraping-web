<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function view()
    {
        // Jika user sudah login, langsung arahkan ke /shopee
        if (Auth::check()) {
            return redirect('/shopee');
        }

        // Jika belum login, tampilkan view form login (resources/views/login.blade.php)
        return view('Login');
    }

    /**
     * Menangani proses autentikasi saat form login dikirim.
     */
    public function login(Request $request)
    {
        // Validasi input
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Cek kredensial
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $request->session()->regenerate();
            return redirect()->intended('/shopee');
        }

        return back()->withErrors(['email' => 'Email atau password salah.']);
    }
}
