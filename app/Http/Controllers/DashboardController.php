<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function index()
    {
        $token = session('siakad_token');

        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan. Silakan login ulang.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('http://127.0.0.1:8081/api/dashboard');

        if ($response->successful()) {
            $datas = $response->json();

            return view('layout.app', compact('datas'));
        } else {
            return redirect('/admin')->with('error', 'Gagal mengambil data dashboard dari SIAKAD.');
        }
    }
}