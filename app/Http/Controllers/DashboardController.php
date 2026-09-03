<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use App\Models\Matkul;

class DashboardController extends Controller
{
    public function index()
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan. Silakan login ulang.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('http://127.0.0.1:8081/api/dashboard');

        if ($response->successful()) {
            $datas = $response->json();

            // Khusus Admin Prodi (Role 4/7), sesuaikan Jumlah Mata Kuliah di Dashboard ke Prodi miliknya saja
            if (in_array((int)$userRole, [4, 7]) && $prodiId) {
                $datas['data']['jml_matkul'] = Matkul::where('id_prodi', $prodiId)->count();
            }

            return view('layout.app', compact('datas'));
        } else {
            return redirect('/admin')->with('error', 'Gagal mengambil data dashboard dari SIAKAD.');
        }
    }
}