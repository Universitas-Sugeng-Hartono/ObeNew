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
        $query = CPMKCPL::query();

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
        } else {
            $programs = Prodi::all();
            if ($request->filled('program_id')) {
                $query->where('program_id', $request->program_id);
            }
        }

        if ($request->filled('id_matkul')) {
            $query->where('id_matkul', $request->id_matkul);
        }
        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('prodi.cpmkcpl.index', compact('data', 'programs'));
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
        $matkul = CPMK::with('matkuls')
            ->where('program_id', $program_id)
            ->select('id_cpmk')
            ->distinct()
            ->get();
        return response()->json($matkul);
    }

    public function getCpmkByProgramAndMatkul($program_id, $id_cpmk)
    {
        $cpmks = CPMK::where('program_id', $program_id)
            ->where('id_cpmk', $id_cpmk)
            ->get();

        return response()->json($cpmks);
    }

    public function getByMatkul($matkul_id)
    {
        $data = CPMKCPL::with(['cpmks.matkuls', 'cpls'])
            ->whereHas('cpmks', function ($query) use ($matkul_id) {
                $query->where('id_cpmk', $matkul_id);
            })->get();
        return response()->json($data);
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($request->has('matrix')) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'matrix' => 'required|array',
            ]);

            $idMatkul = $request->id_matkul;
            $programId = $request->program_id;

            \DB::beginTransaction();
            try {
                // Delete existing cpmkcpl and Statistik for CPMKs of this course
                $cpmkIds = CPMK::where('id_cpmk', $idMatkul)->pluck('id');
                
                CPMKCPL::whereIn('id_cpmk', $cpmkIds)->delete();
                Statistik::whereIn('id_cpmk', $cpmkIds)->delete();

                // Save new mappings from matrix
                foreach ($request->matrix as $cpmkId => $cpls) {
                    foreach ($cpls as $cplId => $bobotValue) {
                        if ($bobotValue !== null && $bobotValue !== '' && (float)$bobotValue > 0) {
                            $cpmkcpl = CPMKCPL::create([
                                'id_cpmk' => $cpmkId,
                                'id_cpl' => $cplId,
                                'bobot' => (float)$bobotValue,
                                'program_id' => $programId,
                            ]);

                            Statistik::create([
                                'id_cpmk' => $cpmkId,
                                'id_cpl' => $cplId,
                                'rata_rata_cpmk' => (float)$bobotValue,
                                'rata_rata_cpl' => 0,
                                'program_id' => $programId,
                            ]);
                        }
                    }
                }

                \DB::commit();

                return response()->json(['success' => true, 'message' => 'Matriks Bobot CPL berhasil disimpan!']);
            } catch (\Exception $e) {
                \DB::rollBack();
                \Log::error('Gagal menyimpan matriks CPL: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
                return response()->json(['success' => false, 'message' => 'Gagal menyimpan matriks: ' . $e->getMessage()], 500);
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
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpmkcpl = CPMKCPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpmkcpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        $cpmks = CPMK::with('matkuls')->get();
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $cpl = CPL::all();
        }
        return view('prodi.cpmkcpl.edit', compact('cpmks', 'cpmkcpl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cpmk->update($request->all());
        return redirect()->route('cpmkcpl.index');
    }

    public function destroy($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpmk->program_id != $prodiId) {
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