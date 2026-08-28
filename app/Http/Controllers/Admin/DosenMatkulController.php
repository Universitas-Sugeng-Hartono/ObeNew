<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use App\Models\Matkul;
use Illuminate\Http\Request;

class DosenMatkulController extends Controller
{
    public function index()
    {
        $data = DosenMatkul::with('dosens', 'matkuls')->get();
        return view('admin.dos_matkul.index', compact('data'));
    }

    public function create()
    {
        $dosen = Dosen::all();
        $matkul = Matkul::all();
        return view('admin.dos_matkul.create', compact('dosen', 'matkul'));
    }

    public function store(Request $request)
    {
        DosenMatkul::create($request->all());
        return redirect()->route('dosenmatkul.index');
    }

    public function edit($id)
    {
        $dosen = DosenMatkul::findOrFail($id);
        $dosens = Dosen::all();
        $matkul = Matkul::all();
        return view('admin.dos_matkul.edit', compact('dosen', 'dosens', 'matkul'));
    }

    public function update(Request $request, $id)
    {
        $dosen = DosenMatkul::findOrFail($id);
        $dosen->update($request->all());
        return redirect()->route('dosenmatkul.index');
    }

    public function destroy($id)
    {
        $dosen = DosenMatkul::findOrFail($id);
        $dosen->update($request->all());
        return redirect()->route('dosenmatkul.index');
    }
}
