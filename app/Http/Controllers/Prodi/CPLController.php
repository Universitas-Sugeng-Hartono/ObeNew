<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\PL;
use App\Models\CPL;
use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPLController extends Controller
{
    public function index(Request $request)
    {
        $query = CPL::with('pls');

        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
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

        $data = $query->paginate(20);
        return view('prodi.cpl.index', compact('data', 'programs'));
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
            $pl = PL::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $pl = PL::all();
        }
        return view('prodi.cpl.create', compact('pl', 'programs'));
    }

    public function getPLByProgram($program_id)
    {
        $pls = PL::where('program_id', $program_id)->get();
        return response()->json($pls);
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

        $request->validate([
            'kode_cpl' => 'required|string|max:50',
            'id_pl' => 'required',
            'program_id' => 'required',
            'deskripsi_cpl' => 'required|string'
        ]);

        CPL::create($request->all());
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil ditambahkan');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }
        $pl = PL::where('program_id', $cpl->program_id)->get();
        return view('prodi.cpl.edit', compact('cpl', 'programs', 'pl'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cpl->program_id != $prodiId || $request->program_id != $prodiId)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $request->validate([
            'kode_cpl' => 'required|string|max:50',
            'id_pl' => 'required',
            'program_id' => 'required',
            'deskripsi_cpl' => 'required|string'
        ]);

        $cpl->update($request->all());
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil diupdate');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cpl->delete();
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil dihapus');
    }
}