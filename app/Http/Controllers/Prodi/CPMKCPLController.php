<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use App\Models\CPMK;
use App\Models\CPMKCPL;
use App\Models\{CPL, Prodi, Statistik};
use Illuminate\Http\Request;

class CPMKCPLController extends Controller
{
    public function index(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $taughtMatkuls = [];
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ($userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $reqProdi = $request->get('program_id');
            $selectedProdi = ($reqProdi && in_array($reqProdi, $dekanProdiIds)) ? $reqProdi : null;
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            $reqProdi = $request->get('program_id');
            $selectedProdi = ($reqProdi && in_array($reqProdi, $prodiIds)) ? $reqProdi : null;
            if (!$selectedProdi && count($programs) === 1) {
                $selectedProdi = $programs->first()->ID_PRODI;
            }
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id') ?: null;
        }

        if ($selectedProdi) {

        $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $selectedProdi)->get();
        $selectedKurikulum = $request->get('id_kurikulum');
        if (!$selectedKurikulum && $kurikulums->isNotEmpty()) {
            $selectedKurikulum = $kurikulums->first()->id;
        }

        $kurikulumObj = null;
        if ($selectedKurikulum) {
            $kurikulumObj = \App\Models\Kurikulum::where('id', $selectedKurikulum)
                ->orWhere('ID_KURIKULUM', $selectedKurikulum)
                ->first();
        }

        $matkulQuery = Matkul::where('id_prodi', $selectedProdi);
        if ($userRole == 5) {
            $matkulQuery->whereIn('kode_mk', $taughtMatkuls);
        }
        $matkuls = $matkulQuery->get();
        $selectedMatkulId = $request->get('id_matkul');

        $cplQuery = CPL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cplQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $cpls = $cplQuery->get();

        $cpmkQuery = CPMK::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cpmkQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }

        if ($selectedMatkulId) {
            $cpmkIdsFromMatrix = \App\Models\MKCPMK::where('id_mk', $selectedMatkulId)->pluck('id_cpmk');
            $directCpmkIds = CPMK::where('id_cpmk', $selectedMatkulId)->pluck('id');
            $allCpmkIds = $cpmkIdsFromMatrix->merge($directCpmkIds)->unique()->toArray();
            $cpmkQuery->whereIn('id', $allCpmkIds);
        }
        $cpmks = $cpmkQuery->get();

