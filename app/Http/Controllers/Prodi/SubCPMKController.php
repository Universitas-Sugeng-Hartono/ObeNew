<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;

use App\Models\SubCPMK;
use App\Models\Prodi;
use App\Models\CPMK;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;

class SubCPMKController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        $query = SubCPMK::with(['cpmks.matkuls', 'prodis']);

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }

        if ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();

            // Filter SubCPMK by taught matkuls
            $query->whereHas('cpmks.matkuls', function ($q) use ($taughtMatkuls) {
                $q->whereIn('kode_mk', $taughtMatkuls);
            });
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $query->where('program_id', $prodiId);
        } elseif ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }

        $auditQuery = clone $query;
        $auditData = $auditQuery->get();

        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('prodi.subcpmk.index', compact('data', 'programs', 'auditData'));
    }

    public function create()
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        $programs = Prodi::all();

        if ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
                $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            }
            // Jika masih kosong, fallback ke semua prodi
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        }

        return view('prodi.subcpmk.create', compact('programs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

        $userRole = session('siakad_user_role');
        if ($userRole == 5) {
            $cpmk = CPMK::with('matkuls')->findOrFail($request->id_cpmk);
            $matkul = $cpmk->matkuls;
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        SubCPMK::create($request->all());
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $subcpmk = SubCPMK::findOrFail($id);
        
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        if ($userRole == 5) {
            $cpmk = CPMK::with('matkuls')->findOrFail($subcpmk->id_cpmk);
            $matkul = $cpmk->matkuls;
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $programs = Prodi::all();

        if ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
                $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            }
            // Jika masih kosong, fallback ke semua prodi
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        }

        return view('prodi.subcpmk.edit', compact('subcpmk', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

        $subcpmk = SubCPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        if ($userRole == 5) {
            $cpmk = CPMK::with('matkuls')->findOrFail($subcpmk->id_cpmk);
            $matkul = $cpmk->matkuls;
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $subcpmk->update($request->all());
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $subcpmk = SubCPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        if ($userRole == 5) {
            $cpmk = CPMK::with('matkuls')->findOrFail($subcpmk->id_cpmk);
            $matkul = $cpmk->matkuls;
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $subcpmk->delete();
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil dihapus.');
    }

    public function getByCPMK($id_cpmk)
    {
        $subcpmk = SubCPMK::where('id_cpmk', $id_cpmk)->get();
        return response()->json($subcpmk);
    }

    private function getTaughtMatkulCodes()
    {
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        
        $taughtMatkuls = [];
        if ($token) {
            try {
                $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->acceptJson()
                    ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                        'tahun_ajaran' => $tahunAjaranSetting,
                        'semester' => $semesterSetting
                    ]);

                if ($response->successful()) {
                    $siakadCourses = $response->json('data') ?? [];
                    \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                    $taughtMatkuls = array_column($siakadCourses, 'code');
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil mata kuliah dosen: ' . $e->getMessage());
            }
        }

        if (empty($taughtMatkuls) && $dosenNip) {
            $normalizedNip = ltrim($dosenNip, '0');
            $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
            if ($dosen) {
                $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
            }
        }
        
        return $taughtMatkuls;
    }
}
