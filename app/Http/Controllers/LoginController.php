<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Auth;
use Session;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{

    protected $maxAttempts = 3;
    protected $decayMinutes = 2;

    public function __construct()
    {
        $this->middleware('guest:web')->except('postLogout');
    }

    public function getLogin()
    {
        return view('login');
    }

    // public function postLogin(Request $request)
    // {
    //     $input = $request->input('email');
    //     $password = $request->input('password');

    //     $credentials = [
    //         'email' => $input,
    //         'password' => $password,
    //     ];

    //     if (Auth::attempt($credentials)) {
    //         return redirect('/home');
    //     } else {
    //         Session::flash('error', 'Email/Nomor atau Password Salah');
    //         return redirect('/admin');
    //     }
    // }

    public function postLogin(Request $request)
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post('http://127.0.0.1:8081/api/login', [
            'email' => $request->email,
            'password' => $request->password,
        ]);
        
        if ($response->successful()) {
            $data = $response->json('data');
            $token = $data['access_token'] ?? null;
            $user = $data['user'] ?? [];
    
            if ($token) {
                session([
                    'siakad_token' => $token,
                    'siakad_user_id' => $user['id'] ?? null,
                    'siakad_user_name' => $user['name'] ?? 'Pengguna',
                    'siakad_user_email' => $user['email'] ?? null,
                    'siakad_user_username' => $user['username'] ?? null,
                    'siakad_user_role' => $user['role'] ?? null,
                    'siakad_user_nidn' => $user['nidn'] ?? null,
                    'siakad_user_prodi_id' => $user['id_prodi'] ?? null,
                ]);
                return redirect('/home');
            }
            else {
                return back()->with('error', 'Token tidak tersedia di response.');
            }
        }
        return back()->with('error', 'Login gagal: ' . $response->json('message'));
    }

    public function postLogout(Request $request)
    {
        session()->forget('siakad_token');
        // Http::withToken(session('siakad_token'))->post('https://siakad.sugenghartono.ac.id/api/logout');
        session()->flush();
        return redirect('/');
    }
}