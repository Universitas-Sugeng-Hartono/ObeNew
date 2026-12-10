<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Assesment;
use App\Models\Mahasiswa;
use App\Models\NilaiAssesment;
use App\Models\SubCPMK;
use App\Models\BobotAssesment;
use App\Models\CPMK;
use App\Models\MKCPMK;
use App\Models\CPMKCPL;
use App\Models\CPL;
use App\Models\Hasil;
use App\Models\Statistik;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DB;

class NilaiAssesmentController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token') ?: Setting::getByKey('latest_siakad_token');
        $userRole = session('siakad_user_role');
        $userName = session('siakad_user_name');
        $dosenNip = session('siakad_user_nidn');

        $tahunAjaran = $request->tahun_ajaran ?? Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $semesterInput = $request->semester ?? Setting::getByKey('aktif_semester', 'Ganjil');
        if (is_numeric($semesterInput)) {
            $semesterSetting = ((int)$semesterInput % 2 !== 0) ? 'Ganjil' : 'Genap';
        } elseif (preg_match('/(\d+)/', (string)$semesterInput, $matches)) {
            $semesterSetting = ((int)$matches[1] % 2 !== 0) ? 'Ganjil' : 'Genap';
        } else {
            $semesterSetting = $semesterInput;
        }

        $prodiId = session('siakad_user_prodi_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($tahunAjaran, $semesterSetting);
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }


        $taughtMatkuls = ($userRole == 5) ? ($taughtMatkuls ?? []) : [];

        $selectedProgram = $request->program_id;
        if ((int)$userRole === 17 && (!$selectedProgram || !in_array($selectedProgram, $dekanProdiIds))) {
            $selectedProgram = $programs->first()->ID_PRODI ?? null;
        }

        $selectedSemester = $request->semester;

        $matkuls = [];
        if ($selectedProgram) {
            $matkulsQuery = Matkul::where('id_prodi', $selectedProgram);
            if ($userRole == 5 && !empty($taughtMatkuls)) {
                $matkulsQuery->whereIn('kode_mk', $taughtMatkuls);
            }
            if (!empty($selectedSemester)) {
                $matkulsQuery->where(function($q) use ($selectedSemester) {
                    $q->where('semester', (string)$selectedSemester)
                      ->orWhereHas('kurikulumMatkul', function($sq) use ($selectedSemester) {
                          $sq->where('semester', $selectedSemester);
                      });
                });
            }
            $matkuls = $matkulsQuery->get();
        }

        $selectedMatkul = $request->id_matkul;
        if ($selectedMatkul && !$matkuls->pluck('id')->contains($selectedMatkul)) {
            $selectedMatkul = null;
        }

        $selectedKelas = $selectedMatkul ? $request->kelas : null;
        $assesments = [];
        $students = [];
        $existingGrades = [];
        $existingFinalGrades = [];
        $existingNhGrades = [];
        $classes = [];
        $academicYears = [];

        if ($token) {
            try {
                $response = Http::withToken($token)->acceptJson()->get('https://siakad.sugenghartono.ac.id/api/get-tahun-akademik');
                if ($response->successful()) {
                    $academicYears = $response->json('data') ?? [];
                }
            } catch (\Exception $e) {}
        }
        if (empty($academicYears)) {
            $academicYears = [
                ['name' => '2022/2023'],
                ['name' => '2023/2024'],
                ['name' => '2024/2025'],
                ['name' => '2025/2026'],
            ];
        }

        if ($selectedMatkul) {
            $matkulModel = Matkul::find($selectedMatkul);
            $kurId = $matkulModel->id_kurikulum ?? ($matkulModel->kurikulumMatkul->id_kurikulum ?? null);
            $assesmentQuery = Assesment::where('id_matkul', $selectedMatkul);
            if ($kurId) {
                $assesmentQuery->where(function ($q) use ($kurId) {
                    $q->where('id_kurikulum', $kurId)->orWhereNull('id_kurikulum');
                });
            }
            if ($tahunAjaran) {
                $hasTaData = (clone $assesmentQuery)->where('tahun_akademik', $tahunAjaran)->exists();
                if ($hasTaData) {
                    $assesmentQuery->where('tahun_akademik', $tahunAjaran);
                } else {
                    $hasNullTa = (clone $assesmentQuery)->whereNull('tahun_akademik')->exists();
                    if ($hasNullTa) {
                        $assesmentQuery->whereNull('tahun_akademik');
                    } else {
                        $fallbackTa = (clone $assesmentQuery)->whereNotNull('tahun_akademik')->orderBy('tahun_akademik', 'desc')->value('tahun_akademik');
                        if ($fallbackTa) {
                            $assesmentQuery->where('tahun_akademik', $fallbackTa);
                        }
                    }
                }
            }
            $assesments = $assesmentQuery->get();
            foreach ($assesments as $as) {
                $sumBobot = \App\Models\BobotAssesment::where('id_assesment', $as->id)->sum('bobot');
                if ($sumBobot > 0) {
                    $as->bobot = $sumBobot <= 1 ? round($sumBobot * 100, 2) : round($sumBobot, 2);
                }
            }
        }

        if ($selectedProgram && $selectedMatkul) {
            $matkul = Matkul::find($selectedMatkul);
            if ($matkul) {
                $siakadStudents = [];
                if ($token) {
                    try {
                        $params = [
                            'lesson_code' => $matkul->kode_mk,
                            'tahun_ajaran' => $tahunAjaran,
                            'semester' => $semesterSetting
                        ];
                        if ($selectedKelas) {
                            $params['id_class_room'] = $selectedKelas;
                        }
                        $response = Http::withToken($token)->acceptJson()->get('https://siakad.sugenghartono.ac.id/api/course-students', $params);
                        if ($response->successful()) {
                            $siakadStudents = $response->json('data') ?? [];
                        }
                    } catch (\Exception $e) {}
                }

                if (!empty($siakadStudents)) {
                    $enrolledNims = array_column($siakadStudents, 'nim');
                    $studentsQuery = Mahasiswa::whereIn('nim', $enrolledNims);

                    // Build $classes using id_class_room as id (consistent with AJAX /lecturer-classes response)
                    $seenClassIds = [];
                    foreach ($siakadStudents as $s) {
                        $cid  = $s['id_class_room'] ?? null;
                        $cname = $s['kelas'] ?? null;
                        if ($cid && $cname && !in_array($cid, $seenClassIds)) {
                            $seenClassIds[]  = $cid;
                            $classes[] = ['id' => $cid, 'name' => $cname];
                        }
                    }

                    if ($selectedKelas) {
                        $filteredNims = [];
                        foreach ($siakadStudents as $s) {
                            // $selectedKelas is id_class_room (numeric) from AJAX dropdown
                            if (isset($s['id_class_room']) && (string)$s['id_class_room'] === (string)$selectedKelas) {
                                $filteredNims[] = $s['nim'];
                            }
                        }
                        $studentsQuery->whereIn('nim', $filteredNims);
                    }
                    $students = $studentsQuery->get();
                } else {
                    $students = Mahasiswa::where('prodi', $selectedProgram)->get();
                }

                if (empty($classes) && $token) {
                    try {
                        $respClasses = Http::withToken($token)->acceptJson()->get('https://siakad.sugenghartono.ac.id/api/lecturer-classes', [
                            'lesson_code' => $matkul->kode_mk,
                            'tahun_ajaran' => $tahunAjaran,
                            'semester' => $semesterSetting
                        ]);
                        if ($respClasses->successful()) {
                            $classes = $respClasses->json('data') ?? [];
                        }
                    } catch (\Exception $e) {}
                }

                if ($request->filled('search')) {
                    $search = $request->search;
                    $students = $students->filter(function($m) use ($search) {
                        return stripos($m->nim, $search) !== false || stripos($m->nama, $search) !== false;
                    });
                }
            }

            $activeSemester = Setting::getByKey('aktif_semester', 'Ganjil');
            $existingGrades = NilaiAssesment::whereIn('id_assesment', $assesments->pluck('id'))
                ->where('tahun_ajaran', $tahunAjaran)
                ->where(function ($q) use ($activeSemester) {
                    $q->where('semester', $activeSemester)
                      ->orWhereNull('semester');
                })
                ->get()
                ->groupBy('nim')
                ->map(function ($grades) {
                    return $grades->pluck('nilai', 'id_assesment')->toArray();
                })
                ->toArray();

            $matkulModel = Matkul::find($selectedMatkul);
            if ($matkulModel) {
                $nilaiRecords = \App\Models\Nilai::where('kode_mk', $matkulModel->kode_mk)
                    ->whereIn('nim', $students->pluck('nim'))
                    ->get();
                $existingFinalGrades = $nilaiRecords->pluck('nilai', 'nim')->toArray();
                $existingNhGrades    = $nilaiRecords->pluck('nilai_huruf', 'nim')->toArray();
            }
        }

        $rumusKustom = $selectedMatkul ? Setting::getByKey('rumus_nilai_akhir_matkul_' . $selectedMatkul, null) : null;

        $cpmkMappingData = [];
        if ($selectedMatkul) {
            $cpmkList = CPMK::where('id_cpmk', $selectedMatkul)->get();
            if ($cpmkList->isEmpty()) {
                $subCpmks = SubCPMK::whereHas('cpmks', function($q) use ($selectedMatkul) {
                    $q->where('id_cpmk', $selectedMatkul);
                })->with('cpmks')->get();
                $cpmkIds = $subCpmks->pluck('id_cpmk')->unique();
                $cpmkList = CPMK::whereIn('id', $cpmkIds)->get();
            }

            foreach ($cpmkList as $cpmk) {
                $subs = SubCPMK::where('id_cpmk', $cpmk->id)->get();
                $subData = [];
                foreach ($subs as $sub) {
                    $bobots = BobotAssesment::where('id_sub_cpmk', $sub->id)
                        ->whereIn('id_assesment', $assesments->pluck('id'))
                        ->get();
                    $bobotData = [];
                    foreach ($bobots as $b) {
                        $bobotData[] = [
                            'id_assesment' => $b->id_assesment,
                            'bobot'        => (float)$b->bobot,
                        ];
                    }
                    $subData[] = [
                        'id'            => $sub->id,
                        'kode_sub_cpmk' => $sub->kode_sub_cpmk,
                        'bobots'        => $bobotData,
                    ];
                }
                $cpmkMappingData[] = [
                    'id'        => $cpmk->id,
                    'kode_cpmk' => $cpmk->kode_cpmk,
                    'deskripsi' => $cpmk->deskripsi,
                    'subs'      => $subData,
                ];
            }
        }

        $skalaNilaiList = \App\Models\SkalaNilai::orderBy('batas_bawah', 'desc')->get();

        return view('dosen.nilai_assesment.index', compact(
            'programs',
            'matkuls',
            'assesments',
            'students',
            'existingGrades',
            'existingFinalGrades',
            'existingNhGrades',
            'selectedProgram',
            'selectedMatkul',
            'selectedKelas',
            'classes',
            'tahunAjaran',
            'academicYears',
            'rumusKustom',
            'cpmkMappingData',
            'skalaNilaiList'
        ));
    }

    public function create(Request $request)
    {
        $token = session('siakad_token') ?: Setting::getByKey('latest_siakad_token');
        $userRole = session('siakad_user_role');
        $userName = session('siakad_user_name');

        $programs = Prodi::all();
        $selectedProgram = $request->program_id;
        $selectedMatkul = $request->id_matkul;
        $selectedKelas = $request->kelas;
        $tahunAjaran = $request->tahun_ajaran ?? \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $semesterInput = $request->semester ?? Setting::getByKey('aktif_semester', 'Ganjil');
        if (is_numeric($semesterInput)) {
            $semesterSetting = ((int)$semesterInput % 2 !== 0) ? 'Ganjil' : 'Genap';
        } elseif (preg_match('/(\d+)/', (string)$semesterInput, $matches)) {
            $semesterSetting = ((int)$matches[1] % 2 !== 0) ? 'Ganjil' : 'Genap';
        } else {
            $semesterSetting = $semesterInput;
        }

        $matkuls = [];
        $assesments = [];
        $students = [];
        $existingGrades = [];
        $existingFinalGrades = [];
        $existingNhGrades = [];
        $classes = [];
        $academicYears = [];

        // Fetch academic years list from SIAKAD API
        if ($token) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->get('https://siakad.sugenghartono.ac.id/api/get-tahun-akademik');

                if ($response->successful()) {
                    $academicYears = $response->json('data') ?? [];
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil tahun akademik dari SIAKAD: ' . $e->getMessage());
            }
        }

        // Fallback if API offline or empty
        if (empty($academicYears)) {
            $academicYears = [
                ['name' => '2022/2023'],
                ['name' => '2023/2024'],
                ['name' => '2024/2025'],
                ['name' => '2025/2026'],
            ];
        }

        // If user is Dosen (Role 5), filter prodis and matkuls!
        $taughtMatkuls = [];
        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($tahunAjaran, request('semester') ?? Setting::getByKey('aktif_semester', 'Ganjil'));
            
            // Filter programs based on prodis of taught courses
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
        }

        $selectedSemester = $request->semester;

        if ($selectedProgram) {
            $matkulsQuery = Matkul::where('id_prodi', $selectedProgram);
            if ($userRole == 5) {
                $matkulsQuery->whereIn('kode_mk', $taughtMatkuls);
            }
            if (!empty($selectedSemester)) {
                $matkulsQuery->where(function($q) use ($selectedSemester) {
                    $q->where('semester', (string)$selectedSemester)
                      ->orWhereHas('kurikulumMatkul', function($sq) use ($selectedSemester) {
                          $sq->where('semester', $selectedSemester);
                      });
                });
            }
            $matkuls = $matkulsQuery->get();
        }

        if ($selectedMatkul && !$matkuls->pluck('id')->contains($selectedMatkul)) {
            $selectedMatkul = null;
            $selectedKelas = null;
        }

        if ($selectedMatkul) {
            $matkulModel = Matkul::find($selectedMatkul);
            $kurId = $matkulModel->id_kurikulum ?? ($matkulModel->kurikulumMatkul->id_kurikulum ?? null);
            $assesmentQuery = Assesment::where('id_matkul', $selectedMatkul);
            if ($kurId) {
                $assesmentQuery->where(function ($q) use ($kurId) {
                    $q->where('id_kurikulum', $kurId)->orWhereNull('id_kurikulum');
                });
            }
            if ($tahunAjaran) {
                $hasTaData = (clone $assesmentQuery)->where('tahun_akademik', $tahunAjaran)->exists();
                if ($hasTaData) {
                    $assesmentQuery->where('tahun_akademik', $tahunAjaran);
                } else {
                    $hasNullTa = (clone $assesmentQuery)->whereNull('tahun_akademik')->exists();
                    if ($hasNullTa) {
                        $assesmentQuery->whereNull('tahun_akademik');
                    } else {
                        $fallbackTa = (clone $assesmentQuery)->whereNotNull('tahun_akademik')->orderBy('tahun_akademik', 'desc')->value('tahun_akademik');
                        if ($fallbackTa) {
                            $assesmentQuery->where('tahun_akademik', $fallbackTa);
                        }
                    }
                }
            }
            $assesments = $assesmentQuery->get();
            foreach ($assesments as $as) {
                $sumBobot = \App\Models\BobotAssesment::where('id_assesment', $as->id)->sum('bobot');
                if ($sumBobot > 0) {
                    $as->bobot = $sumBobot <= 1 ? round($sumBobot * 100, 2) : round($sumBobot, 2);
                }
            }
        }

        if ($selectedProgram && $selectedMatkul && !$assesments->isEmpty()) {
            $matkul = Matkul::find($selectedMatkul);
            if ($matkul) {
                // Fetch classes for the dropdown from Siakad API
                $classes = [];
                if ($token) {
                    try {
                        $response = Http::withToken($token)
                            ->acceptJson()
                            ->get('https://siakad.sugenghartono.ac.id/api/lecturer-classes', [
                                'lesson_code' => $matkul->kode_mk,
                                'tahun_ajaran' => $tahunAjaran,
                                'semester' => $semesterSetting
                            ]);
                        if ($response->successful()) {
                            $classes = $response->json('data') ?? [];
                        }
                    } catch (\Exception $e) {
                        \Log::error('Gagal mengambil kelas dari SIAKAD: ' . $e->getMessage());
                    }

                    if (empty($classes)) {
                        try {
                            $respStudents = Http::withToken($token)
                                ->acceptJson()
                                ->get('https://siakad.sugenghartono.ac.id/api/course-students', [
                                    'lesson_code' => $matkul->kode_mk,
                                    'tahun_ajaran' => $tahunAjaran,
                                    'semester' => $semesterSetting
                                ]);
                            if ($respStudents->successful()) {
                                $studentsData = $respStudents->json('data') ?? [];
                                $seenClassIds = [];
                                foreach ($studentsData as $s) {
                                    $cid = $s['id_class_room'] ?? null;
                                    $cname = $s['kelas'] ?? null;
                                    if ($cid && $cname && !in_array($cid, $seenClassIds)) {
                                        $seenClassIds[] = $cid;
                                        $classes[] = ['id' => $cid, 'name' => $cname];
                                    }
                                }
                            }
                        } catch (\Exception $e) {}
                    }
                }

                // Fetch students enrolled in this course from Siakad API
                $siakadStudents = [];
                if ($token) {
                    try {
                        $params = [
                            'lesson_code' => $matkul->kode_mk,
                            'tahun_ajaran' => $tahunAjaran,
                            'semester' => $semesterSetting
                        ];
                        if ($selectedKelas) {
                            $params['id_class_room'] = $selectedKelas;
                        }
                        $response = Http::withToken($token)
                            ->acceptJson()
                            ->get('https://siakad.sugenghartono.ac.id/api/course-students', $params);

                        if ($response->successful()) {
                            $siakadStudents = $response->json('data') ?? [];
                        }
                    } catch (\Exception $e) {
                        \Log::error('Gagal mengambil daftar mahasiswa dari SIAKAD: ' . $e->getMessage());
                    }
                }

                // If API returned students, match them to local database
                if (!empty($siakadStudents)) {
                    // Auto-sync students that are in SIAKAD but not in local OBE database
                    foreach ($siakadStudents as $s) {
                        if (!isset($s['nim'])) continue;
                        try {
                            Mahasiswa::updateOrCreate(
                                ['nim' => $s['nim']],
                                [
                                    'nama'     => $s['name'] ?? 'Mahasiswa Siakad',
                                    'angkatan' => $s['angkatan'] ?? ('20' . substr($s['nim'], 2, 2)),
                                    'prodi'    => $s['id_prodi'] ?? $selectedProgram,
                                ]
                            );
                        } catch (\Exception $ex) {
                            \Log::error('Gagal auto-import mahasiswa ' . $s['nim'] . ': ' . $ex->getMessage());
                        }
                    }

                    $enrolledNims = array_column($siakadStudents, 'nim');
                    $studentsQuery = Mahasiswa::whereIn('nim', $enrolledNims);
                    
                    if (empty($classes)) {
                        $uniqueClasses = array_values(array_unique(array_filter(array_column($siakadStudents, 'kelas'))));
                        foreach ($uniqueClasses as $cls) {
                            $classes[] = [
                                'id' => $cls,
                                'name' => $cls
                            ];
                        }
                    }
                    
                    // If a specific class is selected, filter by it (fallback / redundancy check)
                    if ($selectedKelas) {
                        $filteredNims = [];
                        foreach ($siakadStudents as $s) {
                            if ((isset($s['id_class_room']) && $s['id_class_room'] == $selectedKelas) || $s['kelas'] === $selectedKelas) {
                                $filteredNims[] = $s['nim'];
                            }
                        }
                        $studentsQuery->whereIn('nim', $filteredNims);
                    }
                    
                    $students = $studentsQuery->get();
                } else {
                    // Fallback to all students in Prodi if API is empty or offline
                    $students = Mahasiswa::where('prodi', $selectedProgram)->get();
                }
            }

            $activeSemester = Setting::getByKey('aktif_semester', 'Ganjil');
            $existingGrades = NilaiAssesment::whereIn('id_assesment', $assesments->pluck('id'))
                ->where('tahun_ajaran', $tahunAjaran)
                ->where(function ($q) use ($activeSemester) {
                    $q->where('semester', $activeSemester)
                      ->orWhereNull('semester');
                })
                ->get()
                ->groupBy('nim')
                ->map(function ($grades) {
                    return $grades->pluck('nilai', 'id_assesment')->toArray();
                })
                ->toArray();

            // Load existing final grades from Nilai table
            $matkulModel = Matkul::find($selectedMatkul);
            $existingFinalGrades = [];
            $existingNhGrades = [];
            if ($matkulModel) {
                $nilaiRecords = \App\Models\Nilai::where('kode_mk', $matkulModel->kode_mk)
                    ->whereIn('nim', $students->pluck('nim'))
                    ->get();
                $existingFinalGrades = $nilaiRecords->pluck('nilai', 'nim')->toArray();
                $existingNhGrades    = $nilaiRecords->pluck('nilai_huruf', 'nim')->toArray();
            }
        }

        // Ambil rumus kustom jika ada
        $rumusKustom = $selectedMatkul ? Setting::getByKey('rumus_nilai_akhir_matkul_' . $selectedMatkul, null) : null;

        // Ambil pemetaan CPMK-SubCPMK-Assesment untuk kalkulasi realtime client-side
        $cpmkMappingData = [];
        if ($selectedMatkul) {
            $cpmkList = CPMK::where('id_cpmk', $selectedMatkul)->get();
            if ($cpmkList->isEmpty()) {
                $subCpmks = SubCPMK::whereHas('cpmks', function($q) use ($selectedMatkul) {
                    $q->where('id_cpmk', $selectedMatkul);
                })->with('cpmks')->get();
                $cpmkIds = $subCpmks->pluck('id_cpmk')->unique();
                $cpmkList = CPMK::whereIn('id', $cpmkIds)->get();
            }

            foreach ($cpmkList as $cpmk) {
                $subs = SubCPMK::where('id_cpmk', $cpmk->id)->get();
                $subData = [];
                foreach ($subs as $sub) {
                    $bobots = BobotAssesment::where('id_sub_cpmk', $sub->id)
                        ->whereIn('id_assesment', $assesments->pluck('id'))
                        ->get();
                    $bobotData = [];
                    foreach ($bobots as $b) {
                        $bobotData[] = [
                            'id_assesment' => $b->id_assesment,
                            'bobot'        => (float)$b->bobot,
                        ];
                    }
                    $subData[] = [
                        'id'            => $sub->id,
                        'kode_sub_cpmk' => $sub->kode_sub_cpmk,
                        'bobots'        => $bobotData,
                    ];
                }
                $cpmkMappingData[] = [
                    'id'        => $cpmk->id,
                    'kode_cpmk' => $cpmk->kode_cpmk,
                    'deskripsi' => $cpmk->deskripsi,
                    'subs'      => $subData,
                ];
            }
        }

        $skalaNilaiList = \App\Models\SkalaNilai::orderBy('batas_bawah', 'desc')->get();

        return view('dosen.nilai_assesment.create', compact(
            'programs',
            'matkuls',
            'assesments',
            'students',
            'existingGrades',
            'existingFinalGrades',
            'existingNhGrades',
            'selectedProgram',
            'selectedMatkul',
            'selectedKelas',
            'classes',
            'tahunAjaran',
            'academicYears',
            'rumusKustom',
            'cpmkMappingData',
            'skalaNilaiList'
        ));
    }

    public function ajaxGetMatkulByProdi(Request $request, $program_id)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $tahunAjaran = $request->query('tahun_ajaran') ?? Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $semesterSetting = $request->query('semester') ?? Setting::getByKey('aktif_semester', 'Ganjil');

        $taughtMatkuls = [];
        if ($userRole == 5) {
            if ($token) {
                try {
                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaran,
                            'semester' => $semesterSetting,
                            'id_prodi' => $program_id
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD via AJAX: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls)) {
                $dosenNip = session('siakad_user_nidn');
                if ($dosenNip) {
                    $normalizedNip = ltrim($dosenNip, '0');
                    $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                    if ($dosen) {
                        $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                    }
                }
            }

            $matkulsQuery = Matkul::where('id_prodi', $program_id)->whereIn('kode_mk', $taughtMatkuls);
        } else {
            $matkulsQuery = Matkul::where('id_prodi', $program_id);
        }

        $selectedSemester = $request->query('semester');
        if (!empty($selectedSemester)) {
            $matkulsQuery->where(function($q) use ($selectedSemester) {
                $q->where('semester', (string)$selectedSemester)
                  ->orWhereHas('kurikulumMatkul', function($sq) use ($selectedSemester) {
                      $sq->where('semester', $selectedSemester);
                  });
            });
        }
        $matkuls = $matkulsQuery->get();

        return response()->json($matkuls);
    }

    public function ajaxGetKelasByMatkul(Request $request, $id_matkul)
    {
        $token = session('siakad_token') ?: Setting::getByKey('latest_siakad_token');
        $tahunAjaran = $request->query('tahun_ajaran') ?? Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $semesterInput = $request->query('semester') ?? Setting::getByKey('aktif_semester', 'Ganjil');

        if (is_numeric($semesterInput)) {
            $semesterSetting = ((int)$semesterInput % 2 !== 0) ? 'Ganjil' : 'Genap';
        } elseif (preg_match('/(\d+)/', (string)$semesterInput, $matches)) {
            $semesterSetting = ((int)$matches[1] % 2 !== 0) ? 'Ganjil' : 'Genap';
        } else {
            $semesterSetting = $semesterInput;
        }

        $matkul = Matkul::find($id_matkul);
        if (!$matkul) {
            return response()->json([]);
        }

        $classes = [];
        if ($token) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->get('https://siakad.sugenghartono.ac.id/api/lecturer-classes', [
                        'lesson_code' => $matkul->kode_mk,
                        'tahun_ajaran' => $tahunAjaran,
                        'semester' => $semesterSetting
                    ]);

                if ($response->successful()) {
                    $classes = $response->json('data') ?? [];
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil kelas dari SIAKAD via AJAX: ' . $e->getMessage());
            }

            // Fallback: Jika kelas dari API lecturer-classes kosong, ambil kelas dari course-students
            if (empty($classes)) {
                try {
                    $responseStudents = Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/course-students', [
                            'lesson_code' => $matkul->kode_mk,
                            'tahun_ajaran' => $tahunAjaran,
                            'semester' => $semesterSetting
                        ]);

                    if ($responseStudents->successful()) {
                        $studentsData = $responseStudents->json('data') ?? [];
                        $seenClassIds = [];
                        foreach ($studentsData as $s) {
                            $cid = $s['id_class_room'] ?? null;
                            $cname = $s['kelas'] ?? null;
                            if ($cid && $cname && !in_array($cid, $seenClassIds)) {
                                $seenClassIds[] = $cid;
                                $classes[] = [
                                    'id' => $cid,
                                    'name' => $cname
                                ];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil fallback kelas dari course-students: ' . $e->getMessage());
                }
            }
        }

        return response()->json($classes);
    }
    public function store(Request $request)
    {
        $request->validate([
            'program_id' => 'required',
            'id_matkul' => 'required',
            'tahun_ajaran' => 'required',
            'nilai' => 'required|array',
        ]);

        $nhData = $request->input('nh', []);

        $programId  = $request->program_id;
        $tahunAjaran = $request->tahun_ajaran;
        $idMatkul   = $request->id_matkul;
        $matkul     = Matkul::find($idMatkul);

        // Resolve id_kurikulum
        $idKurikulum = $request->input('id_kurikulum');
        if (empty($idKurikulum) && $matkul) {
            $idKurikulum = $matkul->id_kurikulum ?? ($matkul->kurikulumMatkul->id_kurikulum ?? null);
            if (!$idKurikulum) {
                $km = \App\Models\KurikulumMatkul::where('id', $idMatkul)->orWhere('id_matkul', $idMatkul)->first();
                $idKurikulum = $km->id_kurikulum ?? null;
            }
        }

        // Ambil rumus kustom jika ada
        $rumusKustom = Setting::getByKey('rumus_nilai_akhir_matkul_' . $idMatkul, null);

        $activeSemester = Setting::getByKey('aktif_semester', 'Ganjil');

        DB::beginTransaction();
        try {
            foreach ($request->nilai as $nim => $grades) {
                foreach ($grades as $idAssesment => $nilai) {
                    if ($nilai !== null && $nilai !== '') {
                        NilaiAssesment::updateOrCreate(
                            ['nim' => $nim, 'id_assesment' => $idAssesment, 'tahun_ajaran' => $tahunAjaran, 'semester' => $activeSemester],
                            ['nilai' => $nilai, 'program_id' => $programId, 'id_kurikulum' => $idKurikulum]
                        );
                    }
                }

                $this->calculateObeForStudent($nim, $programId, $tahunAjaran, $idKurikulum);

                if (Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe' && $matkul) {
                    // Ambil assessment AKTIF saja untuk tahun ajaran terkait
                    $courseAssesmentsQuery = Assesment::where('id_matkul', $matkul->id)->where('is_active', true);
                    if ($tahunAjaran) {
                        $hasTa = (clone $courseAssesmentsQuery)->where('tahun_akademik', $tahunAjaran)->exists();
                        if ($hasTa) {
                            $courseAssesmentsQuery->where('tahun_akademik', $tahunAjaran);
                        }
                    }
                    $courseAssesments = $courseAssesmentsQuery->get();

                    if ($rumusKustom) {
                        // Hitung dengan rumus kustom
                        $naValue = $this->computeCustomFormula($rumusKustom, $nim, $courseAssesments);
                    } else {
                        // Hitung rata-rata sederhana dari assessment aktif
                        $nilaiSum   = 0;
                        $nilaiCount = 0;
                        foreach ($courseAssesments as $as) {
                            $gradeRecord = NilaiAssesment::where('nim', $nim)->where('id_assesment', $as->id)->first();
                            if ($gradeRecord) {
                                $nilaiSum += $gradeRecord->nilai;
                                $nilaiCount++;
                            }
                        }
                        $naValue = $nilaiCount > 0 ? round($nilaiSum / $nilaiCount, 2) : null;
                    }

                    if ($naValue !== null) {
                        $tahunStart = explode('/', $tahunAjaran)[0];
                        $nilaiHuruf = $nhData[$nim] ?? null;
                        \App\Models\Nilai::updateOrCreate(
                            ['nim' => $nim, 'kode_mk' => $matkul->kode_mk],
                            ['nilai' => round($naValue, 2), 'nilai_huruf' => $nilaiHuruf, 'tahun_ajaran' => $tahunStart, 'id_dosen_mata_kuliah' => '0']
                        );
                    }
                }
            }

            $this->calculateGlobalStatistik($programId);

            DB::commit();
            return redirect()->route('nilai_assesment.index')->with('success', 'Nilai assessment berhasil disimpan dan kalkulasi OBE selesai.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Gagal menyimpan nilai assessment:', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Gagal menyimpan nilai: ' . $e->getMessage());
        }
    }

    /**
     * Hitung Nilai Akhir menggunakan rumus kustom.
     * Contoh rumus: (UTS + UAS + TUGAS) / 3  atau  0.3*UTS + 0.5*UAS + 0.2*TUGAS
     */
    private function computeCustomFormula(string $formula, string $nim, $assessments): ?float
    {
        $vars = [];
        foreach ($assessments as $as) {
            $gradeRecord = NilaiAssesment::where('nim', $nim)->where('id_assesment', $as->id)->first();
            $safeKey = preg_replace('/[^A-Z0-9_]/i', '_', strtoupper($as->nama_assesment));
            $vars[$safeKey] = $gradeRecord ? (float) $gradeRecord->nilai : 0.0;
        }

        // Ganti variabel di formula
        $expr = strtoupper($formula);
        foreach ($vars as $key => $val) {
            $expr = str_replace($key, (string)$val, $expr);
        }

        // Bersihkan karakter berbahaya; hanya izinkan angka, operator, dan spasi
        $expr = preg_replace('/[^0-9+\-*\/()\. ]/', '', $expr);

        if (empty(trim($expr))) return null;

        try {
            $result = eval('return ' . $expr . ';');
            return is_numeric($result) ? (float) $result : null;
        } catch (\Throwable $e) {
            \Log::error('Gagal evaluate rumus kustom: ' . $e->getMessage());
            return null;
        }
    }

    public function destroy($id)
    {
        $nilai = NilaiAssesment::findOrFail($id);
        $nim = $nilai->nim;
        $programId = $nilai->program_id;
        $tahunAjaran = $nilai->tahun_ajaran;

        $assesment = Assesment::find($nilai->id_assesment);
        $idMatkul = $assesment ? $assesment->id_matkul : null;
        $matkul = $idMatkul ? Matkul::find($idMatkul) : null;
        $idKurikulum = $nilai->id_kurikulum ?? ($assesment->id_kurikulum ?? ($matkul->id_kurikulum ?? null));

        DB::beginTransaction();
        try {
            $nilai->delete();
            $this->calculateObeForStudent($nim, $programId, $tahunAjaran, $idKurikulum);
            $this->calculateGlobalStatistik($programId);

            // Recalculate and update the final grade in Nilai table as well!
            if ($idMatkul && \App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe') {
                $matkul = Matkul::find($idMatkul);
                if ($matkul) {
                    $nilaiSum   = 0;
                    $nilaiCount = 0;
                    $courseAssesmentsQuery = Assesment::where('id_matkul', $matkul->id);
                    if ($tahunAjaran) {
                        $hasTa = (clone $courseAssesmentsQuery)->where('tahun_akademik', $tahunAjaran)->exists();
                        if ($hasTa) {
                            $courseAssesmentsQuery->where('tahun_akademik', $tahunAjaran);
                        }
                    }
                    $courseAssesments = $courseAssesmentsQuery->get();
                    foreach ($courseAssesments as $as) {
                        $gradeRecord = NilaiAssesment::where('nim', $nim)
                            ->where('id_assesment', $as->id)
                            ->first();
                        if ($gradeRecord) {
                            $nilaiSum += $gradeRecord->nilai;
                            $nilaiCount++;
                        }
                    }

                    if ($nilaiCount > 0) {
                        $tahunStart = explode('/', $tahunAjaran)[0];
                        \App\Models\Nilai::updateOrCreate(
                            [
                                'nim'     => $nim,
                                'kode_mk' => $matkul->kode_mk,
                             ],
                            [
                                'nilai'                => round($nilaiSum / $nilaiCount, 2),
                                'tahun_ajaran'         => $tahunStart,
                                'id_dosen_mata_kuliah' => '0',
                            ]
                        );
                    } else {
                        \App\Models\Nilai::where('nim', $nim)->where('kode_mk', $matkul->kode_mk)->delete();
                    }
                }
            }

            DB::commit();

            if (request()->ajax()) {
                return response()->json(['message' => 'Nilai assessment berhasil dihapus.']);
            }
            return redirect()->route('nilai_assesment.index')->with('success', 'Nilai assessment berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            if (request()->ajax()) {
                return response()->json(['error' => 'Gagal menghapus nilai: ' . $e->getMessage()], 500);
            }
            return redirect()->route('nilai_assesment.index')->with('error', 'Gagal menghapus nilai: ' . $e->getMessage());
        }
    }

    /**
     * AJAX Endpoint untuk memuat Mahasiswa berdasarkan Prodi
     */
    public function getMahasiswaByProdi($prodi_id)
    {
        $students = Mahasiswa::where('prodi', $prodi_id)->get();
        return response()->json($students);
    }

    /**
     * KALKULASI OBE PER MAHASISWA
     */
    private function calculateObeForStudent($nim, $programId, $tahunAjaran, $idKurikulum = null)
    {
        // Cari CPL untuk prodi & kurikulum ini
        $cplQuery = CPL::where('program_id', $programId);
        if ($idKurikulum) {
            $cplQuery->where(function($q) use ($idKurikulum) {
                $q->where('id_kurikulum', $idKurikulum);
            });
        }
        $cpls = $cplQuery->get();

        foreach ($cpls as $cpl) {
            // Cari pemetaan CPMK - CPL (sesuai kurikulum jika ada)
            $mappingQuery = CPMKCPL::where('id_cpl', $cpl->id);
            if ($idKurikulum) {
                $mappingQuery->where(function($q) use ($idKurikulum) {
                    $q->where('id_kurikulum', $idKurikulum)
                      ->orWhereNull('id_kurikulum');
                });
            }
            $mappings = $mappingQuery->get();

            $totalWeightedCpmk = 0;
            $totalCpmkWeight = 0;

            foreach ($mappings as $mapping) {
                // Standar OBE (Opsi A): Pembagi CPL selalu mengambil total bobot CPL di matriks
                $weight = ($mapping->bobot > 0) ? (float)$mapping->bobot : 1.0;
                $totalCpmkWeight += $weight;

                // Hitung nilai CPMK mahasiswa
                $cpmkScore = $this->calculateStudentCpmkScore($nim, $mapping->id_cpmk, null, $idKurikulum);

                if ($cpmkScore !== null) {
                    $totalWeightedCpmk += ($cpmkScore * $weight);
                }
            }

            // Jika ada pemetaan CPL dikonfigurasi, hitung CPL
            if ($totalCpmkWeight > 0) {
                $nilaiCpl = $totalWeightedCpmk / $totalCpmkWeight;

                // Extract 4-digit year to satisfy MySQL year column type
                $tahunAkademikDb = date('Y');
                if (preg_match('/(\d{4})/', $tahunAjaran, $matches)) {
                    $tahunAkademikDb = (int) $matches[1];
                }

                // Simpan atau update ke tabel hasil_cpl_mahasiswa (Hasil)
                Hasil::updateOrCreate(
                    [
                        'nim' => $nim,
                        'id_cpl' => $cpl->id,
                    ],
                    [
                        'nilai_cpl' => round($nilaiCpl, 2),
                        'tahun_akademik' => $tahunAkademikDb,
                        'program_id' => $programId,
                    ]
                );
            } else {
                // Hapus data CPL lama jika tidak ada CPMK valid
                Hasil::where('nim', $nim)->where('id_cpl', $cpl->id)->delete();
            }
        }
    }

    /**
     * HITUNG NILAI CPMK SEORANG MAHASISWA
     * Nilai hanya dihitung jika Sub-CPMK dan Bobot Assessment sudah dikonfigurasi.
     * Tanpa konfigurasi tersebut, fungsi mengembalikan null (tidak ada nilai CPMK).
     *
     * PENTING: Filter Sub-CPMK by id_matkul jika tersedia, untuk mencegah
     * nilai dari matkul lain yang kebetulan memakai CPMK yang sama ikut terhitung.
     */
    private function calculateStudentCpmkScore($nim, $idCpmk, $idMatkul = null, $idKurikulum = null)
    {
        // Filter Sub-CPMK by matkul & kurikulum jika tersedia (mencegah cross-matkul/kurikulum bleeding)
        $subCpmkQuery = SubCPMK::where('id_cpmk', $idCpmk);
        if ($idMatkul) {
            $subCpmkQuery->where('id_matkul', $idMatkul);
        }
        if ($idKurikulum) {
            $subCpmkQuery->where(function($q) use ($idKurikulum) {
                $q->where('id_kurikulum', $idKurikulum)->orWhereNull('id_kurikulum');
            });
        }
        $subCpmks = $subCpmkQuery->get();

        // Jika tidak ada Sub-CPMK untuk matkul ini → belum dikonfigurasi, return null
        if ($subCpmks->isEmpty()) {
            return null;
        }

        $totalWeightedSubScore = 0;
        $totalSubWeight        = 0;
        $countSubCpmkWithScore = 0;

        $defaultPattern = [0.20, 0.25, 0.25, 0.30];

        foreach ($subCpmks as $idx => $subCpmk) {
            $subCpmkScore = $this->calculateStudentSubCpmkScore($nim, $subCpmk->id, $idKurikulum);
            if ($subCpmkScore !== null) {
                // Tentukan bobot Sub-CPMK terhadap CPMK
                $rawBobot = (float)($subCpmk->bobot ?? 0);
                if ($rawBobot > 1 && $rawBobot <= 100) {
                    $rawBobot = $rawBobot / 100;
                }
                $subWeight = ($rawBobot > 0) ? $rawBobot : ($defaultPattern[$idx] ?? 0.25);

                $totalWeightedSubScore += ($subCpmkScore * $subWeight);
                $totalSubWeight        += $subWeight;
                $countSubCpmkWithScore++;
            }
        }

        // Hanya kembalikan nilai jika minimal 1 Sub-CPMK punya bobot & nilai
        if ($countSubCpmkWithScore > 0 && $totalSubWeight > 0) {
            return $totalWeightedSubScore / $totalSubWeight;
        }

        // Sub-CPMK ada tapi Bobot Assessment belum dikonfigurasi → null
        return null;
    }

    /**
     * HITUNG NILAI SUB-CPMK SEORANG MAHASISWA BERDASARKAN ASSESSMENT
     */
    private function calculateStudentSubCpmkScore($nim, $idSubCpmk, $idKurikulum = null)
    {
        // Cari semua pemetaan Assessment ke Sub-CPMK ini
        $bobotQuery = BobotAssesment::where('id_sub_cpmk', $idSubCpmk);
        if ($idKurikulum) {
            $bobotQuery->where(function($q) use ($idKurikulum) {
                $q->where('id_kurikulum', $idKurikulum)->orWhereNull('id_kurikulum');
            });
        }
        $bobots = $bobotQuery->get();
        if ($bobots->isEmpty()) {
            return null;
        }

        $totalWeightedGrade = 0;
        $totalWeight = 0;

        foreach ($bobots as $bobot) {
            // Cari nilai mahasiswa untuk assessment ini
            $gradeQuery = NilaiAssesment::where('nim', $nim)
                ->where('id_assesment', $bobot->id_assesment);
            if ($idKurikulum) {
                $gradeQuery->where(function($q) use ($idKurikulum) {
                    $q->where('id_kurikulum', $idKurikulum)->orWhereNull('id_kurikulum');
                });
            }
            $gradeRecord = $gradeQuery->first();

            if ($gradeRecord) {
                $totalWeightedGrade += ($gradeRecord->nilai * $bobot->bobot);
                $totalWeight += $bobot->bobot;
            }
        }

        return $totalWeight > 0 ? ($totalWeightedGrade / $totalWeight) : null;
    }

    /**
     * KALKULASI STATISTIK GLOBAL UNTUK PRODI
     */
    private function calculateGlobalStatistik($programId)
    {
        // Ambil semua pemetaan CPMK-CPL untuk prodi ini
        $mappings = CPMKCPL::where('program_id', $programId)->get();

        foreach ($mappings as $mapping) {
            // Ambil semua mahasiswa di prodi ini
            $students = Mahasiswa::where('prodi', $programId)->get();

            $totalCpmkScore = 0;
            $studentCount = 0;

            foreach ($students as $student) {
                $cpmkScore = $this->calculateStudentCpmkScore($student->nim, $mapping->id_cpmk);
                if ($cpmkScore !== null) {
                    $totalCpmkScore += $cpmkScore;
                    $studentCount++;
                }
            }

            if ($studentCount > 0) {
                $averageCpmk = $totalCpmkScore / $studentCount;

                // Update atau buat entri statistik
                Statistik::updateOrCreate(
                    [
                        'id_cpmk' => $mapping->id_cpmk,
                        'id_cpl' => $mapping->id_cpl,
                        'program_id' => $programId,
                    ],
                    [
                        'rata_rata_cpmk' => round($averageCpmk, 2),
                        'rata_rata_cpl' => round($averageCpmk, 2), // disamakan untuk kemudahan
                    ]
                );
            }
        }
    }

    public function getStudentGradesDetail($nim)
    {
        $grades = NilaiAssesment::with('assesment.matkuls')
            ->where('nim', $nim)
            ->get();
            
        return response()->json($grades);
    }

    /**
     * Toggle is_active status sebuah Assessment
     */
    public function toggleAssesmentActive(Request $request, $id)
    {
        $assesment = Assesment::findOrFail($id);
        $assesment->update(['is_active' => !$assesment->is_active]);
        return response()->json([
            'success'   => true,
            'is_active' => (bool) $assesment->fresh()->is_active,
            'message'   => 'Status assessment berhasil diubah.'
        ]);
    }

    /**
     * Simpan rumus nilai akhir kustom per mata kuliah
     */
    public function saveRumus(Request $request, $idMatkul)
    {
        $request->validate(['rumus' => 'required|string|max:500']);
        Setting::setByKey('rumus_nilai_akhir_matkul_' . $idMatkul, trim($request->rumus));
        return response()->json(['success' => true, 'message' => 'Rumus berhasil disimpan.']);
    }

    /**
     * Hapus rumus kustom (kembali ke rata-rata)
     */
    public function deleteRumus($idMatkul)
    {
        Setting::where('key', 'rumus_nilai_akhir_matkul_' . $idMatkul)->delete();
        return response()->json(['success' => true, 'message' => 'Rumus dihapus, kembali ke rata-rata.']);
    }

    /**
     * Hitung dan kembalikan capaian CPMK individu seorang mahasiswa di suatu mata kuliah.
     * Hanya menampilkan CPMK yang benar-benar punya Sub-CPMK di matkul ini.
     */
    public function getCpmkScores($nim, $idMatkul)
    {
        // HANYA cari CPMK yang punya Sub-CPMK di matkul ini (by id_matkul)
        // Jangan pakai fallback ke CPMK.id_cpmk atau MKCPMK karena bisa menyebabkan
        // CPMK dari matkul lain ikut terhitung
        $cpmkIds = SubCPMK::where('id_matkul', $idMatkul)
            ->pluck('id_cpmk')
            ->filter()
            ->unique()
            ->toArray();

        // Jika tidak ada Sub-CPMK dikonfigurasi untuk matkul ini → kosong
        if (empty($cpmkIds)) {
            return response()->json(['nim' => $nim, 'cpmk_scores' => []]);
        }

        $cpmks   = CPMK::whereIn('id', $cpmkIds)->get();
        $results = [];

        foreach ($cpmks as $cpmk) {
            // Pass idMatkul agar hanya Sub-CPMK di matkul ini yang dihitung
            $score = $this->calculateStudentCpmkScore($nim, $cpmk->id, $idMatkul);
            if ($score !== null) {
                $results[] = [
                    'kode_cpmk'  => $cpmk->kode_cpmk,
                    'deskripsi'  => $cpmk->deskripsi,
                    'nilai_cpmk' => round($score, 2),
                ];
            }
        }

        return response()->json(['nim' => $nim, 'cpmk_scores' => $results]);
    }

    /**
     * Export data template nilai ke JSON untuk diunduh sebagai Excel di frontend
     */
    public function exportTemplate(Request $request)
    {
        $idMatkul    = $request->id_matkul;
        $programId   = $request->program_id;
        $tahunAjaran = $request->tahun_ajaran ?: Setting::getByKey('aktif_tahun_ajaran', date('Y').'/'.(date('Y')+1));

        $assesmentQuery = Assesment::where('id_matkul', $idMatkul)->where('is_active', true);
        if ($tahunAjaran) {
            $hasTa = (clone $assesmentQuery)->where('tahun_akademik', $tahunAjaran)->exists();
            if ($hasTa) {
                $assesmentQuery->where('tahun_akademik', $tahunAjaran);
            }
        }
        $assesments = $assesmentQuery->get();
        $students   = Mahasiswa::where('prodi', $programId)->get();

        $headers = array_merge(['NIM', 'Nama'], $assesments->pluck('nama_assesment')->toArray());
        $rows    = [];
        foreach ($students as $mhs) {
            $row = [$mhs->nim, $mhs->nama];
            foreach ($assesments as $as) {
                $grade = NilaiAssesment::where('nim', $mhs->nim)->where('id_assesment', $as->id)->first();
                $row[] = $grade ? $grade->nilai : '';
            }
            $rows[] = $row;
        }

        return response()->json(['headers' => $headers, 'rows' => $rows]);
    }

    /**
     * AJAX Endpoint untuk menghitung ulang (recalculate) portofolio CPL & CPMK
     */
    public function recalculate(Request $request)
    {
        $nim         = $request->input('nim');
        $programId   = $request->input('program_id');
        $tahunAjaran = $request->input('tahun_ajaran', Setting::getByKey('aktif_tahun_ajaran', date('Y').'/'.(date('Y')+1)));

        if ($nim) {
            $student = Mahasiswa::where('nim', $nim)->first();
            if (!$student) {
                return response()->json(['success' => false, 'message' => 'Mahasiswa tidak ditemukan.'], 404);
            }
            $prodi = $student->prodi ?? $programId;
            $this->calculateObeForStudent($nim, $prodi, $tahunAjaran);
            return response()->json([
                'success' => true,
                'message' => "Portofolio CPL & CPMK untuk {$student->nama} ({$nim}) berhasil diperbarui!"
            ]);
        }

        if ($programId) {
            $students = Mahasiswa::where('prodi', $programId)->get();
            foreach ($students as $student) {
                $this->calculateObeForStudent($student->nim, $programId, $tahunAjaran);
            }
            return response()->json([
                'success' => true,
                'message' => "Portofolio CPL & CPMK untuk " . count($students) . " mahasiswa berhasil diperbarui!"
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Parameter program_id atau nim diperlukan.'], 400);
    }
}
