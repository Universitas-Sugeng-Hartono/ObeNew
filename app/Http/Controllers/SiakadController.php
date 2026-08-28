<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SiakadController extends Controller
{
    public function showLoginForm()
    {
        return view('siakad.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $response = Http::asForm()->post('http://127.0.0.1:8081/api/login', [
            'email' => $request->email,
            'password' => $request->password,
        ]);

        if ($response->successful()) {
            $data = $response->json();

            session(['siakad_token' => $data['token'] ?? null]);

            return redirect()->route('siakad.login.form')->with('success', 'Login berhasil');
        }

        return redirect()->back()->with('error', 'Login gagal. Periksa email/password.');
    }
}