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

        // Tahun Akademik & Semester Selection
        $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $dbYears = Assesment::whereNotNull('tahun_akademik')->pluck('tahun_akademik')->unique()->toArray();
        $defaultYears = ['2023/2024', '2024/2025', '2025/2026', '2026/2027', $currentTa];
        $tahunAkademikList = array_values(array_unique(array_merge($defaultYears, $dbYears)));
        sort($tahunAkademikList);

        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', '');

        $query = Assesment::with(['matkuls', 'prodis']);
        $programs = Prodi::all();

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($selectedTahun, $selectedSemester);
            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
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
        if ($request->filled('id_kurikulum')) {
            $query->where('id_kurikulum', $request->id_kurikulum);
        }

        // Filter Tahun Akademik with fallback
        $hasYearData = Assesment::where('tahun_akademik', $selectedTahun)->exists();
        if ($hasYearData) {
            $query->where('tahun_akademik', $selectedTahun);
        } else {
            $query->where(function ($q) use ($selectedTahun) {
                $q->where('tahun_akademik', $selectedTahun)
                  ->orWhereNull('tahun_akademik');
            });
        }

        if ($selectedSemester !== '') {
            $query->where(function ($q) use ($selectedSemester) {
                $q->where('semester', $selectedSemester)
                  ->orWhereNull('semester');
            });
        }

        $data = $query->paginate(20);
        $data->appends($request->all());
        return view('dosen.assesment.index', compact(
            'data', 'programs', 'tahunAkademikList', 'selectedTahun', 'selectedSemester'
        ));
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
        $activeTa = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $activeSem = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
        $tahunAkademik = $activeTa;
        $semester = $activeSem;

        // Resolve id_kurikulum
        $idKurikulum = $request->input('id_kurikulum');
        if (empty($idKurikulum) && $request->filled('id_matkul')) {
            $matkul = Matkul::find($request->id_matkul);
            $idKurikulum = $matkul->id_kurikulum ?? ($matkul->kurikulumMatkul->id_kurikulum ?? null);
            if (!$idKurikulum) {
                $km = \App\Models\KurikulumMatkul::where('id', $request->id_matkul)->orWhere('id_matkul', $request->id_matkul)->first();
                $idKurikulum = $km->id_kurikulum ?? null;
            }
        }

        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            foreach ($request->bulk as $row) {
                Assesment::create([
                    'id_matkul'      => $request->id_matkul,
                    'program_id'     => $request->program_id,
                    'nama_assesment' => $row['nama_assesment'],
                    'bobot'          => $row['bobot'] ?? 0,
                    'tahun_akademik' => $tahunAkademik,
                    'semester'       => $semester,
                    'id_kurikulum'   => $idKurikulum,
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

        $payload = $request->all();
        if (empty($payload['tahun_akademik'])) {
            $payload['tahun_akademik'] = $tahunAkademik;
        }
        if (empty($payload['semester'])) {
            $payload['semester'] = $semester;
        }
        if (empty($payload['id_kurikulum'])) {
            $payload['id_kurikulum'] = $idKurikulum;
        }

        $assesment = Assesment::create($payload);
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

    public function getByMatkul(Request $request, $id_matkul)
    {
        $km = \App\Models\KurikulumMatkul::where('id_matkul', $id_matkul)->orWhere('id', $id_matkul)->first();
        $targetMkIds = array_unique(array_filter([$id_matkul, $km->id ?? null, $km->id_matkul ?? null]));
        $matkul = Matkul::find($id_matkul);
        $kurId = $request->get('id_kurikulum') ?: ($matkul->id_kurikulum ?? ($km->id_kurikulum ?? null));
        $ta = $request->get('tahun_akademik');

        $query = Assesment::whereIn('id_matkul', $targetMkIds);
        if ($kurId) {
            $query->where(function($q) use ($kurId) {
                $q->where('id_kurikulum', $kurId)
                  ->orWhereNull('id_kurikulum');
            });
        }
        if ($ta) {
            $hasTaData = (clone $query)->where('tahun_akademik', $ta)->exists();
            if ($hasTaData) {
                $query->where('tahun_akademik', $ta);
            }
        }
        $assesment = $query->get();
        return response()->json($assesment);
    }
}