        $cpmkIds = $cpmks->pluck('id')->toArray();
        $rawMappingsQuery = CPMKCPL::where('program_id', $selectedProdi)
            ->whereIn('id_cpmk', $cpmkIds);
        if ($kurikulumObj) {
            $rawMappingsQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM)
                  ->orWhereNull('id_kurikulum');
            });
        }
        $rawMappings = $rawMappingsQuery->get();

        $matrix = [];
        $cplTotals = [];

        foreach ($rawMappings as $m) {
            $matrix[$m->id_cpmk][$m->id_cpl] = (float)$m->bobot;
            if (!isset($cplTotals[$m->id_cpl])) {
                $cplTotals[$m->id_cpl] = 0;
            }
            $cplTotals[$m->id_cpl] += (float)$m->bobot;
        }

        $allProdiCpmks = CPMK::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $allProdiCpmks->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $allProdiCpmks = $allProdiCpmks->get();

        $allRawMappingsQuery = CPMKCPL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $allRawMappingsQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM)
                  ->orWhereNull('id_kurikulum');
            });
        }
        $allRawMappings = $allRawMappingsQuery->get();
        $prodiMatrix = [];
        foreach ($allRawMappings as $m) {
            $prodiMatrix[$m->id_cpmk][$m->id_cpl] = (float)$m->bobot;
        }

        $query = CPMKCPL::where('program_id', $selectedProdi);
        if ($selectedMatkulId) {
            $query->whereIn('id_cpmk', $cpmkIds);
        }
        $data = $query->paginate(20)->appends($request->all());
        } else {
            $kurikulums        = collect();
            $selectedKurikulum = null;
            $matkuls           = collect();
            $selectedMatkulId  = null;
            $cpls              = collect();
            $cpmks             = collect();
            $matrix            = [];
            $cplTotals         = [];
            $allProdiCpmks     = collect();
            $prodiMatrix       = [];
            $data              = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        return view('prodi.cpmkcpl.index', compact(
            'data', 'programs', 'selectedProdi', 'matkuls', 'selectedMatkulId',
            'cpls', 'cpmks', 'matrix', 'cplTotals', 'allProdiCpmks', 'prodiMatrix',
            'kurikulums', 'selectedKurikulum'
        ));
    }

    public function create(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $cpl = CPL::all();
        }
        $selectedMatkul = null;
        if ($request->filled('id_matkul')) {
            $selectedMatkul = Matkul::find($request->id_matkul);
        }
        $matkul = Matkul::all();
        return view('prodi.cpmkcpl.create', compact('matkul', 'cpl', 'programs', 'selectedMatkul'));
    }

    public function getMatkulsByProdi($id)
    {
        $matkul = CPMK::where('program_id', $id)->get();
        return response()->json($matkul);
    }

    public function getCPLByProdi($id)
    {
        $query = CPL::where('program_id', $id);

        $matkulId = request('id_matkul');
        $idKurikulum = request('id_kurikulum');

        if ($matkulId) {
            $matkul = Matkul::find($matkulId);
            $km = \App\Models\KurikulumMatkul::where('id_matkul', $matkulId)->orWhere('id', $matkulId)->first();
            if (!$idKurikulum) {
                $idKurikulum = $matkul->id_kurikulum ?? ($km->id_kurikulum ?? null);
            }
        }

        if ($idKurikulum) {
            $kurObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $idKurikulum)->orWhere('id', $idKurikulum)->first();
            $kurId = $kurObj ? $kurObj->id : $idKurikulum;
            $query->where(function($q) use ($kurId, $idKurikulum) {
                $q->where('id_kurikulum', $kurId)
                  ->orWhere('id_kurikulum', $idKurikulum);
            });
        }

        $cpl = $query->get();
        return response()->json($cpl);
    }

    public function getMatkulByProdi($program_id)
    {
        $matkul = Matkul::where('id_prodi', $program_id)->get();
        return response()->json($matkul);
    }

    public function getCpmkByProgramAndMatkul($program_id, $id_cpmk)
    {
        $km = \App\Models\KurikulumMatkul::where('id_matkul', $id_cpmk)->orWhere('id', $id_cpmk)->first();
        $targetMkIds = array_unique(array_filter([$id_cpmk, $km->id ?? null, $km->id_matkul ?? null]));
        $matkul = Matkul::find($id_cpmk);
        $idKurikulum = request('id_kurikulum') ?: ($matkul->id_kurikulum ?? ($km->id_kurikulum ?? null));

        $mkCpmks = \App\Models\MKCPMK::with('cpmks')
            ->whereIn('id_mk', $targetMkIds)
            ->get();

        $cpmks = collect();
        foreach ($mkCpmks as $m) {
            if ($m->cpmks) {
                if (!$idKurikulum || $m->cpmks->id_kurikulum == $idKurikulum) {
                    $cpmks->push($m->cpmks);
                }
            }
        }

        if ($cpmks->isEmpty()) {
            $cpmkQuery = CPMK::where('program_id', $program_id);
            if ($idKurikulum) {
                $kurObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $idKurikulum)->orWhere('id', $idKurikulum)->first();
                $kurId = $kurObj ? $kurObj->id : $idKurikulum;
                $cpmkQuery->where(function($q) use ($kurId, $idKurikulum) {
                    $q->where('id_kurikulum', $kurId)
                      ->orWhere('id_kurikulum', $idKurikulum);
                });
            }
            $cpmks = $cpmkQuery->get();
        }

        return response()->json($cpmks->values());
    }

    public function getByMatkul($matkul_id)
    {
        $matkul = \App\Models\Matkul::find($matkul_id);
        $km = \App\Models\KurikulumMatkul::where('id_matkul', $matkul_id)->orWhere('id', $matkul_id)->first();
        $targetMkIds = array_unique(array_filter([$matkul_id, $km->id ?? null, $km->id_matkul ?? null]));
        $kurId = request('id_kurikulum') ?: ($matkul->id_kurikulum ?? ($km->id_kurikulum ?? null));

        $cpmkIds = \App\Models\MKCPMK::whereIn('id_mk', $targetMkIds)->pluck('id_cpmk');
        $directCpmkIds = \App\Models\CPMK::whereIn('id_cpmk', $targetMkIds)->pluck('id');
        $allCpmkIds = $cpmkIds->merge($directCpmkIds)->unique()->toArray();

        if ($kurId) {
            $kurObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $kurId)->orWhere('id', $kurId)->first();
            $actualKurId = $kurObj ? $kurObj->id : $kurId;
            $allCpmkIds = \App\Models\CPMK::whereIn('id', $allCpmkIds)
                ->where(function($q) use ($actualKurId, $kurId) {
                    $q->where('id_kurikulum', $actualKurId)->orWhere('id_kurikulum', $kurId);
                })
                ->pluck('id')
                ->toArray();
        }

        if (empty($allCpmkIds) && $matkul) {
            $cpmkQuery = \App\Models\CPMK::where('program_id', $matkul->id_prodi);
            if ($kurId) {
                $kurObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $kurId)->orWhere('id', $kurId)->first();
                $actualKurId = $kurObj ? $kurObj->id : $kurId;
                $cpmkQuery->where(function($q) use ($actualKurId, $kurId) {
                    $q->where('id_kurikulum', $actualKurId)
                      ->orWhere('id_kurikulum', $kurId);
                });
            }
            $allCpmkIds = $cpmkQuery->pluck('id')->toArray();
        }

        $query = CPMKCPL::with(['cpmks', 'cpls'])
            ->whereIn('id_cpmk', $allCpmkIds);

        if ($kurId) {
            $kurObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $kurId)->orWhere('id', $kurId)->first();
            $actualKurId = $kurObj ? $kurObj->id : $kurId;
            $query->where(function($q) use ($actualKurId, $kurId) {
                $q->where('id_kurikulum', $actualKurId)
                  ->orWhere('id_kurikulum', $kurId);
            });
        }

        $data = $query->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Bobot CPL CPMK hanya dapat diinput oleh Kaprodi.'], 403);
            }
            abort(403, 'Bobot CPL CPMK hanya dapat diinput oleh Kaprodi.');
        }

        if (in_array($userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($request->has('matrix')) {
            $request->validate([
                'id_matkul' => 'nullable',
                'program_id' => 'required',
                'matrix' => 'required|array',
            ]);

            $idMatkul = $request->id_matkul;
            $programId = $request->program_id;
            $idKurikulum = $request->input('id_kurikulum');

            $kurikulumObj = null;
            if ($idKurikulum) {
                $kurikulumObj = \App\Models\Kurikulum::where('ID_KURIKULUM', $idKurikulum)->orWhere('id', $idKurikulum)->first();
            }
            $kurikulumIdVal = $kurikulumObj ? $kurikulumObj->id : null;

            \DB::beginTransaction();
            try {
                $allCpmkIds = [];
                if ($idMatkul) {
                    $cpmkIds = \App\Models\MKCPMK::where('id_mk', $idMatkul)->pluck('id_cpmk');
                    $directCpmkIds = CPMK::where('id_cpmk', $idMatkul)->pluck('id');
                    $allCpmkIds = $cpmkIds->merge($directCpmkIds)->unique()->toArray();
                }

                if (!empty($allCpmkIds)) {
                    $delQuery = CPMKCPL::whereIn('id_cpmk', $allCpmkIds);
                    if ($kurikulumIdVal) {
                        $delQuery->where(function($q) use ($kurikulumIdVal, $idKurikulum) {
                            $q->where('id_kurikulum', $kurikulumIdVal);
                            if ($idKurikulum) $q->orWhere('id_kurikulum', $idKurikulum);
                        });
                    }
                    $delQuery->delete();

                    $statQuery = Statistik::whereIn('id_cpmk', $allCpmkIds);
                    $statQuery->delete();
                } else if (!empty($request->matrix)) {
                    $keys = array_keys($request->matrix);
                    $delQuery = CPMKCPL::whereIn('id_cpmk', $keys);
                    if ($kurikulumIdVal) {
                        $delQuery->where(function($q) use ($kurikulumIdVal, $idKurikulum) {
                            $q->where('id_kurikulum', $kurikulumIdVal);
                            if ($idKurikulum) $q->orWhere('id_kurikulum', $idKurikulum);
                        });
                    }
                    $delQuery->delete();

                    $statQuery = Statistik::whereIn('id_cpmk', $keys);
                    $statQuery->delete();
                }

                $activeTa = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                $activeSem = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

                // === VALIDASI: Total bobot per baris CPMK tidak boleh > 1.0 ===
                foreach ($request->matrix as $cpmkId => $cpls) {
                    $rowTotal = 0;
                    foreach ($cpls as $cplId => $bobotValue) {
                        if ($bobotValue !== null && $bobotValue !== '') {
                            $val = (float)str_replace(',', '.', $bobotValue);
                            if ($val > 1 && $val <= 100) $val = round($val / 100, 4);
                            if ($val > 0) $rowTotal += $val;
                        }
                    }
                    if ($rowTotal > 1.001) {
                        $cpmk = CPMK::find($cpmkId);
                        \DB::rollBack();
                        return redirect()->back()->with('error',
                            "Total bobot {$cpmk->kode_cpmk} ke semua CPL = " . round($rowTotal * 100, 1) . "% melebihi 100%. " .
                            "Total per baris CPMK tidak boleh melebihi 100%."
                        );
                    }
                }

                // Save new mappings from matrix
                foreach ($request->matrix as $cpmkId => $cpls) {
                    foreach ($cpls as $cplId => $bobotValue) {
                        if ($bobotValue !== null && $bobotValue !== '') {
                            // Convert Indonesian decimal format (comma) to standard dot format
                            $parsedBobot = (float)str_replace(',', '.', $bobotValue);
                            // Auto-normalize: jika input dalam format persen (5 - 100), konversi ke desimal (0.05 - 1.00)
                            if ($parsedBobot > 1 && $parsedBobot <= 100) {
                                $parsedBobot = round($parsedBobot / 100, 4);
                            }

                            if ($parsedBobot > 0) {
                                $cpmkcpl = CPMKCPL::create([
                                    'id_cpmk' => $cpmkId,
                                    'id_cpl' => $cplId,
                                    'bobot' => $parsedBobot,
                                    'program_id' => $programId,
                                    'id_kurikulum' => $kurikulumIdVal,
                                    'tahun_akademik' => $activeTa,
                                    'semester' => $activeSem,
                                ]);

                                Statistik::create([
                                    'id_cpmk' => $cpmkId,
                                    'id_cpl' => $cplId,
                                    'rata_rata_cpmk' => $parsedBobot,
                                    'rata_rata_cpl' => 0,
                                    'program_id' => $programId,
                                    'tahun_akademik' => $activeTa,
                                    'semester' => $activeSem,
                                ]);
                            }
                        }
                    }
                }

                \DB::commit();

                return redirect()->back()->with('success', 'Matriks Bobot CPL berhasil disimpan!');
            } catch (\Exception $e) {
                \DB::rollBack();
                \Log::error('Gagal menyimpan matriks CPL: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
                return redirect()->back()->with('error', 'Gagal menyimpan matriks: ' . $e->getMessage());
            }
        }

        if ($request->has('bulk') && is_array($request->bulk)) {
            $request->validate([
                'id_matkul' => 'required',
                'program_id' => 'required',
                'bulk' => 'required|array',
            ]);

            $idKurikulumBulk = $request->input('id_kurikulum');
            $kurikulumObjBulk = null;
            if ($idKurikulumBulk) {
                $kurikulumObjBulk = \App\Models\Kurikulum::where('ID_KURIKULUM', $idKurikulumBulk)->orWhere('id', $idKurikulumBulk)->first();
            }
            $kurikulumIdValBulk = $kurikulumObjBulk ? $kurikulumObjBulk->id : null;
            $activeTa = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            $activeSem = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

            foreach ($request->bulk as $row) {
                // Find CPMK by code and id_cpmk (which is the matkul ID)
                $cpmk = CPMK::where('id_cpmk', $request->input('id_matkul'))
                    ->where('kode_cpmk', $row['kode_cpmk'])
                    ->first();
                // Find CPL by code and program_id (which is the prodi ID)
                $cpl = CPL::where('program_id', $request->input('program_id'))
                    ->where('kode_cpl', $row['kode_cpl'])
                    ->first();
                
                if ($cpmk && $cpl) {
                    $cpmkcpl = CPMKCPL::updateOrCreate(
                        [
                            'id_cpmk' => $cpmk->id,
                            'id_cpl' => $cpl->id,
                            'program_id' => $request->input('program_id'),
                            'id_kurikulum' => $kurikulumIdValBulk,
                        ],
                        [
                            'bobot' => $row['bobot'],
                            'tahun_akademik' => $activeTa,
                            'semester' => $activeSem,
                        ]
                    );

                    Statistik::updateOrCreate(
                        [
                            'id_cpmk' => $cpmk->id,
                            'id_cpl' => $cpl->id,
                            'program_id' => $request->input('program_id'),
                        ],
                        [
                            'rata_rata_cpmk' => $row['bobot'],
                            'rata_rata_cpl' => 0,
                            'tahun_akademik' => $activeTa,
                            'semester' => $activeSem,
                        ]
                    );
                }
            }

            return response()->json(['success' => true, 'message' => 'Bulk CPMK-CPL berhasil diimport!']);
        }

        $saveData = $request->all();
        if ($request->filled('id_kurikulum')) {
            $kurikulumObjSingle = \App\Models\Kurikulum::where('ID_KURIKULUM', $request->id_kurikulum)->orWhere('id', $request->id_kurikulum)->first();
            $saveData['id_kurikulum'] = $kurikulumObjSingle ? $kurikulumObjSingle->id : $request->id_kurikulum;
        }
        $saveData['tahun_akademik'] = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $saveData['semester'] = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

        $cpmkcpl = CPMKCPL::create($saveData);
        Statistik::create([
            'id_cpmk' => $request->input('id_cpmk'),
            'id_cpl' => $request->input('id_cpl'),
            'rata_rata_cpmk' => $cpmkcpl->bobot,
            'rata_rata_cpl' => 0,
            'program_id' => $cpmkcpl->program_id,
        ]);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $cpmkcpl, 'message' => 'Bobot CPMK-CPL berhasil disimpan!']);
        }
        return redirect()->route('cpmkcpl.index');
    }

    public function edit($id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            abort(403, 'Bobot CPL CPMK hanya dapat diubah oleh Kaprodi.');
        }

        $cpmkcpl = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && $cpmkcpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        $cpmks = CPMK::with('matkuls')->get();
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $cpl = CPL::all();
        }
        return view('prodi.cpmkcpl.edit', compact('cpmks', 'cpmkcpl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            abort(403, 'Bobot CPL CPMK hanya dapat diubah oleh Kaprodi.');
        }

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && ($cpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cpmk->update($request->all());
        return redirect()->route('cpmkcpl.index');
    }

    public function destroy($id)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Bobot CPL CPMK hanya dapat dihapus oleh Kaprodi.'], 403);
            }
            abort(403, 'Bobot CPL CPMK hanya dapat dihapus oleh Kaprodi.');
        }

        $cpmk = CPMKCPL::findOrFail($id);

        if (in_array($userRole, [4, 7]) && $prodiId && $cpmk->program_id != $prodiId) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Bobot CPMK-CPL berhasil dihapus!']);
        }
        return redirect()->route('cpmkcpl.index');
    }
}