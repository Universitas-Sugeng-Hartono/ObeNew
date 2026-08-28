<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Prodi;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DB;

class MahasiswaController extends Controller
{
    // public function index()
    // {
    //     $data = Mahasiswa::with('prodis')->get();
    //     $token = session('siakad_token');

    //     if (!$token) {
    //         return redirect('/admin')->with('error', 'Token tidak ditemukan. Silakan login ulang.');
    //     }

    //     $response = Http::withToken($token)
    //         ->acceptJson()
    //         ->get('https://siakad.sugenghartono.ac.id/api/get-data-mahasiswa');

    //     if ($response->successful()) {
    //         $datas = $response->json();
    //         return view('mahasiswa.index', compact('data', 'datas'));
    //     } else {
    //         return redirect('/admin')->with('error', 'Gagal mengambil data dashboard dari SIAKAD.');
    //     }
    // }
    public function index()
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        $query = Mahasiswa::with('prodis');

        if ($userRole == 5) {
            $studentNims = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-students', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadStudents = $response->json('data') ?? [];
                        foreach ($siakadStudents as $s) {
                            if (isset($s['nim'])) {
                                Mahasiswa::updateOrCreate(
                                    ['nim' => $s['nim']],
                                    [
                                        'nama' => $s['name'],
                                        'angkatan' => $s['angkatan'] ?? date('Y'),
                                        'prodi' => $s['id_prodi']
                                    ]
                                );
                            }
                        }
                        $studentNims = array_column($siakadStudents, 'nim');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mahasiswa dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            // Fallback to local DB if API empty/offline
            if (empty($studentNims)) {
                $taughtMatkuls = [];
                if ($dosenNip) {
                    $normalizedNip = ltrim($dosenNip, '0');
                    $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                    if ($dosen) {
                        $taughtMatkuls = \App\Models\DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                    }
                }
                
                if (!empty($taughtMatkuls)) {
                    $localNims = \App\Models\Nilai::whereIn('kode_mk', $taughtMatkuls)->pluck('nim')->toArray();
                    $localAssesmentNims = \App\Models\NilaiAssesment::whereIn('id_assesment', function($q) use ($taughtMatkuls) {
                        $q->select('id')->from('assesment')->whereIn('id_matkul', function($q2) use ($taughtMatkuls) {
                            $q2->select('id')->from('matakuliah')->whereIn('kode_mk', $taughtMatkuls);
                        });
                    })->pluck('nim')->toArray();
                    $studentNims = array_unique(array_merge($localNims, $localAssesmentNims));
                }
            }

            if (!empty($studentNims)) {
                $query->whereIn('nim', $studentNims);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $data = $query->simplePaginate(15);
        return view('admin.mahasiswa.index', compact('data'));
    }

    public function syncFromAPI()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $token = session('siakad_token');
        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('http://127.0.0.1:8081/api/get-data-mahasiswa');

        if ($response->successful()) {
            $mahasiswaList = $response->json()['data'];
            DB::beginTransaction();
            try {
                foreach ($mahasiswaList as $mhs) {
                    Mahasiswa::updateOrCreate(
                        ['nim' => $mhs['nim']],
                        [
                            'nama'     => $mhs['name'],
                            'angkatan' => $mhs['tahun_masuk'],
                            'prodi'    => $mhs['id_prodi'],
                            'phone'    => $mhs['phone'],
                        ]
                    );
                }
                DB::commit();
                return redirect('/mahasiswa')->with('success', 'Data mahasiswa berhasil disimpan.');
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect('/mahasiswa')->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
            }
        }

        return redirect('/mahasiswa')->with('error', 'Gagal mengambil data dari SIAKAD.');
    }


    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $prodi = Prodi::all();
        return view('admin.mahasiswa.create', compact('prodi'));
    }

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        Mahasiswa::create($request->all());
        return redirect()->route('mahasiswa.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $mahasiswa = Mahasiswa::findOrFail($id);
        return view('admin.mahasiswa.edit', compact('mahasiswa'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $mahasiswa = Mahasiswa::findOrFail($id);
        $mahasiswa->update($request->all());
        return redirect()->route('mahasiswa.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $mahasiswa = Mahasiswa::findOrFail($id);
        $mahasiswa->delete();
        return redirect()->route('mahasiswa.index');
    }
}
