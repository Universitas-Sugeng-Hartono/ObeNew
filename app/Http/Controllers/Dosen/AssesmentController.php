<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

use App\Models\Assesment;
use App\Models\Matkul;
use App\Models\Prodi;
use App\Models\Dosen;
use App\Models\DosenMatkul;

class AssesmentController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        $query = Assesment::with(['matkuls', 'prodis']);
        $programs = Prodi::all();

        if ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();

            $query->whereHas('matkuls', function ($q) use ($taughtMatkuls) {
                $q->whereIn('kode_mk', $taughtMatkuls);
            });
        }

        if ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }
        if ($request->filled('id_matkul')) {
            $query->where('id_matkul', $request->id_matkul);
        }
        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('dosen.assesment.index', compact('data', 'programs'));
    }

    public function create(Request $request)
    {
        $programs = Prodi::all();
        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        return view('dosen.assesment.create', compact('programs', 'selectedMatkul'));
    }

    public function store(Request $request)
    {
        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            foreach ($request->bulk as $row) {
                Assesment::create([
                    'id_matkul' => $request->id_matkul,
                    'program_id' => $request->program_id,
                    'nama_assesment' => $row['nama_assesment'],
                    'bobot' => $row['bobot'] ?? 0,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Bulk Assessment berhasil diimport!']);
        }

        $request->validate([
            'nama_assesment' => 'required',
            'bobot' => 'required|numeric|min:0',
            'id_matkul' => 'required',
            'program_id' => 'required',
        ]);

        $assesment = Assesment::create($request->all());
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $assesment, 'message' => 'Assesment berhasil disimpan!']);
        }
        return redirect()->route('assesment.index')->with('success', 'Assesment berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $assesment = Assesment::findOrFail($id);
        $programs = Prodi::all();
        return view('dosen.assesment.edit', compact('assesment', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_assesment' => 'required',
            'bobot' => 'required|numeric|min:0',
            'id_matkul' => 'required',
            'program_id' => 'required',
        ]);

        $assesment = Assesment::findOrFail($id);
        $assesment->update($request->all());
        return redirect()->route('assesment.index')->with('success', 'Assesment berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $assesment = Assesment::findOrFail($id);
        $assesment->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Assesment berhasil dihapus!']);
        }
        return redirect()->route('assesment.index')->with('success', 'Assesment berhasil dihapus.');
    }

    public function getByMatkul($id_matkul)
    {
        $assesment = Assesment::where('id_matkul', $id_matkul)->get();
        return response()->json($assesment);
    }
}
