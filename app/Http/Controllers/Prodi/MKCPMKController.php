<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Matkul;
use App\Models\CPMK;
use App\Models\{MKCPMK, Prodi, Dosen, DosenMatkul, Setting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MKCPMKController extends Controller
{
    public function index(Request $request)
    {
        $token    = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId  = session('siakad_user_prodi_id');

        $taughtMatkuls = [];
        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
        } elseif (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }

        $selectedProdi = $request->get('program_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs      = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ((int)$userRole === 17) {
            $programs      = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $selectedProdi = ($selectedProdi && in_array($selectedProdi, $dekanProdiIds)) ? $selectedProdi : null;
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds      = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $programs      = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            $selectedProdi = ($selectedProdi && in_array($selectedProdi, $prodiIds)) ? $selectedProdi : null;
            if (!$selectedProdi && count($programs) === 1) {
                $selectedProdi = $programs->first()->ID_PRODI;
            }
        } else {
            $programs      = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id') ?: null;
        }

        // Tahun Akademik Selection
        // Tahun Akademik & Semester Selection
        $currentTa = Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $currentSemester = Setting::getByKey('aktif_semester', 'Ganjil');
        $dbYears = MKCPMK::whereNotNull('tahun_akademik')->pluck('tahun_akademik')->unique()->toArray();
        $defaultYears = ['2023/2024', '2024/2025', '2025/2026', '2026/2027', $currentTa];
        $tahunAkademikList = array_values(array_unique(array_merge($defaultYears, $dbYears)));
        sort($tahunAkademikList);

        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', $currentSemester);

        if ($selectedProdi) {
            // Kurikulum Selection
            $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $selectedProdi)->get();
            $selectedKurikulum = $request->get('id_kurikulum');
            if ($selectedKurikulum === null && $kurikulums->isNotEmpty()) {
                $kurWithCpmk = CPMK::where('program_id', $selectedProdi)
                    ->whereNotNull('id_kurikulum')
                    ->pluck('id_kurikulum')
                    ->first();
                if ($kurWithCpmk) {
                    $kurObjTemp = \App\Models\Kurikulum::where('id', $kurWithCpmk)->orWhere('ID_KURIKULUM', $kurWithCpmk)->first();
                    $selectedKurikulum = $kurObjTemp ? $kurObjTemp->id : $kurikulums->first()->id;
                } else {
                    $selectedKurikulum = $kurikulums->first()->id;
                }
            }

            $kurikulumObj = null;
            if ($selectedKurikulum) {
                $kurikulumObj = \App\Models\Kurikulum::where('id', $selectedKurikulum)
                    ->orWhere('ID_KURIKULUM', $selectedKurikulum)
                    ->first();
            }

            // Matkuls list (utamakan dari KurikulumMatkul)
            $matkuls = collect();
            if ($kurikulumObj && $selectedProdi) {
                $kmQuery = \App\Models\KurikulumMatkul::where('id_kurikulum', $kurikulumObj->id)
                    ->where('id_prodi', $selectedProdi);
                if ($userRole == 5 && !empty($taughtMatkuls)) {
                    $kmQuery->whereIn('kode_mk', $taughtMatkuls);
                }
                $matkuls = $kmQuery->orderBy('semester')->orderBy('kode_mk')->get();
            }

            if ($matkuls->isEmpty()) {
                $matkulQuery = Matkul::query();
                if ($userRole == 5) {
                    $matkulQuery->whereIn('kode_mk', $taughtMatkuls);
                }
                if ($selectedProdi) {
                    $matkulQuery->where('id_prodi', $selectedProdi);
                }
                $matkuls = $matkulQuery->orderBy('semester')->orderBy('nama_mk')->get();
            }

            // CPMK list for selected prodi & kurikulum
            $cpmkQuery = CPMK::query();
            if ($selectedProdi) {
                $cpmkQuery->where('program_id', $selectedProdi);
            }
            if ($kurikulumObj) {
                $cpmkQuery->where(function($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
                });
            }
            $cpmks = $cpmkQuery->orderBy('kode_cpmk')->get();

            // Check if specific data exists for selected tahun_akademik and semester
            $hasYearData = MKCPMK::where('program_id', $selectedProdi)
                ->where('tahun_akademik', $selectedTahun)
                ->where(function ($q) use ($selectedSemester) {
                    $q->where('semester', $selectedSemester)
                      ->orWhereNull('semester');
                })
                ->exists();

            // Matrix mapping data from mk_cpmk table for selected tahun akademik and semester
            $matkulIds = $matkuls->pluck('id')->toArray();
            $matkulSiakadIds = $matkuls->pluck('id_matkul')->filter()->toArray();
            $allMkIds = array_unique(array_merge($matkulIds, $matkulSiakadIds));
            $cpmkIds = $cpmks->pluck('id')->toArray();

            $mappingsQuery = MKCPMK::with('matkuls', 'cpmks');
            if ($selectedProdi) {
                $mappingsQuery->where('program_id', $selectedProdi);
            }
            if (!empty($allMkIds)) {
                $mappingsQuery->whereIn('id_mk', $allMkIds);
            } else {
                $mappingsQuery->whereRaw('1 = 0');
            }
            if (!empty($cpmkIds)) {
                $mappingsQuery->whereIn('id_cpmk', $cpmkIds);
            }

            if ($hasYearData) {
                $mappingsQuery->where('tahun_akademik', $selectedTahun)
                    ->where(function ($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester)
                          ->orWhereNull('semester');
                    });
            } elseif ($kurikulumObj) {
                $mappingsQuery->where(function ($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
                });
            }

            $auditData = $mappingsQuery->get();

            $matrix = [];
            foreach ($auditData as $m) {
                $matrix[$m->id_mk][$m->id_cpmk] = (float)$m->bobot;
            }

            // Map weights to $mk->id if saved under id_matkul
            foreach ($matkuls as $mk) {
                foreach ($cpmks as $cpmk) {
                    $b = $matrix[$mk->id][$cpmk->id] ?? ($mk->id_matkul ? ($matrix[$mk->id_matkul][$cpmk->id] ?? null) : null);
                    if ($b !== null) {
                        $matrix[$mk->id][$cpmk->id] = (float)$b;
                    }
                }
            }

            $cpmkTotals = [];
            foreach ($matrix as $idMk => $rowCpmks) {
                foreach ($rowCpmks as $idCpmk => $bobot) {
                    if (!isset($cpmkTotals[$idCpmk])) {
                        $cpmkTotals[$idCpmk] = 0;
                    }
                    $cpmkTotals[$idCpmk] += (float)$bobot;
                }
            }
        } else {
            $kurikulums        = collect();
            $selectedKurikulum = null;
            $matkuls           = collect();
            $cpmks             = collect();
            $hasYearData       = false;
            $auditData         = collect();
            $matrix            = [];
            $cpmkTotals        = [];
        }

        return view('prodi.mkcpmk.index', compact(
            'matkuls', 'cpmks', 'auditData', 'matrix', 'cpmkTotals', 
            'selectedProdi', 'programs', 'tahunAkademikList', 
            'selectedTahun', 'selectedSemester', 'currentTa', 'currentSemester', 'hasYearData',
            'kurikulums', 'selectedKurikulum'
        ));
    }

    public function storeMatrix(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');
        $programId = $request->input('program_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programId = $prodiId;
        }

        $selectedTahun = $request->input('tahun_akademik', Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1)));
        $selectedSemester = $request->input('semester', Setting::getByKey('aktif_semester', 'Ganjil'));

        $taughtMatkuls = [];
        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
        }

        $matrixData = $request->input('matrix', []);
        $hasExceeded = false;
        $exceededMkName = '';

        foreach ($matrixData as $idMk => $cpmks) {
            $rowSum = 0;
            foreach ($cpmks as $idCpmk => $bobotVal) {
                $cleanStr = trim(str_replace(',', '.', (string)$bobotVal));
                $bobot = is_numeric($cleanStr) ? (float)$cleanStr : 0.0;
                $rowSum += $bobot;
            }
            if ($rowSum > 1.0001) {
                $hasExceeded = true;
                $matkul = Matkul::find($idMk);
                $exceededMkName = $matkul ? "{$matkul->kode_mk} - {$matkul->nama_mk}" : "MK ID {$idMk}";
                break;
            }
        }

        if ($hasExceeded) {
            return redirect()->back()->with('error', "Gagal menyimpan: Total bobot proporsi untuk mata kuliah '{$exceededMkName}' melebihi 100% (1.0). Silakan sesuaikan bobot terlebih dahulu.");
        }

        foreach ($matrixData as $idMk => $cpmks) {
            $matkul = Matkul::find($idMk);
            if ($userRole == 5 && (!empty($taughtMatkuls) && (!$matkul || !in_array($matkul->kode_mk, $taughtMatkuls)))) {
                continue; // Skip matkul outside lecturer's scope
            }

            $itemProgramId = $programId ?? ($matkul ? $matkul->id_prodi : null);

            foreach ($cpmks as $idCpmk => $bobotVal) {
                $cleanStr = trim(str_replace(',', '.', (string)$bobotVal));
                $bobot = is_numeric($cleanStr) ? (float)$cleanStr : 0.0;
                if ($bobot > 1.0) {
                    $bobot = $bobot / 100.0;
                }

                // Delete any existing entries for this MK, CPMK, TA and Semester to prevent duplicates
                MKCPMK::where('id_mk', $idMk)
                    ->where('id_cpmk', $idCpmk)
                    ->where('tahun_akademik', $selectedTahun)
                    ->where(function ($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester)
                          ->orWhereNull('semester');
                    })
                    ->delete();

                if ($bobot > 0) {
                    $kurIdToSave = $request->input('id_kurikulum');
                    if (!$kurIdToSave) {
                        $cpmkObj = CPMK::find($idCpmk);
                        $kurIdToSave = $cpmkObj ? $cpmkObj->id_kurikulum : null;
                    }
                    MKCPMK::create([
                        'id_mk' => $idMk,
                        'id_cpmk' => $idCpmk,
                        'tahun_akademik' => $selectedTahun,
                        'semester' => $selectedSemester,
                        'program_id' => $itemProgramId,
                        'id_kurikulum' => $kurIdToSave,
                        'bobot' => $bobot
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', "Matriks Bobot MK - CPMK Tahun {$selectedTahun} Semester {$selectedSemester} berhasil diperbarui.");
    }

    public function copyMatrix(Request $request)
    {
        $programId = $request->input('program_id');
        $fromYear  = $request->input('from_tahun_akademik');
        $toYear    = $request->input('to_tahun_akademik');

        if (!$programId || !$fromYear || !$toYear) {
            return redirect()->back()->with('error', 'Parameter salin matriks tidak lengkap.');
        }

        if ($fromYear === $toYear) {
            return redirect()->back()->with('error', 'Tahun akademik sumber dan tujuan tidak boleh sama.');
        }

        $sourceMappings = MKCPMK::where('program_id', $programId)
            ->where(function ($q) use ($fromYear) {
                $q->where('tahun_akademik', $fromYear)
                  ->orWhereNull('tahun_akademik');
            })
            ->get();

        if ($sourceMappings->isEmpty()) {
            return redirect()->back()->with('error', "Tidak ada data matriks pada Tahun Akademik {$fromYear} untuk disalin.");
        }

        $copiedCount = 0;
        foreach ($sourceMappings as $src) {
            $srcMatkul = Matkul::find($src->id_mk);
            MKCPMK::updateOrCreate(
                [
                    'id_mk' => $src->id_mk,
                    'id_cpmk' => $src->id_cpmk,
                    'tahun_akademik' => $toYear,
                ],
                [
                    'program_id' => $src->program_id,
                    'semester' => $src->semester ?? ($srcMatkul ? $srcMatkul->semester : null),
                    'bobot' => $src->bobot,
                ]
            );
            $copiedCount++;
        }

        return redirect()->route('mkcpmk.index', [
            'program_id' => $programId,
            'tahun_akademik' => $toYear
        ])->with('success', "Berhasil menyalin {$copiedCount} bobot matriks dari Tahun {$fromYear} ke Tahun {$toYear}.");
    }

    public function create()
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (!$prodiId && $userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            if (!empty($taughtMatkuls)) {
                $prodiId = Matkul::whereIn('kode_mk', $taughtMatkuls)->value('id_prodi');
            }
        }

        if ($prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $matkul = Matkul::where('id_prodi', $prodiId)->get();
            $cpmk = CPMK::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $matkul = Matkul::all();
            $cpmk = CPMK::all();
        }
        return view('prodi.mkcpmk.create', compact('matkul', 'cpmk', 'programs'));
    }

    public function getMatkulssByProdi(Request $request, $id)
    {
        $idKurikulum = $request->get('id_kurikulum');
        if ($idKurikulum) {
            $kur = \App\Models\Kurikulum::where('id', $idKurikulum)->orWhere('ID_KURIKULUM', $idKurikulum)->first();
            if ($kur) {
                $kms = \App\Models\KurikulumMatkul::where('id_kurikulum', $kur->id)->where('id_prodi', $id)->orderBy('semester')->orderBy('kode_mk')->get();
                if ($kms->isNotEmpty()) {
                    return response()->json($kms);
                }
            }
        }
        $matkul = Matkul::where('id_prodi', $id)->get();
        return response()->json($matkul);
    }

    public function getCPMKByProdi($id)
    {
        $cpmk = CPMK::where('program_id', $id)->get();
        return response()->json($cpmk);
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        if ($userRole == 5) {
            $matkul = Matkul::find($request->id_mk);
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            if (!$matkul || !in_array($matkul->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
            }
        }

        MKCPMK::create($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function edit($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $mkcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengedit mata kuliah ini.');
            }
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $matkul = Matkul::where('id_prodi', $prodiId)->get();
            $cpmk = CPMK::where('program_id', $prodiId)->get();
        } else {
            $matkul = Matkul::all();
            $cpmk = CPMK::all();
        }
        return view('prodi.mkcpmk.edit', compact('matkul', 'mkcpmk', 'cpmk'));
    }

    public function update(Request $request, $id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($mkcpmk->program_id != $prodiId || ($request->filled('program_id') && $request->program_id != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk memperbarui mata kuliah ini.');
            }
        }

        $mkcpmk->update($request->all());
        return redirect()->route('mkcpmk.index');
    }

    public function destroy($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $mkcpmk = MKCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $mkcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        if ($userRole == 5) {
            $matkulItem = Matkul::find($mkcpmk->id_mk);
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            if (!$matkulItem || !in_array($matkulItem->kode_mk, $taughtMatkuls)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus mata kuliah ini.');
            }
        }

        $mkcpmk->delete();
        return redirect()->route('mkcpmk.index');
    }
}