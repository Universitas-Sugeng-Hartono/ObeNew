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
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses');
                    if ($coursesResponse->successful()) {
                        $courses = $coursesResponse->json('data') ?? [];
                        foreach ($courses as $c) {
                            $kodeMk = $c['code'] ?? null;
                            if ($kodeMk) {
                                // Fetch students for each course
                                $studentsResponse = Http::withToken($token)->acceptJson()
                                    ->get('https://siakad.sugenghartono.ac.id/api/course-students', [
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
                            ->get('https://siakad.sugenghartono.ac.id/api/lecturer-students', [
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

        // Build mahasiswa query
        $mahasiswaQuery = Mahasiswa::with('prodis');

        if (is_array($allowedNims)) {
            $mahasiswaQuery->whereIn('nim', $allowedNims);
        }

        if ($request->filled('program_id')) {
            $mahasiswaQuery->where('prodi', $request->program_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $mahasiswaQuery->where(function ($q) use ($search) {
                $q->where('nim', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        $students = $mahasiswaQuery->orderBy('nama')->paginate(20);

        // Attach summary: jumlah assessment & hasil
        $students->getCollection()->transform(function ($mhs) {
            $mhs->jumlah_nilai   = NilaiAssesment::where('nim', $mhs->nim)->count();
            $mhs->jumlah_hasil   = Hasil::where('nim', $mhs->nim)->count();
            return $mhs;
        });

        return view('dosen.hasil.index', compact('students', 'programs'));
    }

    public function show(Request $request, $nim)
    {
        // 1. Get the student details
        $mahasiswa = Mahasiswa::with('prodis')->where('nim', $nim)->firstOrFail();
        
        // 2. Resolve kurikulum for student
        $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $mahasiswa->prodi)->get();

        $resolvedKurikulumId = $request->input('id_kurikulum');
        if (!$resolvedKurikulumId) {
            // Prioritas 1: kurikulum dari nilai asesmen yang sudah dimiliki mahasiswa ini
            $resolvedKurikulumId = NilaiAssesment::where('nim', $nim)
                ->whereNotNull('id_kurikulum')
                ->latest('id')
                ->value('id_kurikulum');
        }
        if (!$resolvedKurikulumId) {
            // Prioritas 2: kurikulum dari kurikulum_matkul mata kuliah yang pernah dinilai
            $gradedMatkulIds = NilaiAssesment::where('nim', $nim)
                ->with('assesment')
                ->get()
                ->pluck('assesment.id_matkul')
                ->filter()
                ->unique();
            if ($gradedMatkulIds->isNotEmpty()) {
                $kmKurId = \App\Models\KurikulumMatkul::whereIn('id_matkul', $gradedMatkulIds)
                    ->orWhereIn('id', $gradedMatkulIds)
                    ->whereNotNull('id_kurikulum')
                    ->value('id_kurikulum');
                if ($kmKurId) {
                    $resolvedKurikulumId = $kmKurId;
                }
            }
        }
        if (!$resolvedKurikulumId) {
            // Prioritas 3: fallback ke kurikulum prodi terbaru / pertama
            $resolvedKurikulumId = $kurikulums->last()->id ?? null;
        }

        $activeKurikulum = $kurikulums->firstWhere('id', $resolvedKurikulumId);

        // Build CPMK score map: [cpmk_id => score] and achievements list
        $cpmkScoreMap     = [];
        $cpmkAchievements = [];
        $processedCpmkIds = [];

        // A. Process CPMKs defined for this student's program & curriculum
        $cpmkQuery = \App\Models\CPMK::where('program_id', $mahasiswa->prodi);
        if ($resolvedKurikulumId) {
            $cpmkQuery->where('id_kurikulum', $resolvedKurikulumId);
        }
        $prodiCpmks = $cpmkQuery->get();

        foreach ($prodiCpmks as $cpmk) {
            $matkul = $this->getMatkulForCpmk($cpmk, $nim);
            $matkulId = $matkul ? $matkul->id : null;
            $score = $this->calculateStudentCpmkScore($nim, $cpmk->id, $matkulId);

            if ($score !== null) {
                $cpmkScoreMap[$cpmk->id] = $score;
                $processedCpmkIds[] = $cpmk->id;
                $cpmkAchievements[] = [
                    'kode_mk'   => $matkul->kode_mk ?? '-',
                    'nama_mk'   => $matkul->nama_mk ?? 'Mata Kuliah Prodi',
                    'kode_cpmk' => $cpmk->kode_cpmk,
                    'deskripsi' => $cpmk->deskripsi,
                    'nilai'     => round($score, 2),
                ];
            }
        }

        // B. Process CPMKs from courses where student has assessment grades
        $gradedMatkulIds = \App\Models\NilaiAssesment::where('nim', $nim)
            ->with('assesment')
            ->get()
            ->pluck('assesment.id_matkul')
            ->filter()
            ->unique();

        foreach ($gradedMatkulIds as $mkId) {
            $matkul = \App\Models\Matkul::find($mkId);
            if (!$matkul) continue;

            $mkCpmkQuery = \App\Models\MKCPMK::where('id_mk', $mkId);
            if ($resolvedKurikulumId) {
                $mkCpmkQuery->whereHas('cpmks', function($q) use ($resolvedKurikulumId) {
                    $q->where('id_kurikulum', $resolvedKurikulumId);
                });
            }
            $mkCpmkIds = $mkCpmkQuery->pluck('id_cpmk');

            $directCpmkQuery = \App\Models\CPMK::where('id_cpmk', $mkId);
            if ($resolvedKurikulumId) {
                $directCpmkQuery->where('id_kurikulum', $resolvedKurikulumId);
            }
            $directCpmkIds = $directCpmkQuery->pluck('id');

            $subCpmkQuery = \App\Models\SubCPMK::where('id_matkul', $mkId);
            if ($resolvedKurikulumId) {
                $subCpmkQuery->where(function($q) use ($resolvedKurikulumId) {
                    $q->where('id_kurikulum', $resolvedKurikulumId)
                      ->orWhereHas('cpmks', function($cq) use ($resolvedKurikulumId) {
                          $cq->where('id_kurikulum', $resolvedKurikulumId);
                      });
                });
            }
            $subCpmkCpmkIds = $subCpmkQuery->pluck('id_cpmk');
            $allCpmkIds = $mkCpmkIds->merge($directCpmkIds)->merge($subCpmkCpmkIds)->filter()->unique();

            foreach ($allCpmkIds as $cpmkId) {
                if (in_array($cpmkId, $processedCpmkIds)) continue;

                $cpmk = \App\Models\CPMK::find($cpmkId);
                if (!$cpmk) continue;

                $score = $this->calculateStudentCpmkScore($nim, $cpmk->id, $mkId);
                if ($score !== null) {
                    $cpmkScoreMap[$cpmk->id] = $score;
                    $processedCpmkIds[] = $cpmk->id;
                    $cpmkAchievements[] = [
                        'kode_mk'   => $matkul->kode_mk ?? '-',
                        'nama_mk'   => $matkul->nama_mk ?? '-',
                        'kode_cpmk' => $cpmk->kode_cpmk,
                        'deskripsi' => $cpmk->deskripsi,
                        'nilai'     => round($score, 2),
                    ];
                }
            }
        }

        // 3. Calculate CPL scores from CPMK scores via cpmk_cpl mapping (filtered by kurikulum)
        $cplAchievements = collect();
        $cplQuery = \App\Models\CPL::where('program_id', $mahasiswa->prodi);
        if ($resolvedKurikulumId) {
            $cplQuery->where('id_kurikulum', $resolvedKurikulumId);
        }
        $cpls = $cplQuery->get();

        foreach ($cpls as $cpl) {
            $cpmkCplMappings = \App\Models\CPMKCPL::where('id_cpl', $cpl->id)->get();
            $totalWeightedCpmk = 0;
            $totalCpmkWeight   = 0;
            $cplScore          = null;

            if ($cpmkCplMappings->isNotEmpty()) {
                foreach ($cpmkCplMappings as $mapping) {
                    $w = ($mapping->bobot > 0) ? (float)$mapping->bobot : 1.0;
                    $totalCpmkWeight += $w;

                    $score = $cpmkScoreMap[$mapping->id_cpmk] ?? null;
                    if ($score === null) {
                        $score = $this->calculateStudentCpmkScore($nim, $mapping->id_cpmk);
                        if ($score !== null) {
                            $cpmkScoreMap[$mapping->id_cpmk] = $score;
                        }
                    }

                    if ($score !== null) {
                        $totalWeightedCpmk += ($score * $w);
                    }
                }

                if ($totalCpmkWeight > 0) {
                    $cplScore = $totalWeightedCpmk / $totalCpmkWeight;
                }
            }

            // Fallback: check stored Hasil record if dynamic calculation returns null
            if ($cplScore === null) {
                $savedHasil = \App\Models\Hasil::where('nim', $nim)->where('id_cpl', $cpl->id)->first();
                if ($savedHasil && $savedHasil->nilai_cpl !== null) {
                    $cplScore = (float)$savedHasil->nilai_cpl;
                }
            }

            if ($cplScore !== null) {
                $cplAchievements->push((object)[
                    'id_cpl'    => $cpl->id,
                    'kode_cpl'  => $cpl->kode_cpl ?? $cpl->id_pl,
                    'deskripsi' => $cpl->deskripsi_cpl,
                    'nilai_cpl' => round($cplScore, 2),
                    'cpls'      => $cpl,
                ]);
            }
        }

        // 4. Calculate PL scores from CPL scores via cpl_pl mapping (filtered by kurikulum)
        $plAchievements = [];
        $plQuery = \App\Models\PL::where('program_id', $mahasiswa->prodi);
        if ($resolvedKurikulumId) {
            $plQuery->where('id_kurikulum', $resolvedKurikulumId);
        }
        $pls = $plQuery->get();

        foreach ($pls as $pl) {
            $mappings = \App\Models\CPLPL::where('id_pl', $pl->id)->get();
            $totalWeightedCpl = 0;
            $totalCplWeight   = 0;

            foreach ($mappings as $mapping) {
                $cplRow = $cplAchievements->firstWhere('id_cpl', $mapping->id_cpl);
                if ($cplRow) {
                    $w = ($mapping->bobot > 0) ? (float)$mapping->bobot : 1.0;
                    $totalWeightedCpl += ($cplRow->nilai_cpl * $w);
                    $totalCplWeight   += $w;
                }
            }

            if ($totalCplWeight > 0) {
                $plAchievements[] = [
                    'kode_pl'   => $pl->kode_pl,
                    'deskripsi' => $pl->deskripsi_pl,
                    'nilai'     => round($totalWeightedCpl / $totalCplWeight, 2),
                ];
            }
        }

        return view('dosen.hasil.show', compact('mahasiswa', 'cplAchievements', 'cpmkAchievements', 'plAchievements', 'kurikulums', 'resolvedKurikulumId', 'activeKurikulum'));
    }

    /**
     * Helper: Hitung Nilai CPMK seorang mahasiswa
     *
     * PENTING: Filter Sub-CPMK by id_matkul jika tersedia, untuk mencegah
     * nilai dari matkul lain yang kebetulan memakai CPMK yang sama ikut terhitung.
     */
    private function calculateStudentCpmkScore($nim, $idCpmk, $idMatkul = null)
    {
        $cpmk = \App\Models\CPMK::find($idCpmk);
        if (!$cpmk) return null;

        // Filter Sub-CPMK by matkul jika tersedia (mencegah cross-matkul bleeding)
        $subCpmkQuery = \App\Models\SubCPMK::where('id_cpmk', $idCpmk);
        if ($idMatkul) {
            $subCpmkQuery->where('id_matkul', $idMatkul);
        }
        $subCpmks = $subCpmkQuery->get();

        // Jika tidak ada Sub-CPMK untuk matkul ini → belum dikonfigurasi, return null
        if ($subCpmks->isEmpty()) {
            return null;
        }

        // Hitung berdasarkan Sub-CPMK → Bobot Assessment
        $totalSubScore = 0;
        $countSubWithScore = 0;

        foreach ($subCpmks as $subCpmk) {
            $subScore = $this->calculateStudentSubCpmkScore($nim, $subCpmk->id);
            if ($subScore !== null) {
                $totalSubScore += $subScore;
                $countSubWithScore++;
            }
        }

        if ($countSubWithScore > 0) {
            return $totalSubScore / $countSubWithScore;
        }

        // Sub-CPMK ada tapi Bobot Assessment belum dikonfigurasi atau nilai belum diinput → null
        return null;
    }

    /**
     * Helper: Hitung Nilai Sub-CPMK seorang mahasiswa
     */
    private function calculateStudentSubCpmkScore($nim, $idSubCpmk)
    {
        $bobots = \App\Models\BobotAssesment::where('id_sub_cpmk', $idSubCpmk)->get();
        if ($bobots->isEmpty()) {
            return null;
        }

        $totalWeightedGrade = 0;
        $totalWeight = 0;

        foreach ($bobots as $bobot) {
            $gradeRecord = \App\Models\NilaiAssesment::where('nim', $nim)
                ->where('id_assesment', $bobot->id_assesment)
                ->whereNotNull('nilai')
                ->first();

            if ($gradeRecord) {
                $w = ($bobot->bobot > 0) ? (float)$bobot->bobot : 1.0;
                $totalWeightedGrade += ($gradeRecord->nilai * $w);
                $totalWeight += $w;
            }
        }

        return $totalWeight > 0 ? ($totalWeightedGrade / $totalWeight) : null;
    }

    /**
     * Helper: Cari Mata Kuliah presisi untuk CPMK tertentu berdasarkan riwayat nilai / pemetaan
     */
    private function getMatkulForCpmk($cpmk, $nim = null)
    {
        $subCpmks = \App\Models\SubCPMK::where('id_cpmk', $cpmk->id)->get();
        
        // 1. Prioritaskan SubCPMK -> Assesment yang BENAR-BENAR Memiliki Nilai dari Mahasiswa Ini
        if ($nim) {
            foreach ($subCpmks as $sub) {
                $bobots = \App\Models\BobotAssesment::where('id_sub_cpmk', $sub->id)->get();
                foreach ($bobots as $b) {
                    $hasGrade = \App\Models\NilaiAssesment::where('nim', $nim)
                        ->where('id_assesment', $b->id_assesment)
                        ->whereNotNull('nilai')
                        ->exists();
                    if ($hasGrade) {
                        $assesment = \App\Models\Assesment::find($b->id_assesment);
                        if ($assesment && $assesment->id_matkul) {
                            $matkul = \App\Models\Matkul::find($assesment->id_matkul);
                            if ($matkul) return $matkul;
                        }
                    }
                }
            }
        }

        // 2. Fallback jika belum ada nilai: ambil id_matkul dari SubCPMK pertama yang punya id_matkul
        foreach ($subCpmks as $sub) {
            if ($sub->id_matkul) {
                $matkul = \App\Models\Matkul::find($sub->id_matkul);
                if ($matkul) return $matkul;
            }
        }

        // 3. Cek kolom id_cpmk langsung di tabel cpmk
        if ($cpmk->id_cpmk) {
            $matkul = \App\Models\Matkul::find($cpmk->id_cpmk);
            if ($matkul) return $matkul;
        }

        // 4. Cek matriks MKCPMK (mk_cpmk)
        $mkCpmks = \App\Models\MKCPMK::where('id_cpmk', $cpmk->id)->get();
        if ($mkCpmks->isNotEmpty()) {
            if ($nim) {
                foreach ($mkCpmks as $mc) {
                    $assesmentIds = \App\Models\Assesment::where('id_matkul', $mc->id_mk)->pluck('id');
                    if ($assesmentIds->isNotEmpty()) {
                        $hasGrade = \App\Models\NilaiAssesment::where('nim', $nim)
                            ->whereIn('id_assesment', $assesmentIds)
                            ->whereNotNull('nilai')
                            ->exists();
                        if ($hasGrade) {
                            $matkul = \App\Models\Matkul::find($mc->id_mk);
                            if ($matkul) return $matkul;
                        }
                    }
                }
            }
            $firstMk = $mkCpmks->first();
            if ($firstMk && $firstMk->id_mk) {
                $matkul = \App\Models\Matkul::find($firstMk->id_mk);
                if ($matkul) return $matkul;
            }
        }

        return null;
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