<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;

use App\Models\{Prodi, Matkul, Dosen, DosenMatkul, Setting};
use App\Models\CPMK;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPMKController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        $query = CPMK::with('matkuls');
        
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
        } elseif ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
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
        $data->appends($request->all());
        return view('prodi.cpmk.index', compact('data', 'programs'));
    }

    public function create(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        } else {
            $programs = Prodi::all();
        }

        return view('prodi.cpmk.create', compact('programs'));
    }

    public function getMatkulByProdi($id)
    {
        $query = Matkul::where('id_prodi', $id);
        
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        
        if ($userRole == 5) {
            $taughtMK = $this->getTaughtMatkulCodes();
            if (!empty($taughtMK)) {
                $query->whereIn('kode_mk', $taughtMK);
            }
        }
        
        $matkul = $query->get();
        return response()->json($matkul);
    }

    public function getCPMKByMatkul($id)
    {
        $matkul = Matkul::find($id);
        $result = [];

        if ($matkul) {
            $activeTa = Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            $hasTaData = \App\Models\MKCPMK::where('id_mk', $id)->where('tahun_akademik', $activeTa)->exists();

            $mappingsQuery = \App\Models\MKCPMK::with('cpmks')->where('id_mk', $id);
            if ($hasTaData) {
                $mappingsQuery->where('tahun_akademik', $activeTa);
            } else {
                $mappingsQuery->where(function ($q) use ($activeTa) {
                    $q->where('tahun_akademik', $activeTa)->orWhereNull('tahun_akademik');
                });
            }
            $mkCpmks = $mappingsQuery->get();

            foreach ($mkCpmks as $item) {
                if ($item->cpmks) {
                    $rawBobot = (float)$item->bobot;
                    $pct = ($rawBobot > 0 && $rawBobot <= 1) ? round($rawBobot * 100, 1) : round($rawBobot, 1);
                    $bobotLabel = $rawBobot > 0 ? "Porsi: {$pct}% ({$rawBobot})" : null;

                    $result[] = [
                        'id' => $item->cpmks->id,
                        'kode_cpmk' => $item->cpmks->kode_cpmk,
                        'deskripsi' => $item->cpmks->deskripsi,
                        'bobot' => $rawBobot,
                        'bobot_label' => $bobotLabel,
                        'bobot_pct' => $pct,
                    ];
                }
            }

            $directCpmks = CPMK::where('id_cpmk', $id)->get();
            foreach ($directCpmks as $item) {
                $alreadyAdded = collect($result)->contains('kode_cpmk', $item->kode_cpmk);
                if (!$alreadyAdded) {
                    $result[] = [
                        'id' => $item->id,
                        'kode_cpmk' => $item->kode_cpmk,
                        'deskripsi' => $item->deskripsi,
                        'bobot' => null,
                    ];
                }
            }

            if (empty($result)) {
                $prodiCpmks = CPMK::where('program_id', $matkul->id_prodi)->get();
                foreach ($prodiCpmks as $item) {
                    $result[] = [
                        'id' => $item->id,
                        'kode_cpmk' => $item->kode_cpmk,
                        'deskripsi' => $item->deskripsi,
                        'bobot' => null,
                    ];
                }
            }
        }

        return response()->json($result);
    }

    public function downloadTemplate()
    {
        $columns = ['Kode CPMK', 'Deskripsi'];
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_cpmk.csv"',
        ];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['CPMK-1', 'Contoh Deskripsi CPMK']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            foreach ($request->bulk as $row) {
                CPMK::create([
                    'id_cpmk' => $request->id_cpmk ?? null,
                    'program_id' => $request->program_id,
                    'kode_cpmk' => $row['kode_cpmk'],
                    'deskripsi' => $row['deskripsi'],
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Bulk CPMK berhasil diimport!']);
        }

        $request->validate([
            'id_cpmk' => 'nullable',
            'kode_cpmk' => 'required|string|max:50',
            'deskripsi' => 'required|string',
            'program_id' => 'required'
        ]);

        if ($userRole == 5 && $request->filled('id_cpmk')) {
            $matkul = Matkul::find($request->id_cpmk);
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $cpmk = CPMK::create($request->all());
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $cpmk, 'message' => 'CPMK berhasil disimpan!']);
        }
        return redirect()->route('cpmk.index');
    }

    public function edit($id)
    {
        $cpmk = CPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId && $cpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if ($userRole == 5 && $cpmk->id_cpmk) {
            $matkul = Matkul::find($cpmk->id_cpmk);
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        if ($prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }
        $matkul = Matkul::all();
        return view('prodi.cpmk.edit', compact('matkul', 'cpmk', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_cpmk' => 'nullable',
            'kode_cpmk' => 'required|string|max:50',
            'deskripsi' => 'required|string',
        ]);

        $cpmk = CPMK::findOrFail($id);
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId && $cpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cpmk->update($request->all());
        return redirect()->route('cpmk.index');
    }

    public function destroy($id)
    {
        $cpmk = CPMK::findOrFail($id);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId && $cpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        if ($userRole == 5 && $cpmk->id_cpmk) {
            $matkul = Matkul::find($cpmk->id_cpmk);
            if ($matkul) {
                $taughtMatkuls = $this->getTaughtMatkulCodes();
                if (!in_array($matkul->kode_mk, $taughtMatkuls)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                }
            }
        }

        $cpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'CPMK berhasil dihapus!']);
        }
        return redirect()->route('cpmk.index');
    }

    public function getCPMKByProdiAndMatkul($program_id, $id_matkul)
    {
        $mkCpmks = \App\Models\MKCPMK::with('cpmks')
            ->where('id_mk', $id_matkul)
            ->get();

        $cpmk = collect();
        foreach ($mkCpmks as $m) {
            if ($m->cpmks) {
                $cpmk->push($m->cpmks);
            }
        }

        if ($cpmk->isEmpty()) {
            $cpmk = CPMK::where('program_id', $program_id)->get();
        }

        return response()->json($cpmk->values());
    }

    private function getTaughtMatkulCodes()
    {
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        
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

                $siakadCourses = [];
                if ($response->successful()) {
                    $siakadCourses = $response->json('data') ?? [];
                }

                if (empty($siakadCourses)) {
                    $fallbackResp = Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses');
                    if ($fallbackResp->successful()) {
                        $siakadCourses = $fallbackResp->json('data') ?? [];
                    }
                }

                if (!empty($siakadCourses)) {
                    Matkul::syncTaughtCourses($siakadCourses);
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
        
        return $taughtMatkuls;
    }
}