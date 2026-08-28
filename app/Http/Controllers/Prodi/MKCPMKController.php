<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use App\Models\CPMK;
use App\Models\{MKCPMK, Prodi};
use Illuminate\Http\Request;

class MKCPMKController extends Controller
{
    public function index(Request $request)
    {
        $query = MKCPMK::query();

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $query->where('program_id', $prodiId);
        } elseif ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }

        $data = $query->paginate(20);
        return view('prodi.mkcpmk.index', compact('data'));
    }

    public function create()
    {
        $matkul = Matkul::all();
        $cpmk = CPMK::all();
        $programs = Prodi::all();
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
        MKCPMK::create($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function edit($id)
    {
        $mkcpmk = MKCPMK::findOrFail($id);
        $matkul = Matkul::all();
        $cpmk = CPMK::all();
        return view('prodi.mkcpmk.edit', compact('matkul', 'mkcpmk', 'cpmk'));
    }

    public function update(Request $request, $id)
    {
        $mkcpmk = MKCPMK::findOrFail($id);
        $mkcpmk->update($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function destroy($id)
    {
        $mkcpmk = MKCPMK::findOrFail($id);
        $mkcpmk->delete();
        return redirect()->route('mkcpmk.index');
    }
}