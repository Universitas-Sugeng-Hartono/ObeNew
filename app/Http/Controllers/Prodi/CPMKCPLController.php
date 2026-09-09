<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use App\Models\CPMK;
use App\Models\CPMKCPL;
use App\Models\{CPL, Prodi, Statistik};
use Illuminate\Http\Request;

class CPMKCPLController extends Controller
{
    public function index(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $taughtMatkuls = [];
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            $selectedProdi = $request->get('program_id');
            if (!$selectedProdi || !in_array($selectedProdi, $prodiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        } else {
            $programs = Prodi::all();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
        }

        if ($request->filled('program_id') && ($userRole != 5 || (isset($prodiIds) && in_array($request->program_id, $prodiIds)))) {
            $selectedProdi = $request->program_id;
        }

        $matkulQuery = Matkul::where('id_prodi', $selectedProdi);
        if ($userRole == 5) {
            $matkulQuery->whereIn('kode_mk', $taughtMatkuls);
        }
        $matkuls = $matkulQuery->get();
        $selectedMatkulId = $request->get('id_matkul');

        $cpls = CPL::where('program_id', $selectedProdi)->get();

        $cpmks = collect();
        if ($selectedMatkulId) {
            $cpmkIdsFromMatrix = \App\Models\MKCPMK::where('id_mk', $selectedMatkulId)->pluck('id_cpmk');
            $directCpmkIds = CPMK::where('id_cpmk', $selectedMatkulId)->pluck('id');
            $allCpmkIds = $cpmkIdsFromMatrix->merge($directCpmkIds)->unique()->toArray();

            $cpmks = CPMK::whereIn('id', $allCpmkIds)->get();
        } else {
            $cpmks = CPMK::where('program_id', $selectedProdi)->get();
        }

        $cpmkIds = $cpmks->pluck('id')->toArray();
        $rawMappings = CPMKCPL::where('program_id', $selectedProdi)
            ->whereIn('id_cpmk', $cpmkIds)
            ->get();

        $matrix = [];
        $cplTotals = [];

        foreach ($rawMappings as $m) {
            $matrix[$m->id_cpmk][$m->id_cpl] = (float)$m->bobot;
            if (!isset($cplTotals[$m->id_cpl])) {
                $cplTotals[$m->id_cpl] = 0;
            }
            $cplTotals[$m->id_cpl] += (float)$m->bobot;
        }

        $allProdiCpmks = CPMK::where('program_id', $selectedProdi)->get();

        $allRawMappings = CPMKCPL::where('program_id', $selectedProdi)->get();
        $prodiMatrix = [];
        foreach ($allRawMappings as $m) {
            $prodiMatrix[$m->id_cpmk][$m->id_cpl] = (float)$m->bobot;
        }

        $query = CPMKCPL::where('program_id', $selectedProdi);
        if ($selectedMatkulId) {
            $query->whereIn('id_cpmk', $cpmkIds);
        }
        $data = $query->paginate(20)->appends($request->all());

        return view('prodi.cpmkcpl.index', compact(
            'data', 'programs', 'selectedProdi', 'matkuls', 'selectedMatkulId', 
            'cpls', 'cpmks', 'matrix', 'cplTotals', 'allProdiCpmks', 'prodiMatrix'
        ));
    }

    public function create(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $cpl = CPL::all();
        }
        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        $matkul = Matkul::all();
        return view('prodi.cpmkcpl.create', compact('matkul', 'cpl', 'programs', 'selectedMatkul'));
    }

    public function getMatkulsByProdi($id)
    {
        $matkul = CPMK::where('program_id', $id)->get();
        return response()->json($matkul);
    }

    public function getCPLByProdi($id)
    {
        $cpl = CPL::where('program_id', $id)->get();
        return response()->json($cpl);
    }

    public function getMatkulByProdi($program_id)
    {
        $matkul = Matkul::where('id_prodi', $program_id)->get();
        return response()->json($matkul);
    }

    public function getCpmkByProgramAndMatkul($program_id, $id_cpmk)
    {
        $mkCpmks = \App\Models\MKCPMK::with('cpmks')
            ->where('id_mk', $id_cpmk)
            ->get();

        $cpmks = collect();
        foreach ($mkCpmks as $m) {
            if ($m->cpmks) {
                $cpmks->push($m->cpmks);
            }
        }

        if ($cpmks->isEmpty()) {
            $cpmks = CPMK::where('program_id', $program_id)->get();
        }

        return response()->json($cpmks->values());
    }

