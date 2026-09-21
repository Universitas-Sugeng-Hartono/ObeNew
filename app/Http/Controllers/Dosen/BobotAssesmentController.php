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

        // Tahun Akademik & Semester Selection
        $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $dbYears = BobotAssesment::whereNotNull('tahun_akademik')->pluck('tahun_akademik')->unique()->toArray();
        $defaultYears = ['2023/2024', '2024/2025', '2025/2026', '2026/2027', $currentTa];
        $tahunAkademikList = array_values(array_unique(array_merge($defaultYears, $dbYears)));
        sort($tahunAkademikList);

        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', '');

        $query = BobotAssesment::with(['assesments.matkuls', 'subcpmks.cpmks', 'subcpmks.prodis']);
        $programs = Prodi::all();

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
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

        // Filter Tahun Akademik with fallback
        $hasYearData = BobotAssesment::where('tahun_akademik', $selectedTahun)->exists();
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
        return view('dosen.bobot_assesment.index', compact(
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
        $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', '');

        return view('dosen.bobot_assesment.create', compact('programs', 'selectedMatkul', 'selectedTahun', 'selectedSemester'));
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
            $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            $currentSem = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
            $tahunAkademik = $request->input('tahun_akademik', $currentTa);
            $semester = $request->input('semester', $currentSem);
            if (empty($semester)) {
                $semester = $currentSem;
            }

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

            // Pre-process and validate matrix weights
            $cleanMatrix = [];
            $cpmkSums = [];
            $subCpmkIds = [];
            foreach ($request->matrix as $assessmentId => $subCpmks) {
                foreach ($subCpmks as $subCpmkId => $bobotValue) {
                    if ($bobotValue !== null && $bobotValue !== '') {
                        $cleanVal = (float)str_replace(',', '.', (string)$bobotValue);
                        if ($cleanVal > 0) {
                            $cleanMatrix[$assessmentId][$subCpmkId] = $cleanVal;
                            $subCpmkIds[] = $subCpmkId;
                        }
                    }
                }
            }

            // Validasi batas kuota per CPMK
            if (!empty($subCpmkIds)) {
                $subCpmkModels = \App\Models\SubCPMK::with('cpmks')->whereIn('id', array_unique($subCpmkIds))->get()->keyBy('id');
                
                $matkul = Matkul::find($idMatkul);
                $targetMkIds = array_unique(array_filter([
                    $idMatkul,
                    $matkul ? $matkul->id : null,
                ]));
                if ($matkul) {
                    $kmIds = \App\Models\KurikulumMatkul::where('id_matkul', $idMatkul)->orWhere('kode_mk', $matkul->kode_mk)->pluck('id')->toArray();
                    $targetMkIds = array_unique(array_merge($targetMkIds, $kmIds));
                }

                $mkCpmkQuery = \App\Models\MKCPMK::whereIn('id_mk', $targetMkIds)
                    ->where(function($q) use ($tahunAkademik) {
                        $q->where('tahun_akademik', $tahunAkademik)->orWhereNull('tahun_akademik');
                    });
                if ($idKurikulum) {
                    $mkCpmkQuery->whereHas('cpmks', function($q) use ($idKurikulum) {
                        $q->where('id_kurikulum', $idKurikulum);
                    });
                }
                $mkCpmksMap = $mkCpmkQuery->pluck('bobot', 'id_cpmk');

                // Hitung akumulasi per CPMK
                foreach ($cleanMatrix as $assessmentId => $subs) {
                    foreach ($subs as $sId => $val) {
                        $sub = $subCpmkModels[$sId] ?? null;
                        if ($sub && $sub->id_cpmk) {
                            $cpmkSums[$sub->id_cpmk] = ($cpmkSums[$sub->id_cpmk] ?? 0) + $val;
                        }
                    }
                }

                // Cek apakah ada kelompok CPMK yang melebihi kuota
                foreach ($cpmkSums as $cId => $sumVal) {
                    if (isset($mkCpmksMap[$cId])) {
                        $cpmkLimit = (float)$mkCpmksMap[$cId];
                        $limitDecimal = ($cpmkLimit > 1) ? ($cpmkLimit / 100.0) : $cpmkLimit;
                        $limitPct = ($cpmkLimit <= 1) ? ($cpmkLimit * 100.0) : $cpmkLimit;

                        $isDecimal = ($sumVal <= 1.0);
                        $maxAllowed = $isDecimal ? ($limitDecimal + 0.0001) : ($limitPct + 0.001);

                        if ($sumVal > $maxAllowed) {
                            $cpmkObj = \App\Models\CPMK::find($cId);
                            $cpmkKode = $cpmkObj ? $cpmkObj->kode_cpmk : "CPMK #{$cId}";
                            $displaySum = number_format($sumVal, 2, ',', '');
                            $displayLimit = $isDecimal ? number_format($limitDecimal, 2, ',', '') : number_format($limitPct, 1, ',', '') . '%';
                            if ($request->ajax() || $request->wantsJson()) {
                                return response()->json([
                                    'success' => false,
                                    'message' => "Akumulasi bobot seluruh Sub-CPMK di bawah {$cpmkKode} ({$displaySum}) melebihi Kuota Porsi Matriks ({$displayLimit})! Total gabungan Sub-CPMK tidak boleh melebihi kuota CPMK."
                                ], 422);
                            }
                            return redirect()->back()->with('error', "Akumulasi bobot seluruh Sub-CPMK di bawah {$cpmkKode} ({$displaySum}) melebihi Kuota Porsi Matriks ({$displayLimit})! Total gabungan Sub-CPMK tidak boleh melebihi kuota CPMK.");
                        }
                    }
                }
            }

            DB::beginTransaction();
            try {
                // Delete existing bobot_assesment for this course (id_matkul) and selected tahun_akademik & semester
                $assessmentIds = Assesment::where('id_matkul', $idMatkul)->pluck('id');
                $deleteQuery = BobotAssesment::whereIn('id_assesment', $assessmentIds)
                    ->where(function($q) use ($tahunAkademik) {
                        $q->where('tahun_akademik', $tahunAkademik)->orWhereNull('tahun_akademik');
                    })
                    ->where(function($q) use ($semester) {
                        $q->where('semester', $semester)->orWhereNull('semester');
                    });
                if ($idKurikulum) {
                    $deleteQuery->where(function($q) use ($idKurikulum) {
                        $q->where('id_kurikulum', $idKurikulum)->orWhereNull('id_kurikulum');
                    });
                }
                $deleteQuery->delete();

                // Save new mappings
                foreach ($cleanMatrix as $assessmentId => $subCpmks) {
                    foreach ($subCpmks as $subCpmkId => $cleanBobot) {
                        BobotAssesment::create([
                            'id_assesment'   => $assessmentId,
                            'id_sub_cpmk'    => $subCpmkId,
                            'bobot'          => $cleanBobot,
                            'tahun_akademik' => $tahunAkademik,
                            'semester'       => $semester,
                            'program_id'     => $programId,
                            'id_kurikulum'   => $idKurikulum,
                        ]);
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

        $payload = $request->all();
        if (empty($payload['tahun_akademik'])) {
            $payload['tahun_akademik'] = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        }
        if (empty($payload['semester'])) {
            $payload['semester'] = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
        }
        if (empty($payload['id_kurikulum'])) {
            $sub = \App\Models\SubCPMK::find($request->id_sub_cpmk);
            $payload['id_kurikulum'] = $sub->id_kurikulum ?? null;
        }
        $bobotAssesment = BobotAssesment::create($payload);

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

    public function copyBobot(Request $request)
    {
        $programId = $request->input('program_id');
        $fromYear  = $request->input('from_tahun_akademik');
        $toYear    = $request->input('to_tahun_akademik');

        if (!$fromYear || !$toYear) {
            return redirect()->back()->with('error', 'Parameter salin matriks bobot tidak lengkap.');
        }

        if ($fromYear === $toYear) {
            return redirect()->back()->with('error', 'Tahun akademik sumber dan tujuan tidak boleh sama.');
        }

        $sourceData = BobotAssesment::where(function ($q) use ($fromYear) {
            $q->where('tahun_akademik', $fromYear)
              ->orWhereNull('tahun_akademik');
        });

        if ($programId) {
            $sourceData->where('program_id', $programId);
        }

        $items = $sourceData->get();

        if ($items->isEmpty()) {
            return redirect()->back()->with('error', "Tidak ada data Bobot Assesment pada Tahun Akademik {$fromYear} untuk disalin.");
        }

        $copiedCount = 0;
        foreach ($items as $src) {
            BobotAssesment::updateOrCreate(
                [
                    'id_assesment'   => $src->id_assesment,
                    'id_sub_cpmk'    => $src->id_sub_cpmk,
                    'tahun_akademik' => $toYear,
                ],
                [
                    'bobot'      => $src->bobot,
                    'semester'   => $src->semester,
                    'program_id' => $src->program_id,
                ]
            );
            $copiedCount++;
        }

        return redirect()->route('bobot_assesment.index', [
            'program_id' => $programId,
            'tahun_akademik' => $toYear
        ])->with('success', "Berhasil menyalin {$copiedCount} Bobot Assesment dari Tahun {$fromYear} ke Tahun {$toYear}.");
    }

    public function getByMatkul($id_matkul)
    {
        $ta = request('tahun_akademik');
        $matkul = \App\Models\Matkul::find($id_matkul);
        $km = \App\Models\KurikulumMatkul::where('id_matkul', $id_matkul)->orWhere('id', $id_matkul)->first();
        $targetMkIds = array_unique(array_filter([$id_matkul, $km->id ?? null, $km->id_matkul ?? null]));
        $kurId = request('id_kurikulum') ?: ($matkul->id_kurikulum ?? ($km->id_kurikulum ?? null));

        $query = BobotAssesment::with(['assesments', 'subcpmks.cpmks'])
            ->whereHas('assesments', function($q) use ($targetMkIds) {
                $q->whereIn('id_matkul', $targetMkIds);
            });

        if ($kurId) {
            $query->where(function($q) use ($kurId) {
                $q->where('id_kurikulum', $kurId)
                  ->orWhereNull('id_kurikulum')
                  ->orWhereHas('subcpmks.cpmks', function($sq) use ($kurId) {
                      $sq->where('id_kurikulum', $kurId);
                  });
            });
        }

        if ($ta) {
            $hasTaBobot = (clone $query)->where('tahun_akademik', $ta)->exists();
            if ($hasTaBobot) {
                $query->where('tahun_akademik', $ta);
            }
        }

        $data = $query->get()->unique(function($item) {
            return $item->id_assesment . '-' . $item->id_sub_cpmk;
        })->values();
        return response()->json($data);
    }
}
