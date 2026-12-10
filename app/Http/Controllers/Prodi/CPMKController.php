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
        $userRole = (int)session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        $selectedProdi = $request->get('program_id');

        if (in_array($userRole, [4, 7]) && $prodiId) {
            $selectedProdi = $prodiId;
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ($userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            if (!$selectedProdi || !in_array($selectedProdi, $dekanProdiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        } elseif ($userRole == 5) {
            $taughtMatkuls = $this->getTaughtMatkulCodes();
            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            if (!$selectedProdi || !in_array($selectedProdi, $prodiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            if (!$selectedProdi && $programs->isNotEmpty()) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        }

        $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $selectedProdi)->get();
        if ($kurikulums->isEmpty()) {
            $kurikulums = \App\Models\Kurikulum::all();
        }

        $selectedKurikulum = $request->get('id_kurikulum');
        if (!$request->has('id_kurikulum') && $kurikulums->isNotEmpty()) {
            $selectedKurikulum = $kurikulums->first()->id;
        }

        $kurikulumObj = null;
        if ($selectedKurikulum) {
            $kurikulumObj = \App\Models\Kurikulum::where('id', $selectedKurikulum)
                ->orWhere('ID_KURIKULUM', $selectedKurikulum)
                ->first();
        }

        $query = CPMK::with(['kurikulums', 'matkuls']);

        if ($selectedProdi) {
            $query->where('program_id', $selectedProdi);
        }

        if ($kurikulumObj) {
            $query->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }

        $data = $query->paginate(20);
        $data->appends($request->all());

        return view('prodi.cpmk.index', compact('data', 'programs', 'selectedProdi', 'kurikulums', 'selectedKurikulum'));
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
                $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            }
        } elseif ($userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }

        $kurikulums = \App\Models\Kurikulum::whereIn('ID_PRODI', $programs->pluck('ID_PRODI'))->get();
        if ($kurikulums->isEmpty()) {
            $kurikulums = \App\Models\Kurikulum::all();
        }

        $selectedKurikulum = $request->get('id_kurikulum', $kurikulums->first()->id ?? null);
        return view('prodi.cpmk.create', compact('programs', 'kurikulums', 'selectedKurikulum'));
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
            $kurId = request('id_kurikulum') ?: $matkul->id_kurikulum;

            $kmQuery = \App\Models\KurikulumMatkul::where(function($q) use ($id, $matkul) {
                $q->where('id_matkul', $id)->orWhere('id', $id);
                if ($matkul && $matkul->kode_mk) {
                    $q->orWhere('kode_mk', $matkul->kode_mk);
                }
            });
            if ($kurId) {
                $kmQuery->where('id_kurikulum', $kurId);
            }
            $kmList = $kmQuery->get();
            if (!$kurId && $kmList->isNotEmpty()) {
                $kurId = $kmList->first()->id_kurikulum;
            }

            $targetMkIds = array_unique(array_filter(array_merge(
                [$id],
                $kmList->pluck('id')->toArray(),
                $kmList->pluck('id_matkul')->toArray()
            )));

            $activeTa = request('tahun_akademik') ?: Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            $hasTaData = \App\Models\MKCPMK::whereIn('id_mk', $targetMkIds)->where('tahun_akademik', $activeTa)->exists();

            $mappingsQuery = \App\Models\MKCPMK::with(['cpmks' => function($q) use ($kurId) {
                if ($kurId) {
                    $q->where('id_kurikulum', $kurId);
                }
            }])->whereIn('id_mk', $targetMkIds);

            if ($kurId) {
                $mappingsQuery->whereHas('cpmks', function ($q) use ($kurId) {
                    $q->where('id_kurikulum', $kurId);
                });
            }

            if ($hasTaData) {
                $mappingsQuery->where('tahun_akademik', $activeTa);
            }
            $mkCpmks = $mappingsQuery->get();

            foreach ($mkCpmks as $item) {
                if ($item->cpmks) {
                    $alreadyAdded = collect($result)->contains('kode_cpmk', $item->cpmks->kode_cpmk);
                    if ($alreadyAdded) continue;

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

            $directCpmks = CPMK::whereIn('id_cpmk', $targetMkIds);
            if ($kurId) {
                $directCpmks->where('id_kurikulum', $kurId);
            }
            $directCpmks = $directCpmks->get();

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
                $prodiCpmks = CPMK::where('program_id', $matkul->id_prodi);
                if ($kurId) {
                    $prodiCpmks->where('id_kurikulum', $kurId);
                }
                $prodiCpmks = $prodiCpmks->get();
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
            'program_id' => 'required',
            'id_kurikulum' => 'required'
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

        $saveData = $request->all();
        $saveData['tahun_akademik'] = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $saveData['semester'] = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

        $cpmk = CPMK::create($saveData);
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

        $kurikulums = \App\Models\Kurikulum::whereIn('ID_PRODI', $programs->pluck('ID_PRODI'))->get();
        if ($kurikulums->isEmpty()) {
            $kurikulums = \App\Models\Kurikulum::all();
        }

        return view('prodi.cpmk.edit', compact('matkul', 'cpmk', 'programs', 'kurikulums'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_cpmk' => 'nullable',
            'kode_cpmk' => 'required|string|max:50',
            'deskripsi' => 'required|string',
            'id_kurikulum' => 'required'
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
                    ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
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
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses');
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