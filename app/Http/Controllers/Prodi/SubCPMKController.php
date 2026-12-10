<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;

use App\Models\SubCPMK;
use App\Models\Prodi;
use App\Models\CPMK;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;

class SubCPMKController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        // Tahun Akademik & Semester Selection
        $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $dbYears = SubCPMK::whereNotNull('tahun_akademik')->pluck('tahun_akademik')->unique()->toArray();
        $defaultYears = ['2023/2024', '2024/2025', '2025/2026', '2026/2027', $currentTa];
        $tahunAkademikList = array_values(array_unique(array_merge($defaultYears, $dbYears)));
        sort($tahunAkademikList);

        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', '');

        $query = SubCPMK::with(['cpmks', 'matkuls', 'prodis', 'kurikulums']);

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            if ($request->filled('program_id') && in_array($request->program_id, $dekanProdiIds)) {
                $query->where('program_id', $request->program_id);
            } else {
                $query->whereIn('program_id', $dekanProdiIds);
            }
        } elseif ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes();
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
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            if ($request->filled('program_id')) {
                $query->where('program_id', $request->program_id);
            }
        }

        // Filter Tahun Akademik with fallback
        $hasYearData = (clone $query)->where('tahun_akademik', $selectedTahun)->exists();
        if ($hasYearData) {
            $query->where('tahun_akademik', $selectedTahun);
        }

        // Filter Semester
        if ($selectedSemester !== '') {
            $query->where(function ($q) use ($selectedSemester) {
                $q->where('semester', $selectedSemester)
                  ->orWhereNull('semester');
            });
        }

        $auditData = (clone $query)->get();
        $data = $query->paginate(20);
        $data->appends($request->all());

        return view('prodi.subcpmk.index', compact(
            'data', 'programs', 'auditData', 'tahunAkademikList', 'selectedTahun', 'selectedSemester'
        ));
    }

    public function create()
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
        } else if ($userRole == 5) {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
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
            }
            if ($programs->isEmpty()) {
                $programs = Prodi::all();
            }
        } else {
            $programs = Prodi::all();
        }

        return view('prodi.subcpmk.create', compact('programs'));
    }

    public function store(Request $request)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($request->tahun_akademik, $request->semester);
            if (!empty($taughtMatkuls)) {
                $targetMatkul = null;
                if ($request->filled('id_matkul')) {
                    $targetMatkul = Matkul::find($request->id_matkul);
                    if (!$targetMatkul) {
                        $km = \App\Models\KurikulumMatkul::find($request->id_matkul);
                        if ($km) {
                            $targetMatkul = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                        }
                    }
                }

                if ($targetMatkul) {
                    if (!in_array($targetMatkul->kode_mk, $taughtMatkuls)) {
                        abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                    }
                } else {
                    $cpmk = CPMK::with('matkuls')->findOrFail($request->id_cpmk);
                    $cpmkMatkulCodes = $cpmk->matkuls->pluck('kode_mk')->filter()->toArray();
                    if (empty($cpmkMatkulCodes) && $cpmk->id_cpmk) {
                        $directMk = Matkul::find($cpmk->id_cpmk);
                        if (!$directMk) {
                            $km = \App\Models\KurikulumMatkul::find($cpmk->id_cpmk);
                            if ($km) $directMk = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                        }
                        if ($directMk) {
                            $cpmkMatkulCodes[] = $directMk->kode_mk;
                        }
                    }
                    if (!empty($cpmkMatkulCodes) && empty(array_intersect($cpmkMatkulCodes, $taughtMatkuls))) {
                        abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                    }
                }
            }
        }

        $payload = $request->all();
        if (empty($payload['tahun_akademik'])) {
            $payload['tahun_akademik'] = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        }
        if (empty($payload['semester'])) {
            $payload['semester'] = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
        }

        $cpmk = CPMK::find($request->id_cpmk);
        if ($cpmk && $cpmk->id_kurikulum) {
            $payload['id_kurikulum'] = $cpmk->id_kurikulum;
        } elseif ($request->filled('id_kurikulum')) {
            $payload['id_kurikulum'] = $request->id_kurikulum;
        }

        // Auto-normalize bobot Sub-CPMK
        if (isset($payload['bobot']) && $payload['bobot'] !== '' && $payload['bobot'] !== null) {
            $rawB = (float)str_replace(',', '.', $payload['bobot']);
            if ($rawB > 1 && $rawB <= 100) {
                $rawB = round($rawB / 100, 4);
            }
            $payload['bobot'] = $rawB;
        } else {
            $existingCount  = SubCPMK::where('id_cpmk', $request->id_cpmk)->count();
            $defaultPattern = [0.20, 0.25, 0.25, 0.30];
            $payload['bobot'] = $defaultPattern[$existingCount] ?? 0.25;
        }

        SubCPMK::create($payload);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Sub CPMK berhasil ditambahkan.']);
        }
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $subcpmk = SubCPMK::findOrFail($id);
        
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $subcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($request->tahun_akademik, $request->semester);
            if (!empty($taughtMatkuls)) {
                $targetMatkul = null;
                if ($subcpmk->id_matkul) {
                    $targetMatkul = Matkul::find($subcpmk->id_matkul);
                    if (!$targetMatkul) {
                        $km = \App\Models\KurikulumMatkul::find($subcpmk->id_matkul);
                        if ($km) {
                            $targetMatkul = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                        }
                    }
                }
                if ($targetMatkul) {
                    if (!in_array($targetMatkul->kode_mk, $taughtMatkuls)) {
                        abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                    }
                } else {
                    $cpmk = CPMK::with('matkuls')->find($subcpmk->id_cpmk);
                    if ($cpmk) {
                        $cpmkMatkulCodes = $cpmk->matkuls->pluck('kode_mk')->filter()->toArray();
                        if (empty($cpmkMatkulCodes) && $cpmk->id_cpmk) {
                            $directMk = Matkul::find($cpmk->id_cpmk);
                            if (!$directMk) {
                                $km = \App\Models\KurikulumMatkul::find($cpmk->id_cpmk);
                                if ($km) $directMk = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                            }
                            if ($directMk) $cpmkMatkulCodes[] = $directMk->kode_mk;
                        }
                        if (!empty($cpmkMatkulCodes) && empty(array_intersect($cpmkMatkulCodes, $taughtMatkuls))) {
                            abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                        }
                    }
                }
            }
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else if ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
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
            }
            if ($programs->isEmpty()) {
                $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            }
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }

        $cpmks = CPMK::all();
        $matkuls = Matkul::all();

        return view('prodi.subcpmk.edit', compact('subcpmk', 'programs', 'cpmks', 'matkuls'));
    }

    public function update(Request $request, $id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $subcpmk = SubCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $subcpmk->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data prodi ini.');
        }

        $request->validate([
            'kode_sub_cpmk' => 'required',
            'deskripsi' => 'required',
            'id_cpmk' => 'required',
            'program_id' => 'required',
        ]);

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($request->tahun_akademik, $request->semester);
            if (!empty($taughtMatkuls)) {
                $targetMatkul = null;
                $mkId = $request->filled('id_matkul') ? $request->id_matkul : $subcpmk->id_matkul;
                if ($mkId) {
                    $targetMatkul = Matkul::find($mkId);
                    if (!$targetMatkul) {
                        $km = \App\Models\KurikulumMatkul::find($mkId);
                        if ($km) {
                            $targetMatkul = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                        }
                    }
                }

                if ($targetMatkul) {
                    if (!in_array($targetMatkul->kode_mk, $taughtMatkuls)) {
                        abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                    }
                } else {
                    $cpmk = CPMK::with('matkuls')->find($request->id_cpmk ?: $subcpmk->id_cpmk);
                    if ($cpmk) {
                        $cpmkMatkulCodes = $cpmk->matkuls->pluck('kode_mk')->filter()->toArray();
                        if (empty($cpmkMatkulCodes) && $cpmk->id_cpmk) {
                            $directMk = Matkul::find($cpmk->id_cpmk);
                            if (!$directMk) {
                                $km = \App\Models\KurikulumMatkul::find($cpmk->id_cpmk);
                                if ($km) $directMk = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                            }
                            if ($directMk) $cpmkMatkulCodes[] = $directMk->kode_mk;
                        }
                        if (!empty($cpmkMatkulCodes) && empty(array_intersect($cpmkMatkulCodes, $taughtMatkuls))) {
                            abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                        }
                    }
                }
            }
        }

        $payload = $request->all();
        $cpmk = CPMK::find($request->id_cpmk);
        if ($cpmk && $cpmk->id_kurikulum) {
            $payload['id_kurikulum'] = $cpmk->id_kurikulum;
        } elseif ($request->filled('id_kurikulum')) {
            $payload['id_kurikulum'] = $request->id_kurikulum;
        }

        // Auto-normalize bobot Sub-CPMK
        if (isset($payload['bobot']) && $payload['bobot'] !== '' && $payload['bobot'] !== null) {
            $rawB = (float)str_replace(',', '.', $payload['bobot']);
            if ($rawB > 1 && $rawB <= 100) {
                $rawB = round($rawB / 100, 4);
            }
            $payload['bobot'] = $rawB;
        }

        $subcpmk->update($payload);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Sub CPMK berhasil diperbarui.']);
        }
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $subcpmk = SubCPMK::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            if ($subcpmk->program_id && $subcpmk->program_id != $prodiId) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.'], 403);
                }
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
            }
        }

        if ($userRole == 5) {
            $taughtMatkuls = Matkul::getTaughtMatkulCodes($request->tahun_akademik, $request->semester);
            if (!empty($taughtMatkuls)) {
                $targetMatkul = null;
                if ($subcpmk->id_matkul) {
                    $targetMatkul = Matkul::find($subcpmk->id_matkul);
                    if (!$targetMatkul) {
                        $km = \App\Models\KurikulumMatkul::find($subcpmk->id_matkul);
                        if ($km) {
                            $targetMatkul = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                        }
                    }
                }

                if ($targetMatkul) {
                    if (!in_array($targetMatkul->kode_mk, $taughtMatkuls)) {
                        if (request()->ajax() || request()->wantsJson()) {
                            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mata kuliah ini.'], 403);
                        }
                        abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                    }
                } else {
                    $cpmk = CPMK::with('matkuls')->find($subcpmk->id_cpmk);
                    if ($cpmk) {
                        $cpmkMatkulCodes = $cpmk->matkuls->pluck('kode_mk')->filter()->toArray();
                        if (empty($cpmkMatkulCodes) && $cpmk->id_cpmk) {
                            $directMk = Matkul::find($cpmk->id_cpmk);
                            if (!$directMk) {
                                $km = \App\Models\KurikulumMatkul::find($cpmk->id_cpmk);
                                if ($km) $directMk = Matkul::find($km->id_matkul) ?: Matkul::where('kode_mk', $km->kode_mk)->first();
                            }
                            if ($directMk) $cpmkMatkulCodes[] = $directMk->kode_mk;
                        }
                        if (!empty($cpmkMatkulCodes) && empty(array_intersect($cpmkMatkulCodes, $taughtMatkuls))) {
                            if (request()->ajax() || request()->wantsJson()) {
                                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mata kuliah ini.'], 403);
                            }
                            abort(403, 'Anda tidak memiliki hak akses untuk mata kuliah ini.');
                        }
                    }
                }
            }
        }

        $subcpmk->delete();
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Sub CPMK berhasil dihapus!']);
        }
        return redirect()->route('subcpmk.index')->with('success', 'Sub CPMK berhasil dihapus.');
    }

    public function copySubCpmk(Request $request)
    {
        $programId = $request->input('program_id');
        $fromYear  = $request->input('from_tahun_akademik');
        $toYear    = $request->input('to_tahun_akademik');

        if (!$fromYear || !$toYear) {
            return redirect()->back()->with('error', 'Parameter salin Sub-CPMK tidak lengkap.');
        }

        if ($fromYear === $toYear) {
            return redirect()->back()->with('error', 'Tahun akademik sumber dan tujuan tidak boleh sama.');
        }

        $query = SubCPMK::where(function ($q) use ($fromYear) {
            $q->where('tahun_akademik', $fromYear)
              ->orWhereNull('tahun_akademik');
        });

        if ($programId) {
            $query->where('program_id', $programId);
        }

        $sourceData = $query->get();

        if ($sourceData->isEmpty()) {
            return redirect()->back()->with('error', "Tidak ada data Sub-CPMK pada Tahun Akademik {$fromYear} untuk disalin.");
        }

        $copiedCount = 0;
        foreach ($sourceData as $src) {
            SubCPMK::firstOrCreate(
                [
                    'kode_sub_cpmk' => $src->kode_sub_cpmk,
                    'id_cpmk'       => $src->id_cpmk,
                    'id_matkul'     => $src->id_matkul,
                    'tahun_akademik' => $toYear,
                ],
                [
                    'deskripsi'  => $src->deskripsi,
                    'semester'   => $src->semester,
                    'program_id' => $src->program_id,
                ]
            );
            $copiedCount++;
        }

        return redirect()->route('subcpmk.index', [
            'program_id' => $programId,
            'tahun_akademik' => $toYear
        ])->with('success', "Berhasil menyalin {$copiedCount} Sub-CPMK dari Tahun {$fromYear} ke Tahun {$toYear}.");
    }

    public function getByCPMK($id_cpmk)
    {
        $subcpmk = SubCPMK::where('id_cpmk', $id_cpmk)->get();
        return response()->json($subcpmk);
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
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->acceptJson()
                    ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
                        'tahun_ajaran' => $tahunAjaranSetting,
                        'semester' => $semesterSetting
                    ]);

                if ($response->successful()) {
                    $siakadCourses = $response->json('data') ?? [];
                    \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                    $taughtMatkuls = array_column($siakadCourses, 'code');
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil mata kuliah dosen: ' . $e->getMessage());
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
