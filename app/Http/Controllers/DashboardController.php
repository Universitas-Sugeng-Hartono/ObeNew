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

            // Sesuaikan Jumlah Mata Kuliah & Dosen di Dashboard dari data OBE & SIAKAD
            if (in_array((int)$userRole, [4, 7]) && $prodiId) {
                if (empty($datas['data']['jml_matkul'])) {
                    $datas['data']['jml_matkul'] = Matkul::where('id_prodi', $prodiId)->count();
                }
                if (empty($datas['data']['jml_dosen'])) {
                    try {
                        $datas['data']['jml_dosen'] = \Illuminate\Support\Facades\DB::table('acc_tess_new.lecture')->where('id_prodi', $prodiId)->count();
                    } catch (\Exception $e) {}
                }
            } elseif ((int)$userRole == 5) {
                // Khusus Dosen (Role 5), hitung mata kuliah yang diampu saja
                $taughtKodes = Matkul::getTaughtMatkulCodes();
                if (!empty($taughtKodes)) {
                    $datas['data']['jml_matkul'] = Matkul::whereIn('kode_mk', $taughtKodes)->count();
                }
                // Jika $taughtKodes kosong, biarkan dari response SIAKAD API
            } else {
                $datas['data']['jml_matkul'] = Matkul::count();
                if (empty($datas['data']['jml_dosen'])) {
                    try {
                        $datas['data']['jml_dosen'] = \Illuminate\Support\Facades\DB::table('acc_tess_new.lecture')->count();
                    } catch (\Exception $e) {}
                }
            }

            return view('layout.app', compact('datas'));
        } else {
            return redirect('/admin')->with('error', 'Gagal mengambil data dashboard dari SIAKAD.');
        }
    }
}