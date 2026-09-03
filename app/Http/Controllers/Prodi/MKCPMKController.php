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
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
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

        $mkcpmk->delete();
        return redirect()->route('mkcpmk.index');
    }
}