    public function getByMatkul($matkul_id)
    {
        $matkul = \App\Models\Matkul::find($matkul_id);
        $cpmkIds = \App\Models\MKCPMK::where('id_mk', $matkul_id)->pluck('id_cpmk');
        $directCpmkIds = \App\Models\CPMK::where('id_cpmk', $matkul_id)->pluck('id');
        $allCpmkIds = $cpmkIds->merge($directCpmkIds)->unique()->toArray();

        if (empty($allCpmkIds) && $matkul) {
            $allCpmkIds = \App\Models\CPMK::where('program_id', $matkul->id_prodi)->pluck('id')->toArray();
        }

        $data = CPMKCPL::with(['cpmks', 'cpls'])
            ->whereIn('id_cpmk', $allCpmkIds)
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Bobot CPL CPMK hanya dapat diinput oleh Kaprodi.'], 403);
            }
            abort(403, 'Bobot CPL CPMK hanya dapat diinput oleh Kaprodi.');
        }

        if (in_array($userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($request->has('matrix')) {
            $request->validate([
                'id_matkul' => 'nullable',
                'program_id' => 'required',
                'matrix' => 'required|array',
            ]);

            $idMatkul = $request->id_matkul;
            $programId = $request->program_id;

            \DB::beginTransaction();
            try {
                $allCpmkIds = [];
                if ($idMatkul) {
                    $cpmkIds = \App\Models\MKCPMK::where('id_mk', $idMatkul)->pluck('id_cpmk');
                    $directCpmkIds = CPMK::where('id_cpmk', $idMatkul)->pluck('id');
                    $allCpmkIds = $cpmkIds->merge($directCpmkIds)->unique()->toArray();
                }

                if (!empty($allCpmkIds)) {
                    CPMKCPL::whereIn('id_cpmk', $allCpmkIds)->delete();
                    Statistik::whereIn('id_cpmk', $allCpmkIds)->delete();
                } else if (!empty($request->matrix)) {
                    $keys = array_keys($request->matrix);
                    CPMKCPL::whereIn('id_cpmk', $keys)->delete();
                    Statistik::whereIn('id_cpmk', $keys)->delete();
                }

                // Save new mappings from matrix
                foreach ($request->matrix as $cpmkId => $cpls) {
                    foreach ($cpls as $cplId => $bobotValue) {
                        if ($bobotValue !== null && $bobotValue !== '') {
                            // Convert Indonesian decimal format (comma) to standard dot format
                            $parsedBobot = (float)str_replace(',', '.', $bobotValue);
                            
                            if ($parsedBobot > 0) {
                                $cpmkcpl = CPMKCPL::create([
                                    'id_cpmk' => $cpmkId,
                                    'id_cpl' => $cplId,
                                    'bobot' => $parsedBobot,
                                    'program_id' => $programId,
                                ]);

                                Statistik::create([
                                    'id_cpmk' => $cpmkId,
                                    'id_cpl' => $cplId,
                                    'rata_rata_cpmk' => $parsedBobot,
                                    'rata_rata_cpl' => 0,
                                    'program_id' => $programId,
                                ]);
                            }
                        }
                    }
                }

                \DB::commit();

                return redirect()->back()->with('success', 'Matriks Bobot CPL berhasil disimpan!');
            } catch (\Exception $e) {
                \DB::rollBack();
                \Log::error('Gagal menyimpan matriks CPL: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
                return redirect()->back()->with('error', 'Gagal menyimpan matriks: ' . $e->getMessage());
            }
        }

        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            foreach ($request->bulk as $row) {
                // Find CPMK by code and id_cpmk (which is the matkul ID)
                $cpmk = CPMK::where('id_cpmk', $request->input('id_matkul'))
                    ->where('kode_cpmk', $row['kode_cpmk'])
                    ->first();
                // Find CPL by code and program_id (which is the prodi ID)
                $cpl = CPL::where('program_id', $request->input('program_id'))
                    ->where('kode_cpl', $row['kode_cpl'])
                    ->first();
                
                if ($cpmk && $cpl) {
                    $cpmkcpl = CPMKCPL::updateOrCreate(
                        [
                            'id_cpmk' => $cpmk->id,
                            'id_cpl' => $cpl->id,
                            'program_id' => $request->input('program_id'),
                        ],
                        [
                            'bobot' => $row['bobot']
                        ]
                    );

                    Statistik::updateOrCreate(
                        [
                            'id_cpmk' => $cpmk->id,
                            'id_cpl' => $cpl->id,
                            'program_id' => $request->input('program_id'),
                        ],
                        [
                            'rata_rata_cpmk' => $row['bobot'],
                            'rata_rata_cpl' => 0
                        ]
                    );
                }
            }

            return response()->json(['success' => true, 'message' => 'Bulk CPMK-CPL berhasil diimport!']);
        }

        $cpmkcpl = CPMKCPL::create($request->all());
        Statistik::create([
            'id_cpmk' => $request->input('id_cpmk'),
            'id_cpl' => $request->input('id_cpl'),
            'rata_rata_cpmk' => $cpmkcpl->bobot,
            'rata_rata_cpl' => 0,
            'program_id' => $cpmkcpl->program_id,
        ]);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $cpmkcpl, 'message' => 'Bobot CPMK-CPL berhasil disimpan!']);
        }
        return redirect()->route('cpmkcpl.index');
    }

    public function edit($id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            abort(403, 'Bobot CPL CPMK hanya dapat diubah oleh Kaprodi.');
        }

        $cpmkcpl = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && $cpmkcpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        $cpmks = CPMK::with('matkuls')->get();
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $cpl = CPL::all();
        }
        return view('prodi.cpmkcpl.edit', compact('cpmks', 'cpmkcpl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            abort(403, 'Bobot CPL CPMK hanya dapat diubah oleh Kaprodi.');
        }

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && ($cpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cpmk->update($request->all());
        return redirect()->route('cpmkcpl.index');
    }

    public function destroy($id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Bobot CPL CPMK hanya dapat dihapus oleh Kaprodi.'], 403);
            }
            abort(403, 'Bobot CPL CPMK hanya dapat dihapus oleh Kaprodi.');
        }

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && $cpmk->program_id != $prodiId) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Bobot CPMK-CPL berhasil dihapus!']);
        }
        return redirect()->route('cpmkcpl.index');
    }
}