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
        $query = \App\Models\PL::has('cpl_pls');

        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $query->where('program_id', $prodiId);
        } elseif ($userRole == 5) {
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

            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            }
            $query->whereIn('program_id', $prodiIds);
        } elseif ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }

        $data = $query->paginate(20);
        $data->appends($request->all());

        // For auditing and mapping lookup, get all mapping records from cpl_pl table
        $auditQuery = CPLPL::with('pls', 'cpls');
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $auditQuery->where('program_id', $prodiId);
        } elseif ($request->filled('program_id')) {
            $auditQuery->where('program_id', $request->program_id);
        }
        $auditData = $auditQuery->get();

        return view('prodi.cplpl.index', compact('data', 'auditData'));
    }

    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $programs = Prodi::all();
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

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        CPLPL::create($request->all());
        return redirect()->route('cplpl.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $cplpl = CPLPL::findOrFail($id);
        $programs = Prodi::all();
        $pl = PL::all();
        $cpl = CPL::all();
        return view('prodi.cplpl.edit', compact('cplpl', 'programs', 'pl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $cplpl = CPLPL::findOrFail($id);
        $cplpl->update($request->all());
        return redirect()->route('cplpl.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $cplpl = CPLPL::findOrFail($id);
        $cplpl->delete();
        return redirect()->route('cplpl.index');
    }
}