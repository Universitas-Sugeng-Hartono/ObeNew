<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;

use App\Models\{Prodi, Matkul, Dosen, DosenMatkul};
use App\Models\CPMK;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPMKController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        $query = CPMK::with('matkuls');
        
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
                    $response = Http::withToken($token)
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

            $query->whereHas('matkuls', function ($q) use ($taughtMatkuls) {
                $q->whereIn('kode_mk', $taughtMatkuls);
            });
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $query->where('program_id', $prodiId);
        } elseif ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }
        if ($request->filled('id_matkul')) {
            $query->where('id_cpmk', $request->id_matkul);
        }
        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('prodi.cpmk.index', compact('data', 'programs'));
    }

    public function create(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }

        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        return view('prodi.cpmk.create', compact('programs', 'selectedMatkul'));
    }

    public function getMatkulByProdi($id)
    {
        $query = Matkul::where('id_prodi', $id);
        
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        
        if ($userRole == 5) {
            $taughtMK = [];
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
                        $taughtMK = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMK) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMK = \App\Models\DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            if (!empty($taughtMK)) {
                $query->whereIn('kode_mk', $taughtMK);
            }
            // Jika taughtMK kosong (API offline & tidak ada DosenMatkul),
            // tampilkan semua mata kuliah untuk prodi ini agar form tetap bisa digunakan
        }
        
        $matkul = $query->get();
        return response()->json($matkul);
    }

    public function getCPMKByMatkul($id)
    {
        $cpmks = CPMK::where('id_cpmk', $id)->get();
        return response()->json($cpmks);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=template_cpmk.csv',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0'
        ];

        $columns = ['Kode CPMK', 'Deskripsi CPMK'];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['CPMK-1', 'Contoh Deskripsi CPMK']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'id_cpmk' => 'required',
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            foreach ($request->bulk as $row) {
                CPMK::create([
                    'id_cpmk' => $request->id_cpmk,
                    'program_id' => $request->program_id,
                    'kode_cpmk' => $row['kode_cpmk'],
                    'deskripsi' => $row['deskripsi'],
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Bulk CPMK berhasil diimport!']);
        }

        $request->validate([
            'id_cpmk' => 'required',
            'kode_cpmk' => 'required|string|max:50',
            'deskripsi' => 'required|string',
            'program_id' => 'required'
        ]);

        if ($userRole == 5) {
            $matkul = Matkul::findOrFail($request->id_cpmk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        $cpmk = CPMK::create($request->all());
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $cpmk, 'message' => 'CPMK berhasil disimpan!']);
        }
        return redirect()->route('cpmk.index');
    }

    public function edit($id)
    {
        $cpmk = CPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if ($userRole == 5) {
            $matkul = Matkul::findOrFail($cpmk->id_cpmk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        $matkul = Matkul::all();
        return view('prodi.cpmk.edit', compact('matkul', 'cpmk'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_cpmk' => 'required',
            'kode_cpmk' => 'required|string|max:50',
            'deskripsi' => 'required|string',
        ]);
        $cpmk = CPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        if ($userRole == 5) {
            $matkul = Matkul::findOrFail($cpmk->id_cpmk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        $cpmk->update($request->all());
        return redirect()->route('cpmk.index');
    }

    public function destroy($id)
    {
        $cpmk = CPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        if ($userRole == 5) {
            $matkul = Matkul::findOrFail($cpmk->id_cpmk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        $cpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'CPMK berhasil dihapus!']);
        }
        return redirect()->route('cpmk.index');
    }

    public function getCPMKByProdiAndMatkul($program_id, $id_matkul)
    {
        $cpmk = CPMK::where('program_id', $program_id)
            ->where('id_cpmk', $id_matkul)
            ->get();
        return response()->json($cpmk);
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
                $response = Http::withToken($token)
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
            $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
            if ($dosen) {
                $taughtMatkuls = \App\Models\DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
            }
        }
        
        return $taughtMatkuls;
    }
}