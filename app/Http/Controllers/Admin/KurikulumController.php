<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\Prodi;
use Illuminate\Http\Request;

class KurikulumController extends Controller
{
    public function index()
    {
        $userRole = (int)session('siakad_user_role');
        $query = Kurikulum::with('prodi');
        if ($userRole === 17) {
            $dekanProdiIds = Prodi::getFacultyProdiIdsForDekan();
            $query->whereIn('ID_PRODI', $dekanProdiIds);
        }
        $data = $query->get();
        return view('admin.kurikulum.index', compact('data'));
    }

    public function create()
    {
        $userRole = (int)session('siakad_user_role');
        $prodi = $userRole === 17 ? Prodi::getFacultyProdisForDekan() : Prodi::where('ID_PRODI', '!=', 1)->get();
        return view('admin.kurikulum.create', compact('prodi'));
    }

    public function store(Request $request)
    {
        Kurikulum::create($request->all());
        return redirect()->route('kurikulum.index');
    }

    public function edit(Kurikulum $kurikulum)
    {
        $userRole = (int)session('siakad_user_role');
        $prodi = $userRole === 17 ? Prodi::getFacultyProdisForDekan() : Prodi::where('ID_PRODI', '!=', 1)->get();
        return view('admin.kurikulum.edit', compact('kurikulum', 'prodi'));
    }

    public function update(Request $request, Kurikulum $kurikulum)
    {
        $kurikulum->update($request->all());
        return redirect()->route('kurikulum.index');
    }

    public function destroy(Kurikulum $kurikulum)
    {
        $kurikulum->delete();
        return redirect()->route('kurikulum.index');
    }
}