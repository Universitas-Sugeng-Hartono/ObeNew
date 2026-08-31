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
use App\Models\CPMKCPL;
use App\Models\CPL;
use App\Models\Hasil;
use App\Models\Statistik;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DB;

class NilaiAssesmentController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');

        \Log::info('NilaiAssesmentController@index debug:', [
            'userRole' => $userRole,
            'dosenNip' => $dosenNip,
            'hasToken' => !empty($token),
        ]);

        $query = Mahasiswa::with('prodis');
        $programs = Prodi::all();

        if ($userRole == 5) {
            $studentNims = [];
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
                                    $studentNims = array_merge($studentNims, $nims);
                                    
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
                    if (empty($studentNims)) {
                        $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                        $semesterSetting    = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                        $response = Http::withToken($token)->acceptJson()
                            ->get('http://127.0.0.1:8081/api/lecturer-students', [
                                'tahun_ajaran' => $tahunAjaranSetting,
                                'semester'     => $semesterSetting,
                            ]);
                        if ($response->successful()) {
                            $siakadStudents = $response->json('data') ?? [];
                            foreach ($siakadStudents as $s) {
                                if (isset($s['nim'])) {
                                    Mahasiswa::updateOrCreate(
                                        ['nim' => $s['nim']],
                                        [
                                            'nama' => $s['name'],
                                            'angkatan' => $s['angkatan'] ?? date('Y'),
                                            'prodi' => $s['id_prodi']
                                        ]
                                    );
                                }
                            }
                            $studentNims = array_column($siakadStudents, 'nim');
                        }
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mahasiswa dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            // Fallback to local DB if API empty/offline
            if (empty($studentNims)) {
                \Log::info('lecturer-students empty, trying fallback to local DB');
                $taughtMatkuls = [];
                if ($dosenNip) {
                    $normalizedNip = ltrim($dosenNip, '0');
                    $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                    if ($dosen) {
                        $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                    }
                }
                
                if (!empty($taughtMatkuls)) {
                    $localNims = \App\Models\Nilai::whereIn('kode_mk', $taughtMatkuls)->pluck('nim')->toArray();
                    $localAssesmentNims = NilaiAssesment::whereIn('id_assesment', function($q) use ($taughtMatkuls) {
                        $q->select('id')->from('assesment')->whereIn('id_matkul', function($q2) use ($taughtMatkuls) {
                            $q2->select('id')->from('matakuliah')->whereIn('kode_mk', $taughtMatkuls);
                        });
                    })->pluck('nim')->toArray();
                    $studentNims = array_unique(array_merge($localNims, $localAssesmentNims));
                    \Log::info('Fallback local student count:', ['count' => count($studentNims)]);
                }
            }

            \Log::info('Final studentNims count:', ['count' => count($studentNims)]);

            if (!empty($studentNims)) {
                // Get taught courses to populate the programs dropdown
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
                    } catch (\Exception $e) {}
                }
                if (empty($taughtMatkuls) && $dosenNip) {
                    $normalizedNip = ltrim($dosenNip, '0');
                    $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                    if ($dosen) {
                        $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                    }
                }
                if (!empty($taughtMatkuls)) {
                    $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
                    $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
                } else {
                    $programs = Prodi::all();
                }

                $query->whereIn('nim', $studentNims);
            } else {
                $programs = collect();
                $query->whereRaw('1 = 0'); // empty
            }
        }
        \Log::info('NilaiAssesmentController@index query info:', [
            'sql' => $query->toSql(),
            'bindings' => $query->getBindings(),
            'total_matching_students' => $query->count()
        ]);

        $data = $query->paginate(20);
        
        return view('dosen.nilai_assesment.index', compact('data', 'programs'));
    }    public function create(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $userName = session('siakad_user_name');

        $programs = Prodi::all();
        $selectedProgram = $request->program_id;
        $selectedMatkul = $request->id_matkul;
        $selectedKelas = $request->kelas;
        $tahunAjaran = $request->tahun_ajaran ?? \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));

        $matkuls = [];
        $assesments = [];
        $students = [];
        $existingGrades = [];
        $classes = [];
        $academicYears = [];

        // Fetch academic years list from SIAKAD API
        if ($token) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->get('http://127.0.0.1:8081/api/get-tahun-akademik');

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
            
            // Filter programs based on prodis of taught courses
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
        }

        if ($selectedProgram) {
            $matkulsQuery = Matkul::where('id_prodi', $selectedProgram);
            if ($userRole == 5) {
                $matkulsQuery->whereIn('kode_mk', $taughtMatkuls);
            }
            $matkuls = $matkulsQuery->get();
        }

        if ($selectedMatkul) {
            $assesments = Assesment::where('id_matkul', $selectedMatkul)->get();
        }

        if ($selectedProgram && $selectedMatkul && !$assesments->isEmpty()) {
            $matkul = Matkul::find($selectedMatkul);
            if ($matkul) {
                // Fetch students enrolled in this course from Siakad API
                $siakadStudents = [];
                if ($token) {
                    try {
                        $response = Http::withToken($token)
                            ->acceptJson()
                            ->get('http://127.0.0.1:8081/api/course-students', [
                                'lesson_code' => $matkul->kode_mk
                            ]);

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
                    
                    // Extract unique classes
                    $classes = array_values(array_unique(array_filter(array_column($siakadStudents, 'kelas'))));
                    
                    // If a specific class is selected, filter by it
                    if ($selectedKelas) {
                        $filteredNims = [];
                        foreach ($siakadStudents as $s) {
                            if ($s['kelas'] === $selectedKelas) {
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

            // Get all existing grades for these assessments
            $existingGrades = NilaiAssesment::whereIn('id_assesment', $assesments->pluck('id'))
                ->get()
                ->groupBy('nim')
                ->map(function ($grades) {
                    return $grades->pluck('nilai', 'id_assesment')->toArray();
                })
                ->toArray();
        }

        return view('dosen.nilai_assesment.create', compact(
            'programs',
            'matkuls',
            'assesments',
            'students',
            'existingGrades',
            'selectedProgram',
            'selectedMatkul',
            'selectedKelas',
            'classes',
            'tahunAjaran',
            'academicYears'
        ));
    }
    public function store(Request $request)
    {
        $request->validate([
            'program_id' => 'required',
            'id_matkul' => 'required',
            'tahun_ajaran' => 'required',
            'nilai' => 'required|array',
        ]);

        $programId = $request->program_id;
        $tahunAjaran = $request->tahun_ajaran;

        DB::beginTransaction();
        try {
            // Loop through students
            foreach ($request->nilai as $nim => $grades) {
                // Loop through assessments
                foreach ($grades as $idAssesment => $nilai) {
                    if ($nilai !== null && $nilai !== '') {
                        NilaiAssesment::updateOrCreate(
                            [
                                'nim' => $nim,
                                'id_assesment' => $idAssesment,
                            ],
                            [
                                'nilai' => $nilai,
                                'tahun_ajaran' => $tahunAjaran,
                                'program_id' => $programId,
                            ]
                        );
                    }
                }

                // Hitung Ulang OBE untuk Mahasiswa ini setelah semua nilai assessment diinput
                $this->calculateObeForStudent($nim, $programId, $tahunAjaran);

                // Hitung Nilai Akhir Kuliah secara otomatis jika diatur ke 'obe'
                if (\App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe') {
                    $matkul = Matkul::find($request->id_matkul);
                    if ($matkul) {
                        $nilaiSum   = 0;
                        $nilaiCount = 0;

                        // Ambil semua assessments untuk matkul ini
                        $courseAssesments = Assesment::where('id_matkul', $matkul->id)->get();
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
                        }
                    }
                }
            }

            // Hitung Ulang Statistik Global CPMK-CPL untuk Prodi ini
            $this->calculateGlobalStatistik($programId);

            DB::commit();
            return redirect()->route('nilai_assesment.index')->with('success', 'Nilai assessment berhasil disimpan dan kalkulasi OBE selesai.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Gagal menyimpan nilai assessment:', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Gagal menyimpan nilai: ' . $e->getMessage());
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

        DB::beginTransaction();
        try {
            $nilai->delete();
            $this->calculateObeForStudent($nim, $programId, $tahunAjaran);
            $this->calculateGlobalStatistik($programId);

            // Recalculate and update the final grade in Nilai table as well!
            if ($idMatkul && \App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe') {
                $matkul = Matkul::find($idMatkul);
                if ($matkul) {
                    $nilaiSum   = 0;
                    $nilaiCount = 0;
                    $courseAssesments = Assesment::where('id_matkul', $matkul->id)->get();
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
    private function calculateObeForStudent($nim, $programId, $tahunAjaran)
    {
        // Cari semua CPL untuk prodi ini
        $cpls = CPL::where('program_id', $programId)->get();

        foreach ($cpls as $cpl) {
            // Cari pemetaan CPMK - CPL
            $mappings = CPMKCPL::where('id_cpl', $cpl->id)->get();

            $totalWeightedCpmk = 0;
            $totalCpmkWeight = 0;

            foreach ($mappings as $mapping) {
                // Hitung nilai CPMK mahasiswa
                $cpmkScore = $this->calculateStudentCpmkScore($nim, $mapping->id_cpmk);

                if ($cpmkScore !== null) {
                    $weight = $mapping->bobot ?? 1.0;
                    $totalWeightedCpmk += ($cpmkScore * $weight);
                    $totalCpmkWeight += $weight;
                }
            }

            // Jika ada CPMK yang dinilai, hitung CPL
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
            }
        }
    }

    /**
     * HITUNG NILAI CPMK SEORANG MAHASISWA
     */
    private function calculateStudentCpmkScore($nim, $idCpmk)
    {
        // Cari semua Sub-CPMK untuk CPMK ini
        $subCpmks = SubCPMK::where('id_cpmk', $idCpmk)->get();
        if ($subCpmks->isEmpty()) {
            return null;
        }

        $totalSubCpmkScore = 0;
        $countSubCpmkWithScore = 0;

        foreach ($subCpmks as $subCpmk) {
            // Hitung nilai Sub-CPMK mahasiswa berdasarkan Assessment
            $subCpmkScore = $this->calculateStudentSubCpmkScore($nim, $subCpmk->id);
            if ($subCpmkScore !== null) {
                $totalSubCpmkScore += $subCpmkScore;
                $countSubCpmkWithScore++;
            }
        }

        return $countSubCpmkWithScore > 0 ? ($totalSubCpmkScore / $countSubCpmkWithScore) : null;
    }

    /**
     * HITUNG NILAI SUB-CPMK SEORANG MAHASISWA BERDASARKAN ASSESSMENT
     */
    private function calculateStudentSubCpmkScore($nim, $idSubCpmk)
    {
        // Cari semua pemetaan Assessment ke Sub-CPMK ini
        $bobots = BobotAssesment::where('id_sub_cpmk', $idSubCpmk)->get();
        if ($bobots->isEmpty()) {
            return null;
        }

        $totalWeightedGrade = 0;
        $totalWeight = 0;

        foreach ($bobots as $bobot) {
            // Cari nilai mahasiswa untuk assessment ini
            $gradeRecord = NilaiAssesment::where('nim', $nim)
                ->where('id_assesment', $bobot->id_assesment)
                ->first();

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
}
