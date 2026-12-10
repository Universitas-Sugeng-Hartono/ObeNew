<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SkalaNilai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class SkalaNilaiController extends Controller
{
    public function index()
    {
        $data = SkalaNilai::orderBy('batas_bawah', 'desc')->get();
        return view('admin.skala_nilai.index', compact('data'));
    }

    public function syncFromAPI()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $token = session('siakad_token');
        
        $response = null;
        if ($token) {
            $response = Http::withToken($token)
                ->acceptJson()
                ->get('https://siakad.sugenghartono.ac.id/api/skala-nilai');
        }

        if (!$response || !$response->successful()) {
            $response = Http::acceptJson()->get('https://siakad.sugenghartono.ac.id/api/skala-nilai-public');
        }

        if ($response && $response->successful()) {
            $skalaList = $response->json()['data'] ?? [];

            DB::beginTransaction();
            try {
                foreach ($skalaList as $skala) {
                    SkalaNilai::updateOrCreate(
                        ['id_siakad' => $skala['id']],
                        [
                            'nilai_huruf' => $skala['nilai_huruf'],
                            'batas_bawah' => $skala['batas_bawah'],
                            'batas_atas'  => $skala['batas_atas'],
                            'nilai_angka' => $skala['nilai_angka'],
                        ]
                    );
                }
                DB::commit();
                return redirect('/skala-nilai')->with('success', 'Sinkronisasi berhasil: ' . count($skalaList) . ' skala nilai diperbarui dari SIAKAD.');
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Gagal menyimpan data skala nilai:', ['message' => $e->getMessage()]);
                return redirect('/skala-nilai')->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
            }
        }

        return redirect('/skala-nilai')->with('error', 'Gagal mengambil data skala nilai dari SIAKAD.');
    }
}
