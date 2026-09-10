<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\PL;
use App\Models\CPL;
use App\Models\CPLPL;
use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPLPLController extends Controller
{
    public function index(Request $request)
    {
        $userRole = session('siakad_user_role');
        $token    = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId  = session('siakad_user_prodi_id');

        $selectedProdi = $request->get('program_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $selectedProdi = $prodiId;
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }

        if ($userRole == 5 && !$selectedProdi) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting    = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester'     => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen di CPLPLController: ' . $e->getMessage());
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
                if (!empty($prodiIds)) {
                    $selectedProdi = reset($prodiIds);
                }
            }
        }

        // Get PL list
        $plQuery = PL::query();
        if ($selectedProdi) {
            $plQuery->where('program_id', $selectedProdi);
        }
        $pls = $plQuery->orderBy('kode_pl')->get();

        // Get CPL list
        $cplQuery = CPL::query();
        if ($selectedProdi) {
            $cplQuery->where('program_id', $selectedProdi);
        }
        $cpls = $cplQuery->orderBy('kode_cpl')->get();

        // Get Matrix mappings
        $mappingsQuery = CPLPL::with('pls', 'cpls');
        if ($selectedProdi) {
            $mappingsQuery->where('program_id', $selectedProdi);
        }
        $auditData = $mappingsQuery->get();

        $matrix = [];
        $plTotals = [];
        foreach ($auditData as $m) {
            $matrix[$m->id_cpl][$m->id_pl] = (float)$m->bobot;
            if (!isset($plTotals[$m->id_pl])) {
                $plTotals[$m->id_pl] = 0;
            }
            $plTotals[$m->id_pl] += (float)$m->bobot;
        }

        $data = $pls;

        return view('prodi.cplpl.index', compact('data', 'auditData', 'pls', 'cpls', 'matrix', 'plTotals', 'selectedProdi', 'programs'));
    }

    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }
        return view('prodi.cplpl.create', compact('programs'));
    }

    public function getPLByProgram($program_id)
    {
        $pl = PL::where('program_id', $program_id)->get();
        return response()->json($pl);
    }

    public function getCPLByPL($pl_id)
    {
        $cpl = CPL::where('id_pl', $pl_id)->get();
        return response()->json($cpl);
    }

    public function storeMatrix(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole  = session('siakad_user_role');
        $prodiId   = session('siakad_user_prodi_id');
        $programId = $request->input('program_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $programId != $prodiId) {
            abort(403, 'Anda hanya dapat mengelola matriks prodi Anda sendiri.');
        }

        $matrix = $request->input('matrix', []);

        foreach ($matrix as $cplId => $plWeights) {
            foreach ($plWeights as $plId => $val) {
                if ($val !== '' && $val !== null) {
                    $bobotVal = (float)str_replace(',', '.', $val);
                    if ($bobotVal > 0) {
                        CPLPL::updateOrCreate(
                            [
                                'id_cpl'     => $cplId,
                                'id_pl'      => $plId,
                                'program_id' => $programId,
                            ],
                            [
                                'bobot' => $bobotVal,
                            ]
                        );
                    } else {
                        CPLPL::where('id_cpl', $cplId)
                            ->where('id_pl', $plId)
                            ->where('program_id', $programId)
                            ->delete();
                    }
                } else {
                    CPLPL::where('id_cpl', $cplId)
                        ->where('id_pl', $plId)
                        ->where('program_id', $programId)
                        ->delete();
                }
            }
        }

        return redirect()->route('cplpl.index', ['program_id' => $programId])
            ->with('success', 'Matriks Pemetaan CPL ke Profil Lulusan (PL) berhasil disimpan.');
    }

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        CPLPL::create($request->all());
        return redirect()->route('cplpl.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cplpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $pl = PL::where('program_id', $prodiId)->get();
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $pl = PL::all();
            $cpl = CPL::all();
        }
        return view('prodi.cplpl.edit', compact('cplpl', 'programs', 'pl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cplpl->program_id != $prodiId || $request->program_id != $prodiId)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cplpl->update($request->all());
        return redirect()->route('cplpl.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cplpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cplpl->delete();
        return redirect()->route('cplpl.index');
    }
}