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
            $query->where('program_id', $prodiId);
        } elseif ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }

        if ($request->filled('id_matkul')) {
            $query->where('id_matkul', $request->id_matkul);
        }
        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('prodi.cpmkcpl.index', compact('data'));
    }

    public function create(Request $request)
    {
        $programs = Prodi::all();
        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        $matkul = Matkul::all();
        $cpl = CPL::all();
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
        $cpmkcpl = CPMKCPL::create($request->all());
        Statistik::create([
            'id_cpmk' => $request->input('id_cpmk'),
            'id_cpl' => $request->input('id_cpl'),
            'rata_rata_cpmk' => $cpmkcpl->bobot,
            'program_id' => $cpmkcpl->program_id,
            // 'rata_rata_cpl' => $cpmk->id
        ]);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $cpmkcpl, 'message' => 'Bobot CPMK-CPL berhasil disimpan!']);
        }
        return redirect()->route('cpmkcpl.index');
    }

    public function edit($id)
    {
        $cpmkcpl = CPMKCPL::findOrFail($id);
        $cpmks = CPMK::with('matkuls')->get();
        $cpl = CPL::all();
        return view('prodi.cpmkcpl.edit', compact('cpmks', 'cpmkcpl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        $cpmk = CPMKCPL::findOrFail($id);
        $cpmk->update($request->all());
        return redirect()->route('cpmkcpl.index');
    }

    public function destroy($id)
    {
        $cpmk = CPMKCPL::findOrFail($id);
        $cpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Bobot CPMK-CPL berhasil dihapus!']);
        }
        return redirect()->route('cpmkcpl.index');
    }
}