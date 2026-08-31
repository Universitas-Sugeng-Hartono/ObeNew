<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

use App\Models\BobotAssesment;
use App\Models\Prodi;
use App\Models\Assesment;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;

class BobotAssesmentController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        $query = BobotAssesment::with(['assesments.matkuls', 'subcpmks.cpmks', 'subcpmks.prodis']);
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

            $query->whereHas('assesments.matkuls', function ($q) use ($taughtMatkuls) {
                $q->whereIn('kode_mk', $taughtMatkuls);
            });
        }

        if ($request->filled('program_id')) {
            $query->whereHas('assesments', function($q) use ($request) {
                $q->where('program_id', $request->program_id);
            });
        }
        if ($request->filled('id_matkul')) {
            $query->whereHas('assesments', function($q) use ($request) {
                $q->where('id_matkul', $request->id_matkul);
            });
        }
        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('dosen.bobot_assesment.index', compact('data', 'programs'));
    }

    public function create(Request $request)
    {
        $programs = Prodi::all();
        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        return view('dosen.bobot_assesment.create', compact('programs', 'selectedMatkul'));
    }

    public function store(Request $request)
    {
        if ($request->has('matrix')) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'matrix' => 'required|array',
            ]);

            $idMatkul = $request->id_matkul;
            $programId = $request->program_id;

            DB::beginTransaction();
            try {
                // Delete existing bobot_assesment for this course (id_matkul)
                $assessmentIds = Assesment::where('id_matkul', $idMatkul)->pluck('id');
                BobotAssesment::whereIn('id_assesment', $assessmentIds)->delete();

                // Save new mappings
                foreach ($request->matrix as $assessmentId => $subCpmks) {
                    foreach ($subCpmks as $subCpmkId => $bobotValue) {
                        if ($bobotValue !== null && $bobotValue !== '' && (float)$bobotValue > 0) {
                            BobotAssesment::create([
                                'id_assesment' => $assessmentId,
                                'id_sub_cpmk' => $subCpmkId,
                                'bobot' => (float)$bobotValue,
                                'program_id' => $programId,
                            ]);
                        }
                    }
                }

                DB::commit();

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => true, 'message' => 'Matriks Bobot Assesment berhasil disimpan!']);
                }
                return redirect()->back()->with('success', 'Matriks Bobot Assesment berhasil disimpan.');
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Gagal menyimpan matriks bobot assessment: ' . $e->getMessage());
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Gagal menyimpan matriks: ' . $e->getMessage()], 500);
                }
                return redirect()->back()->with('error', 'Gagal menyimpan matriks: ' . $e->getMessage());
            }
        }

        $request->validate([
            'id_assesment' => 'required',
            'id_sub_cpmk' => 'required',
            'bobot' => 'required|numeric|min:0',
            'program_id' => 'required',
        ]);

        $bobotAssesment = BobotAssesment::create($request->all());

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $bobotAssesment, 'message' => 'Bobot Assesment berhasil disimpan!']);
        }
        return redirect()->route('bobot_assesment.index')->with('success', 'Bobot Assesment berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $bobotAssesment = BobotAssesment::with('subcpmks.cpmks')->findOrFail($id);
        $programs = Prodi::all();
        return view('dosen.bobot_assesment.edit', compact('bobotAssesment', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_assesment' => 'required',
            'id_sub_cpmk' => 'required',
            'bobot' => 'required|numeric|min:0',
        ]);

        $bobotAssesment = BobotAssesment::findOrFail($id);
        $bobotAssesment->update($request->all());

        return redirect()->route('bobot_assesment.index')->with('success', 'Bobot Assesment berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $bobotAssesment = BobotAssesment::findOrFail($id);
        $assessmentId = $bobotAssesment->id_assesment;
        $bobotAssesment->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Bobot Assesment berhasil dihapus!']);
        }
        return redirect()->route('bobot_assesment.index')->with('success', 'Bobot Assesment berhasil dihapus.');
    }

    public function getByMatkul($id_matkul)
    {
        $data = BobotAssesment::with(['assesments', 'subcpmks.cpmks'])
            ->whereHas('assesments', function($q) use ($id_matkul) {
                $q->where('id_matkul', $id_matkul);
            })->get();
        return response()->json($data);
    }
}
