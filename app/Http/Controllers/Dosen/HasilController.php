<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use App\Models\CPL;
use App\Models\{Mahasiswa, Prodi};
use App\Models\Hasil;
use App\Models\NilaiAssesment;
use App\Models\Assesment;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class HasilController extends Controller
{
    public function index(Request $request)
    {
        $token      = session('siakad_token');
        $userRole   = session('siakad_user_role');
        $dosenNidn  = session('siakad_user_nidn');
        $programs   = Prodi::all();

        // Build list of NIMs this user is allowed to see
        $allowedNims = null; // null = no restriction (admin / kaprodi)

        if ($userRole == 5) {
            $apiNims = [];
            if ($token) {
                try {
                    // Fetch all courses taught by this lecturer
                    $coursesResponse = Http::withToken($token)->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses');
                    if ($coursesResponse->successful()) {
                        $courses = $coursesResponse->json('data') ?? [];
                        foreach ($courses as $c) {
                            $kodeMk = $c['code'] ?? null;
                            if ($kodeMk) {
                                // Fetch students for each course
                                $studentsResponse = Http::withToken($token)->acceptJson()
                                    ->get('http://127.0.0.1:8081/api/course-students', [
                                        'lesson_code' => $kodeMk
                                    ]);
                                if ($studentsResponse->successful()) {
                                    $courseStudents = $studentsResponse->json('data') ?? [];
                                    $nims = array_column($courseStudents, 'nim');
                                    $apiNims = array_merge($apiNims, $nims);
                                    
                                    // Auto-import student metadata locally
                                    foreach ($courseStudents as $s) {
                                        if (isset($s['nim'])) {
                                            Mahasiswa::updateOrCreate(
                                                ['nim' => $s['nim']],
                                                [
                                                    'nama'     => $s['name'] ?? 'Mahasiswa Siakad',
                                                    'angkatan' => $s['angkatan'] ?? ('20' . substr($s['nim'], 2, 2)),
                                                    'prodi'    => $s['id_prodi'] ?? '24',
                                                ]
                                            );
                                        }
                                    }
                                }
                            }
                        }
                    }
                    
                    // Fallback to lecturer-students API if above is empty
                    if (empty($apiNims)) {
                        $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                        $semesterSetting    = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                        $response = Http::withToken($token)->acceptJson()
                            ->get('http://127.0.0.1:8081/api/lecturer-students', [
                                'tahun_ajaran' => $tahunAjaranSetting,
                                'semester'     => $semesterSetting,
                            ]);
                        if ($response->successful()) {
                            $apiNims = array_column($response->json('data') ?? [], 'nim');
                        }
                    }
                } catch (\Exception $e) {
                    \Log::error('HasilController@index API fetch: ' . $e->getMessage());
                }
            }

            $localNims = [];
            if ($dosenNidn) {
                $normalizedNip = ltrim($dosenNidn, '0');
                $dosen         = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $kodemks         = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                    $matkulIds       = Matkul::whereIn('kode_mk', $kodemks)->pluck('id')->toArray();
                    $assesmentIds    = Assesment::whereIn('id_matkul', $matkulIds)->pluck('id')->toArray();
                    $localNims       = NilaiAssesment::whereIn('id_assesment', $assesmentIds)->distinct('nim')->pluck('nim')->toArray();
                }
            }

            $allowedNims = array_unique(array_merge($apiNims, $localNims));
        }

        // ---- Build student list from NilaiAssesment ----
        $nimQuery = NilaiAssesment::distinct('nim')->pluck('nim');
        if (is_array($allowedNims)) {
            $nimQuery = NilaiAssesment::whereIn('nim', $allowedNims)->distinct('nim')->pluck('nim');
        }

        // Also include students from hasil_cpl_mahasiswa that may not have nilai yet
        $nimFromHasil = Hasil::distinct('nim')->pluck('nim');
        $allNims = $nimQuery->merge($nimFromHasil)->unique()->values();

        // Apply program_id filter
        if ($request->filled('program_id')) {
            $allNims = Mahasiswa::whereIn('nim', $allNims)
                ->where('prodi', $request->program_id)
                ->pluck('nim');
        }

        // Apply search filter
        if ($request->filled('search')) {
            $search  = $request->search;
            $allNims = Mahasiswa::whereIn('nim', $allNims)
                ->where(function ($q) use ($search) {
                    $q->where('nim', 'like', "%{$search}%")
                      ->orWhere('nama', 'like', "%{$search}%");
                })->pluck('nim');
        }

        // Build paginated student list with summary stats
        $students = Mahasiswa::with('prodis')
            ->whereIn('nim', $allNims)
            ->orderBy('nama')
            ->paginate(20);

        // Attach summary: jumlah assessment sudah diisi per mahasiswa
        $students->getCollection()->transform(function ($mhs) {
            $mhs->jumlah_nilai   = NilaiAssesment::where('nim', $mhs->nim)->count();
            $mhs->jumlah_hasil   = Hasil::where('nim', $mhs->nim)->count();
            return $mhs;
        });

        return view('dosen.hasil.index', compact('students', 'programs'));
    }

    public function show($nim)
    {
        // 1. Get the student details
        $mahasiswa = Mahasiswa::with('prodis')->where('nim', $nim)->firstOrFail();
        
        // 2. Fetch CPL achievements for this student
        // 2. Calculate all CPMK scores for this student from nilai_assesment data
        $nilaiAssessments = \App\Models\NilaiAssesment::with('assesment.matkuls')
            ->where('nim', $nim)->get();

        // Group by matkul
        $gradesByMatkul = [];
        foreach ($nilaiAssessments as $grade) {
            $mkId = $grade->assesment->id_matkul ?? null;
            if ($mkId) $gradesByMatkul[$mkId][] = $grade;
        }

        // Build CPMK score map: [cpmk_id => score]
        $cpmkScoreMap   = [];
        $cpmkAchievements = [];

        foreach ($gradesByMatkul as $matkulId => $grades) {
            $matkul = \App\Models\Matkul::find($matkulId);
            if (!$matkul) continue;

            $cpmks = \App\Models\CPMK::where('id_cpmk', $matkulId)->get();

            foreach ($cpmks as $cpmk) {
                // CPMK score = average of Sub-CPMK scores (NA = (SubCPMK1 + ... + SubCPMKn) / n)
                $subCpmks = \App\Models\SubCPMK::where('id_cpmk', $cpmk->id)->get();
                if ($subCpmks->isEmpty()) continue;

                $totalSubScore = 0;
                $countSub = 0;

                foreach ($subCpmks as $subCpmk) {
                    // Sub-CPMK score = weighted average from bobot_assesment mapping
                    $bobots = \App\Models\BobotAssesment::where('id_sub_cpmk', $subCpmk->id)->get();
                    if ($bobots->isEmpty()) continue;

                    $totalWeightedGrade = 0;
                    $totalWeight = 0;

                    foreach ($bobots as $bobot) {
                        $gradeRecord = \App\Models\NilaiAssesment::where('nim', $nim)
                            ->where('id_assesment', $bobot->id_assesment)->first();
                        if ($gradeRecord) {
                            $totalWeightedGrade += ($gradeRecord->nilai * $bobot->bobot);
                            $totalWeight += $bobot->bobot;
                        }
                    }

                    if ($totalWeight > 0) {
                        $totalSubScore += ($totalWeightedGrade / $totalWeight);
                        $countSub++;
                    }
                }

                if ($countSub > 0) {
                    $cpmkScore = $totalSubScore / $countSub;
                    $cpmkScoreMap[$cpmk->id] = $cpmkScore;
                    $cpmkAchievements[] = [
                        'kode_mk'    => $matkul->kode_mk,
                        'nama_mk'    => $matkul->nama_mk,
                        'kode_cpmk'  => $cpmk->kode_cpmk,
                        'deskripsi'  => $cpmk->deskripsi,
                        'nilai'      => round($cpmkScore, 2),
                    ];
                }
            }
        }

        // 3. Calculate CPL scores from CPMK scores via cpmk_cpl mapping
        // CPL_score = sum(bobot_cpmk_cpl * nilai_cpmk) / sum(bobot_cpmk_cpl)
        $cplAchievements = collect();
        $cpls = \App\Models\CPL::where('program_id', $mahasiswa->prodi)->get();

        foreach ($cpls as $cpl) {
            $cpmkCplMappings = \App\Models\CPMKCPL::where('id_cpl', $cpl->id)->get();
            if ($cpmkCplMappings->isEmpty()) continue;

            $totalWeightedCpmk = 0;
            $totalCpmkWeight   = 0;

            foreach ($cpmkCplMappings as $mapping) {
                if (isset($cpmkScoreMap[$mapping->id_cpmk])) {
                    $totalWeightedCpmk += ($cpmkScoreMap[$mapping->id_cpmk] * $mapping->bobot);
                    $totalCpmkWeight   += $mapping->bobot;
                }
            }

            if ($totalCpmkWeight > 0) {
                $cplScore = $totalWeightedCpmk / $totalCpmkWeight;
                $cplAchievements->push((object)[
                    'id_cpl'      => $cpl->id,
                    'kode_cpl'    => $cpl->kode_cpl ?? $cpl->id_pl,
                    'deskripsi'   => $cpl->deskripsi_cpl,
                    'nilai_cpl'   => round($cplScore, 2),
                    'cpls'        => $cpl,
                ]);
            }
        }

        // 4. Calculate PL scores from CPL scores via cpl_pl mapping
        $plAchievements = [];
        $pls = \App\Models\PL::where('program_id', $mahasiswa->prodi)->get();

        foreach ($pls as $pl) {
            $mappings = \App\Models\CPLPL::where('id_pl', $pl->id)->get();
            $totalWeightedCpl = 0;
            $totalCplWeight   = 0;

            foreach ($mappings as $mapping) {
                $cplRow = $cplAchievements->firstWhere('id_cpl', $mapping->id_cpl);
                if ($cplRow) {
                    $totalWeightedCpl += ($cplRow->nilai_cpl * $mapping->bobot);
                    $totalCplWeight   += $mapping->bobot;
                }
            }

            if ($totalCplWeight > 0) {
                $plAchievements[] = [
                    'kode_pl'    => $pl->kode_pl,
                    'deskripsi'  => $pl->deskripsi_pl,
                    'nilai'      => round($totalWeightedCpl / $totalCplWeight, 2),
                ];
            }
        }

        return view('dosen.hasil.show', compact('mahasiswa', 'cplAchievements', 'cpmkAchievements', 'plAchievements'));
    }

    public function create()
    {
        $mahasiswa = Mahasiswa::all();
        $cpl = CPL::all();
        $programs = Prodi::all();
        return view('dosen.hasil.create', compact('mahasiswa', 'cpl', 'programs'));
    }

    public function getByProdiSemester($prodi, $semester)
    {
        $mahasiswa = Mahasiswa::where('prodi', $prodi)
            ->where('angkatan', $semester)
            ->get();

        return response()->json($mahasiswa);
    }

    public function getCPLByProdi($id)
    {
        $cpl = CPL::where('program_id', $id)->get();
        return response()->json($cpl);
    }

    public function store(Request $request)
    {
        Hasil::create($request->all());
        return redirect()->route('hasil.index');
    }

    public function edit($id)
    {
        $hasil = Hasil::findOrFail($id);
        return view('dosen.hasil.edit', compact('hasil'));
    }

    public function update(Request $request, $id)
    {
        $hasil = Hasil::findOrFail($id);
        $hasil->update($request->all());
        return redirect()->route('hasil.index');
    }

    public function destroy($id)
    {
        $hasil = Hasil::findOrFail($id);
        $hasil->delete();
        return redirect()->route('hasil.index');
    }
}