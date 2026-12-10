<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class ProdiController extends Controller
{
    public function syncFromAPI()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $token = session('siakad_token');

        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('https://siakad.sugenghartono.ac.id/api/prodis');

        if ($response->successful()) {
            $prodiList = $response->json()['data'];

            DB::beginTransaction();
            try {
                foreach ($prodiList as $prodi) {
                    Prodi::updateOrCreate(
                        ['ID_PRODI' => $prodi['ID_PRODI']],
                        [
                            'NAMA_PRODI' => $prodi['NAMA_PRODI'],
                            'FAKULTAS' => $prodi['FAKULTAS'] ?? '-',
                        ]
                    );
                }
                DB::commit();
                return redirect()->route('prodi.index')->with('success', 'Sinkron berhasil: ' . count($prodiList) . ' prodi.');
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Gagal menyimpan data prodi:', ['message' => $e->getMessage()]);
                return redirect()->route('prodi.index')->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
            }
        }

        return redirect()->route('prodi.index')->with('error', 'Gagal mengambil data dari SIAKAD.');
    }

    public function index()
    {
        $userRole = (int)session('siakad_user_role');
        $data = $userRole === 17 ? Prodi::getFacultyProdisForDekan() : Prodi::where('ID_PRODI', '!=', 1)->get();
        return view('admin.prodi.index', compact('data'));
    }

    public function create()
    {
        return view('admin.prodi.create');
    }

    public function store(Request $request)
    {
        Prodi::create($request->all());
        return redirect()->route('prodi.index');
    }

    public function edit($id)
    {
        $prodi = Prodi::findOrFail($id);
        return view('admin.prodi.edit', compact('prodi'));
    }

    public function update(Request $request, $id)
    {
        $prodi = Prodi::findOrFail($id);
        $prodi->update($request->all());
        return redirect()->route('prodi.index');
    }

    public function destroy($id)
    {
        $prodi = Prodi::findOrFail($id);
        $prodi->delete();
        return redirect()->route('prodi.index');
    }
}
