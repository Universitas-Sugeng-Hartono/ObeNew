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
            ->get('https://siakad.sugenghartono.ac.id/api/dashboard');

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
            } elseif ((int)$userRole == 17) {
                // Khusus Dekan (Role 17)
                $facultyInfo   = \App\Models\Prodi::getDekanFacultyInfo();
                $fakultasName  = $facultyInfo['name'];
                $fakultasShort = $facultyInfo['short'];
                $prodis        = \App\Models\Prodi::getFacultyProdisForDekan();
                $prodiIds      = $prodis->pluck('ID_PRODI')->toArray();

                // Ambil jumlah data mata kuliah dari SIAKAD agar sama persis dengan SIAKAD (contoh Informatika 186 MK)
                $siakadMatkulCounts = [];
                try {
                    $siakadMatkulCounts = \Illuminate\Support\Facades\DB::table('acc_tess_new.lesson')
                        ->select('id_prodi', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
                        ->groupBy('id_prodi')
                        ->pluck('total', 'id_prodi')
                        ->toArray();
                } catch (\Exception $e) {
                    try {
                        $allLessonsResp = Http::withToken($token)->acceptJson()->get('https://siakad.sugenghartono.ac.id/api/all-lessons');
                        if ($allLessonsResp->successful()) {
                            $lessonsData = $allLessonsResp->json('data') ?? [];
                            foreach ($lessonsData as $ld) {
                                $pid = $ld['id_prodi'] ?? null;
                                if ($pid) {
                                    $siakadMatkulCounts[$pid] = ($siakadMatkulCounts[$pid] ?? 0) + 1;
                                }
                            }
                        }
                    } catch (\Exception $e2) {}
                }

                foreach ($prodis as $p) {
                    $p->matkul_count = $siakadMatkulCounts[$p->ID_PRODI] ?? Matkul::where('id_prodi', $p->ID_PRODI)->count();
                    $p->cpl_count = \App\Models\CPL::where('program_id', $p->ID_PRODI)->count();
                    $p->pl_count = \App\Models\PL::where('program_id', $p->ID_PRODI)->count();
                }

                $totalMatkul = 0;
                foreach ($prodis as $p) {
                    $totalMatkul += $p->matkul_count;
                }
                $totalCpl = \App\Models\CPL::whereIn('program_id', $prodiIds)->count();
                $totalPl = \App\Models\PL::whereIn('program_id', $prodiIds)->count();
                $totalMahasiswa = \App\Models\Mahasiswa::whereIn('prodi', $prodiIds)->count();

                return view('dekan.dashboard', compact(
                    'datas',
                    'prodis',
                    'fakultasName',
                    'fakultasShort',
                    'totalMatkul',
                    'totalCpl',
                    'totalPl',
                    'totalMahasiswa'
                ));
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