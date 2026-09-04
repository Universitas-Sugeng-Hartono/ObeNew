<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use App\Models\CPMK;
use App\Models\{MKCPMK, Prodi, Dosen, DosenMatkul};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MKCPMKController extends Controller
{
    public function index(Request $request)
    {
        $token    = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId  = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        $selectedProdi = $request->get('program_id');
        if ($prodiId) {
            $selectedProdi = $prodiId;
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            if (!$selectedProdi && $programs->isNotEmpty()) {
                $selectedProdi = $programs->first()->ID_PRODI;
            }
        }

        // Matkuls list
        $matkulQuery = Matkul::query();
        if ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            $matkulQuery->whereIn('kode_mk', $taughtMatkuls);
        } elseif ($selectedProdi) {
            $matkulQuery->where('id_prodi', $selectedProdi);
        }
        $matkuls = $matkulQuery->orderBy('kode_mk')->get();

        // CPMK list for selected prodi
        $cpmkQuery = CPMK::query();
        if ($selectedProdi) {
            $cpmkQuery->where('program_id', $selectedProdi);
        }
        $cpmks = $cpmkQuery->orderBy('kode_cpmk')->get();

        // Matrix mapping data from mk_cpmk table
        $mappingsQuery = MKCPMK::with('matkuls', 'cpmks');
        if ($selectedProdi) {
            $mappingsQuery->where('program_id', $selectedProdi);
        }
        $auditData = $mappingsQuery->get();

        $matrix = [];
        $cpmkTotals = [];
        foreach ($auditData as $m) {
            $matrix[$m->id_mk][$m->id_cpmk] = (float)$m->bobot;
            if (!isset($cpmkTotals[$m->id_cpmk])) {
                $cpmkTotals[$m->id_cpmk] = 0;
            }
            $cpmkTotals[$m->id_cpmk] += (float)$m->bobot;
        }

        return view('prodi.mkcpmk.index', compact('matkuls', 'cpmks', 'auditData', 'matrix', 'cpmkTotals', 'selectedProdi', 'programs'));
    }

    public function storeMatrix(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');
        $programId = $request->input('program_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programId = $prodiId;
        }

        $taughtMatkuls = [];
        if ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
        }

        $matrixData = $request->input('matrix', []);

        foreach ($matrixData as $idMk => $cpmks) {
            $matkul = Matkul::find($idMk);
            if ($userRole == 5 && (!$matkul || !in_array($matkul->kode_mk, $taughtMatkuls))) {
                continue; // Skip matkul outside lecturer's scope
            }

            $itemProgramId = $programId ?? ($matkul ? $matkul->id_prodi : null);

            foreach ($cpmks as $idCpmk => $bobotVal) {
                $bobot = (float) str_replace(',', '.', $bobotVal);
                if ($bobot > 0) {
                    MKCPMK::updateOrCreate(
                        [
                            'id_mk' => $idMk,
                            'id_cpmk' => $idCpmk,
                        ],
                        [
                            'program_id' => $itemProgramId,
                            'bobot' => $bobot
                        ]
                    );
                } else {
                    MKCPMK::where('id_mk', $idMk)
                        ->where('id_cpmk', $idCpmk)
                        ->delete();
                }
            }
        }

        return redirect()->back()->with('success', 'Matriks Bobot MK - CPMK berhasil diperbarui.');
    }

    public function create()
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $matkul = Matkul::where('id_prodi', $prodiId)->get();
            $cpmk = CPMK::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $matkul = Matkul::all();
            $cpmk = CPMK::all();
        }
        return view('prodi.mkcpmk.create', compact('matkul', 'cpmk', 'programs'));
    }

    public function getMatkulssByProdi($id)
    {
        $matkul = Matkul::where('id_prodi', $id)->get();
        return response()->json($matkul);
    }

    public function getCPMKByProdi($id)
    {
        $cpmk = CPMK::where('program_id', $id)->get();
        return response()->json($cpmk);
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($userRole == 5) {
            $matkul = Matkul::find($request->id_mk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!$matkul || !in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        MKCPMK::create($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function edit($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $mkcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengedit mata kuliah ini.');
            }
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $matkul = Matkul::where('id_prodi', $prodiId)->get();
            $cpmk = CPMK::where('program_id', $prodiId)->get();
        } else {
            $matkul = Matkul::all();
            $cpmk = CPMK::all();
        }
        return view('prodi.mkcpmk.edit', compact('matkul', 'mkcpmk', 'cpmk'));
    }

    public function update(Request $request, $id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($mkcpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk memperbarui mata kuliah ini.');
            }
        }

        $mkcpmk->update($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function destroy($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $mkcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus mata kuliah ini.');
            }
        }

        $mkcpmk->delete();
        return redirect()->route('mkcpmk.index');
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
                    Matkul::syncTaughtCourses($siakadCourses);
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
        
        return $taughtMatkuls;
    }
}