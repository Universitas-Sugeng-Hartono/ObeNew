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
        $data = Kurikulum::with('prodi')->get();
        return view('admin.kurikulum.index', compact('data'));
    }

    public function create()
    {
        $prodi = Prodi::all();
        return view('admin.kurikulum.create', compact('prodi'));
    }

    public function store(Request $request)
    {
        Kurikulum::create($request->all());
        return redirect()->route('kurikulum.index');
    }

    public function edit(Kurikulum $kurikulum)
    {
        $prodi = Prodi::all();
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