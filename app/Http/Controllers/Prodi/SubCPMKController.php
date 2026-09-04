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

        $query = SubCPMK::with(['cpmks', 'matkuls', 'prodis']);

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
        } elseif ($userRole == 5) {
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

            if ($request->filled('program_id')) {
                $query->where('program_id', $request->program_id);
            } elseif (!empty($prodiIds)) {
                $query->whereIn('program_id', $prodiIds);
            }
        } else {
            $programs = Prodi::all();
            if ($request->filled('program_id')) {
                $query->where('program_id', $request->program_id);
            }
        }

        $auditData = (clone $query)->get();
        $data = $query->paginate(20);
        $data->appends($request->all());

        return view('prodi.subcpmk.index', compact('data', 'programs', 'auditData'));
    }

    public function create()
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else if ($userRole == 5) {
            $programs = Prodi::all();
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
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        } else {
            $programs = Prodi::all();
        }

        return view('prodi.subcpmk.create', compact('programs'));
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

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
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $subcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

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

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else if ($userRole == 5) {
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
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        } else {
            $programs = Prodi::all();
        }

        return view('prodi.subcpmk.edit', compact('subcpmk', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $subcpmk = SubCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($subcpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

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

        $subcpmk->update($request->all());
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $subcpmk = SubCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            if ($subcpmk->program_id && $subcpmk->program_id != $prodiId) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.'], 403);
                }
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
            }
        }

        if ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $matkul = $subcpmk->matkuls;
                if (!$matkul && $subcpmk->id_matkul) {
                    $matkul = Matkul::find($subcpmk->id_matkul);
                }
                if ($matkul && !in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $subcpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Sub CPMK berhasil dihapus!']);
        }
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
