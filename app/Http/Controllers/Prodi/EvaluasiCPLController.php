<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\{CPL, CPMK, SubCPMK, Hasil, Mahasiswa, Matkul, Prodi, Dosen, Assesment, NilaiAssesment, Setting, MKCPMK, CPMKCPL};
use Illuminate\Http\Request;
use DB;

class EvaluasiCPLController extends Controller
{
    public function index(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $prodiId  = session('siakad_user_prodi_id');

        if ($userRole === 5) {
            return redirect('/home')->with('error', 'Halaman Evaluasi CPL hanya dapat diakses oleh Kaprodi / Admin Prodi.');
        }

        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
            if (!in_array($selectedProdi, $dekanProdiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
        }

        $skalaMode = $request->get('skala_mode', '4'); // '4' for GPA scale 0.00-4.00, '100' for 0-100

        // Additional Dashboard Filters
        $selectedTahunAkademik = $request->get('tahun_akademik', 'all');
        $selectedSemester      = $request->get('semester_type', 'all'); // 'all', 'Ganjil', 'Genap'
        $selectedAngkatan      = $request->get('angkatan', 'all');
        $selectedCplId         = $request->get('id_cpl', 'all');
        $selectedMkId          = $request->get('id_matkul', 'all');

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

        // Active Tab Persistence Logic
        $activeTab = $request->get('active_tab');
        if (!$activeTab) {
            if ($request->has('id_cpl')) {
                $activeTab = 'analisis-cpl';
            } elseif ($request->has('nim')) {
                $activeTab = 'analisis-mhs';
            } elseif ($request->has('id_matkul')) {
                $activeTab = 'analisis-mk';
            } elseif ($request->has('nip_dosen')) {
                $activeTab = 'analisis-dosen';
            } else {
                $activeTab = 'tahunan';
            }
        }

        $cplQuery = CPL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cplQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $cpls = $cplQuery->get();

        $matkulsQuery = Matkul::where('id_prodi', $selectedProdi);
        
        // Filter Mata Kuliah berdasarkan jenis semester jika kolom semester ada di tabel matakuliah
        if (\Illuminate\Support\Facades\Schema::hasColumn('matakuliah', 'semester')) {
            if ($selectedSemester === 'Ganjil') {
                // Matkul semester ganjil (1, 3, 5, 7, Ganjil)
                $matkulsQuery->where(function($q) {
                    $q->whereIn('semester', [1, 3, 5, 7, '1', '3', '5', '7', 'Ganjil', 'ganjil'])
                      ->orWhereNull('semester');
                });
            } elseif ($selectedSemester === 'Genap') {
                // Matkul semester genap (2, 4, 6, 8, Genap)
                $matkulsQuery->where(function($q) {
                    $q->whereIn('semester', [2, 4, 6, 8, '2', '4', '6', '8', 'Genap', 'genap'])
                      ->orWhereNull('semester');
                });
            }
        }

        $matkuls = $matkulsQuery->get();
        
        $mhsQuery = Mahasiswa::where('prodi', $selectedProdi);
        if ($selectedAngkatan !== 'all') {
            $mhsQuery->where('angkatan', $selectedAngkatan);
        }
        $students = $mhsQuery->get();
        $dosens = Dosen::all();

        // Pilihan Tahun Akademik secara dinamis dari Settings & DB
        $currentTa = Setting::getByKey('aktif_tahun_ajaran', '2025/2026');
        $tahunAkademikList = ['2023/2024', '2024/2025', '2025/2026'];
        if (!in_array($currentTa, $tahunAkademikList)) {
            $tahunAkademikList[] = $currentTa;
        }

        // 1. Evaluasi CPL Tahunan (Dinamis dari Data Riil Mahasiswa & Hasil)
        $dbYears = Mahasiswa::where('prodi', $selectedProdi)
            ->whereNotNull('angkatan')
            ->pluck('angkatan')
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        $years = !empty($dbYears) ? $dbYears : [2022, 2023, 2024, 2025, 2026];

        $tahunanMatrix = [];
        $tahunanAvgPerCpl = [];

        foreach ($cpls as $cpl) {
            $sumCpl = 0;
            $countCpl = 0;

            // Ambil ID CPMK dan MK terkait CPL ini
            $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $cpl->id)->pluck('id_cpmk');
            $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk');
            $assIds = Assesment::whereIn('id_matkul', $mkIdsFromCpmk)->pluck('id');

            foreach ($years as $yr) {
                $nims = Mahasiswa::where('prodi', $selectedProdi)
                    ->where('angkatan', $yr)
                    ->pluck('nim');

                $avgScore = Hasil::whereIn('nim', $nims)
                    ->where('id_cpl', $cpl->id)
                    ->avg('nilai_cpl');

                if ($avgScore === null && $nims->isNotEmpty() && $assIds->isNotEmpty()) {
                    $avgScore = NilaiAssesment::whereIn('id_assesment', $assIds)
                        ->whereIn('nim', $nims)
                        ->whereNotNull('nilai')
                        ->avg('nilai');
                }

                if ($avgScore !== null) {
                    $val100 = (float)$avgScore;
                    $tahunanMatrix[$cpl->id][$yr] = round($val100, 2);
                    $sumCpl += $val100;
                    $countCpl++;
                } else {
                    $tahunanMatrix[$cpl->id][$yr] = null;
                }
            }

            $tahunanAvgPerCpl[$cpl->id] = $countCpl > 0 ? round($sumCpl / $countCpl, 2) : null;
        }

        // 2. Evaluasi CPL Tiap Siklus
        if (count($years) >= 2) {
            $midYearIdx = (int)ceil(count($years) / 2);
            $siklus1Years = array_values(array_slice($years, 0, $midYearIdx));
            $siklus2Years = array_values(array_slice($years, $midYearIdx));
            if (empty($siklus2Years)) {
                $siklus2Years = $siklus1Years;
            }
        } else {
            $siklus1Years = !empty($years) ? $years : [2024, 2025];
            $siklus2Years = !empty($years) ? $years : [2025, 2026];
        }

        $siklusMatrix = [];
        foreach ($cpls as $cpl) {
            $scores1 = [];
            foreach ($siklus1Years as $y) {
                if (isset($tahunanMatrix[$cpl->id][$y]) && $tahunanMatrix[$cpl->id][$y] !== null) {
                    $scores1[] = $tahunanMatrix[$cpl->id][$y];
                }
            }
            $avg1 = !empty($scores1) ? (array_sum($scores1) / count($scores1)) : null;

            $scores2 = [];
            foreach ($siklus2Years as $y) {
                if (isset($tahunanMatrix[$cpl->id][$y]) && $tahunanMatrix[$cpl->id][$y] !== null) {
                    $scores2[] = $tahunanMatrix[$cpl->id][$y];
                }
            }
            $avg2 = !empty($scores2) ? (array_sum($scores2) / count($scores2)) : null;

            $evalVal = $avg2 ?? $avg1;
            if ($evalVal === null) {
                $status = '-';
                $statusLabel = 'Belum Ada Data';
                $badgeClass = 'badge-secondary';
            } elseif ($evalVal < 70) {
                $status = 'P';
                $statusLabel = 'P (Priority - Perbaikan)';
                $badgeClass = 'badge-danger';
            } elseif ($evalVal < 80) {
                $status = 'I';
                $statusLabel = 'I (Improvement - Peningkatan)';
                $badgeClass = 'badge-warning';
            } else {
                $status = 'M';
                $statusLabel = 'M (Maintained - Dipertahankan)';
                $badgeClass = 'badge-success';
            }

            $siklusMatrix[$cpl->id] = [
                'siklus1' => $avg1 !== null ? round($avg1, 2) : null,
                'siklus2' => $avg2 !== null ? round($avg2, 2) : null,
                'status'  => $status,
                'status_label' => $statusLabel,
                'badge_class' => $badgeClass,
            ];
        }

        // 2b. Evaluasi CPL tiap Siklus Semester (Ganjil vs Genap & Semester 1-8)
        $studentNims = $students->pluck('nim');
        $siklusSemesterMatrix = [];

        foreach ($cpls as $cpl) {
            $cpmkQuerySem = CPMKCPL::where('id_cpl', $cpl->id);
            if ($kurikulumObj) {
                $cpmkQuerySem->where(function($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM)
                      ->orWhereNull('id_kurikulum');
                });
            }
            $cpmkIdsSem = $cpmkQuerySem->pluck('id_cpmk');

            $semBreakdown = [];
            $ganjilScores = [];
            $genapScores  = [];

            for ($s = 1; $s <= 10; $s++) {
                $mksInSem = Matkul::where('id_prodi', $selectedProdi)
                    ->where('semester', $s)
                    ->pluck('id');

                $assIdsSem = Assesment::whereIn('id_matkul', $mksInSem)->pluck('id');
                $avgSem = NilaiAssesment::whereIn('id_assesment', $assIdsSem)
                    ->whereIn('nim', $studentNims)
                    ->whereNotNull('nilai')
                    ->avg('nilai');

                $valSem = $avgSem !== null ? round((float)$avgSem, 2) : null;
                $semBreakdown[$s] = $valSem;

                if ($valSem !== null) {
                    if ($s % 2 != 0) {
                        $ganjilScores[] = $valSem;
                    } else {
                        $genapScores[]  = $valSem;
                    }
                }
            }

            $avgGanjil = !empty($ganjilScores) ? round(array_sum($ganjilScores) / count($ganjilScores), 2) : null;
            $avgGenap  = !empty($genapScores)  ? round(array_sum($genapScores) / count($genapScores), 2)   : null;

            $getSemStatus = function($val) {
                if ($val === null) return ['status' => '-', 'label' => 'Belum Ada Data', 'badge' => 'badge-secondary'];
                if ($val < 70) return ['status' => 'P', 'label' => 'P (Priority - Perbaikan)', 'badge' => 'badge-danger'];
                if ($val < 80) return ['status' => 'I', 'label' => 'I (Improvement - Peningkatan)', 'badge' => 'badge-warning'];
                return ['status' => 'M', 'label' => 'M (Maintained - Dipertahankan)', 'badge' => 'badge-success'];
            };

            $siklusSemesterMatrix[$cpl->id] = [
                'ganjil'        => $avgGanjil,
                'genap'         => $avgGenap,
                'status_ganjil' => $getSemStatus($avgGanjil),
                'status_genap'  => $getSemStatus($avgGenap),
                'semesters'     => $semBreakdown,
            ];
        }

        // 3. Analisis Berdasarkan Mata Kuliah (Data Riil Sebaran Mahasiswa Per MK)
        $selectedMkId = $request->get('id_matkul', $matkuls->first()->id ?? null);
        $selectedMk = Matkul::find($selectedMkId);

        $mkDistribution = [];
        $studentNims = $students->pluck('nim');

        $totalRealKurang = 0;
        $totalRealSesuai = 0;
        $totalRealMelebihi = 0;
        $totalRealGradesCount = 0;

        foreach ($matkuls as $mk) {
            $assesmentIds = Assesment::where('id_matkul', $mk->id)->pluck('id');
            $mkGrades = NilaiAssesment::whereIn('id_assesment', $assesmentIds)
                ->whereIn('nim', $studentNims)
                ->whereNotNull('nilai')
                ->pluck('nilai');

            $totalMhsMk = count($mkGrades);
            if ($totalMhsMk > 0) {
                $sangatBaik = $mkGrades->filter(fn($v) => $v >= 80)->count();
                $baik       = $mkGrades->filter(fn($v) => $v >= 70 && $v < 80)->count();
                $cukup      = $mkGrades->filter(fn($v) => $v >= 60 && $v < 70)->count();
                $kurang     = $mkGrades->filter(fn($v) => $v < 60)->count();
                $avgScoreMk = round($mkGrades->avg(), 2);
                $hasData    = true;

                $pctDibawah  = round(($kurang / $totalMhsMk) * 100, 1);
                $pctSesuai   = round((($cukup + $baik) / $totalMhsMk) * 100, 1);
                $pctMelebihi = round(($sangatBaik / $totalMhsMk) * 100, 1);

                $totalRealKurang += $kurang;
                $totalRealSesuai += ($cukup + $baik);
                $totalRealMelebihi += $sangatBaik;
                $totalRealGradesCount += $totalMhsMk;
            } else {
                $hasData    = false;
                $sangatBaik = 0;
                $baik       = 0;
                $cukup      = 0;
                $kurang     = 0;
                $avgScoreMk = 0;
                $pctDibawah  = 0;
                $pctSesuai   = 0;
                $pctMelebihi = 0;
            }

            $mkDistribution[$mk->id] = [
                'kode_mk'          => $mk->kode_mk,
                'nama_mk'          => $mk->nama_mk,
                'has_data'         => $hasData,
                'total_mhs'        => $totalMhsMk,
                'avg_score'        => $avgScoreMk,
                'sangat_baik'      => $sangatBaik,
                'cukup'            => $cukup,
                'baik'             => $baik,
                'kurang'           => $kurang,
                'dibawah_standar'  => $pctDibawah,
                'sesuai_standar'   => $pctSesuai,
                'melebihi_standar' => $pctMelebihi,
            ];
        }

        if ($totalRealGradesCount > 0) {
            $overallSebaran = [
                round(($totalRealKurang / $totalRealGradesCount) * 100, 1),
                round(($totalRealSesuai / $totalRealGradesCount) * 100, 1),
                round(($totalRealMelebihi / $totalRealGradesCount) * 100, 1)
            ];
        } else {
            $overallSebaran = [0, 0, 0];
        }

        // 4. Analisis Berdasarkan CP Prodi - Peta Output by MK (TAB 4 - PILIH CPL)
        $selectedCplId = $request->get('id_cpl', $cpls->first()->id ?? null);
        $selectedCpl   = CPL::find($selectedCplId);

        $radarCpmkLabels = [];
        $radarCpmkData   = [];

        if ($selectedCpl) {
            $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $selectedCplId)->pluck('id_cpmk');
            $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk');
            $subMatkulIds  = SubCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->whereNotNull('id_matkul')->pluck('id_matkul');
            $targetMkIds   = $mkIdsFromCpmk->merge($subMatkulIds)->unique();

            $activeMatkuls = $matkuls->whereIn('id', $targetMkIds);

            foreach ($activeMatkuls as $mk) {
                $assIds = Assesment::where('id_matkul', $mk->id)->pluck('id');
                $realAvg = NilaiAssesment::whereIn('id_assesment', $assIds)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai');
                
                if ($realAvg !== null) {
                    $radarCpmkLabels[] = $mk->nama_mk;
                    $sc100 = (float)$realAvg;
                    $radarCpmkData[] = $skalaMode === '4' ? round($sc100 / 25, 2) : round($sc100, 1);
                }
            }
        }

        // 5. Analisis Berdasarkan Mahasiswa (TAB 5 - PILIH MAHASISWA)
        $selectedNim = $request->get('nim', $students->first()->nim ?? null);
        $selectedStudent = Mahasiswa::where('nim', $selectedNim)->first();
        if (!$selectedStudent && $students->isNotEmpty()) {
            $selectedStudent = $students->first();
            $selectedNim = $selectedStudent->nim;
        }

        $studentRadarLabels = [];
        $studentRadarData   = [];
        if ($selectedStudent) {
            foreach ($cpls as $index => $cpl) {
                $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);

                $hasHasil = Hasil::where('nim', $selectedNim)->where('id_cpl', $cpl->id)->first();
                if ($hasHasil && $hasHasil->nilai_cpl !== null) {
                    $val100 = (float)$hasHasil->nilai_cpl;
                } else {
                    $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $cpl->id)->pluck('id_cpmk');
                    $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk');
                    $assIds = Assesment::whereIn('id_matkul', $mkIdsFromCpmk)->pluck('id');
                    
                    $val100 = NilaiAssesment::whereIn('id_assesment', $assIds)
                        ->where('nim', $selectedNim)
                        ->whereNotNull('nilai')
                        ->avg('nilai');
                }

                if ($val100 !== null) {
                    $studentRadarLabels[] = $cplCode;
                    $studentRadarData[]   = $skalaMode === '4' ? round($val100 / 25, 2) : round($val100, 1);
                }
            }
        }

        // 6. Analisis Berdasarkan Dosen (TAB 6 - PILIH DOSEN)
        $selectedNip = $request->get('nip_dosen', $dosens->first()->nip ?? null);
        $selectedDosen = Dosen::where('nip', $selectedNip)->first();
        $dosenMkDistribution = [];
        $dosenRadarLabels = [];
        $dosenRadarData = [];

        $dosenMks = $selectedNip 
            ? DB::table('dosenmatkul')->where('nip', $selectedNip)->pluck('kode_mk')->toArray()
            : [];
        
        $dosenMatkulsList = Matkul::whereIn('kode_mk', $dosenMks)->get();

        foreach ($dosenMatkulsList as $dmk) {
            $assIds = Assesment::where('id_matkul', $dmk->id)->pluck('id');
            $dmkGrades = NilaiAssesment::whereIn('id_assesment', $assIds)->whereNotNull('nilai')->pluck('nilai');

            if ($dmkGrades->isNotEmpty()) {
                $sb = $dmkGrades->filter(fn($v) => $v >= 80)->count();
                $b  = $dmkGrades->filter(fn($v) => $v >= 70 && $v < 80)->count();
                $c  = $dmkGrades->filter(fn($v) => $v >= 60 && $v < 70)->count();
                $k  = $dmkGrades->filter(fn($v) => $v < 60)->count();
                $avgSc = $dmkGrades->avg();
                $hasDataDosen = true;
            } else {
                $sb = 0; $b = 0; $c = 0; $k = 0;
                $avgSc = null;
                $hasDataDosen = false;
            }

            $dosenMkDistribution[] = [
                'kode_mk'     => $dmk->kode_mk,
                'nama_mk'     => $dmk->nama_mk,
                'has_data'    => $hasDataDosen,
                'sangat_baik' => $sb,
                'cukup'       => $c,
                'baik'        => $b,
                'kurang'      => $k,
            ];

            if ($hasDataDosen && $avgSc !== null) {
                $dosenRadarLabels[] = $dmk->nama_mk;
                $dosenRadarData[]   = $skalaMode === '4' ? round($avgSc / 25, 2) : round($avgSc, 1);
            }
        }

        // 7. Evaluasi Ketercapaian Profil Lulusan (PL - Layer 1)
        $pls = \App\Models\PL::where('program_id', $selectedProdi)->get();
        $plAttainment = [];

        foreach ($pls as $pl) {
            $plCplQuery = \App\Models\CPLPL::where('id_pl', $pl->id);
            if ($kurikulumObj) {
                $plCplQuery->where(function($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM)
                      ->orWhereNull('id_kurikulum');
                });
            }
            $mappings = $plCplQuery->get();

            $totalPlScore = 0;
            $totalPlWeight = 0;

            foreach ($mappings as $m) {
                $cplId = $m->id_cpl;
                $weight = (float)$m->bobot;
                if ($weight > 1 && $weight <= 100) $weight = $weight / 100;

                // Ambil rata-rata skor CPL ini dari tahunanAvgPerCpl
                $cplAvg = $tahunanAvgPerCpl[$cplId] ?? null;
                if ($cplAvg !== null && $weight > 0) {
                    $totalPlScore += ($cplAvg * $weight);
                    $totalPlWeight += $weight;
                }
            }

            $plScore100 = $totalPlWeight > 0 ? round($totalPlScore / $totalPlWeight, 2) : null;
            $plScore4   = $plScore100 !== null ? round($plScore100 / 25, 2) : null;
            $targetMin  = $skalaMode === '4' ? 2.80 : 70.0;
            $currentScore = $skalaMode === '4' ? $plScore4 : $plScore100;

            $statusPl = ($currentScore !== null)
                ? ($currentScore >= $targetMin ? 'Tercapai' : 'Perlu Peningkatan')
                : 'Belum Ada Data';

            $plAttainment[$pl->id] = [
                'kode_pl'      => $pl->kode_pl,
                'deskripsi_pl' => $pl->deskripsi_pl,
                'score_100'    => $plScore100,
                'score_4'      => $plScore4,
                'status'       => $statusPl,
                'weight_sum'   => round($totalPlWeight * 100, 1),
            ];
        }

        $standarMinimum = $skalaMode === '4' ? 2.80 : 70.0;

        return view('prodi.evaluasi_cpl.index', compact(
            'programs', 'selectedProdi', 'cpls', 'years', 'tahunanMatrix', 
            'tahunanAvgPerCpl', 'siklus1Years', 'siklus2Years', 'siklusMatrix', 'siklusSemesterMatrix',
            'matkuls', 'mkDistribution', 'overallSebaran', 'selectedMk', 'selectedMkId', 
            'selectedCpl', 'selectedCplId', 'radarCpmkLabels', 'radarCpmkData', 
            'students', 'selectedNim', 'selectedStudent', 'studentRadarLabels', 'studentRadarData',
            'dosens', 'selectedNip', 'selectedDosen', 'dosenMkDistribution', 'dosenRadarLabels', 'dosenRadarData',
            'pls', 'plAttainment',
            'standarMinimum', 'skalaMode', 'selectedTahunAkademik', 'selectedSemester', 'selectedAngkatan',
            'tahunAkademikList', 'activeTab', 'kurikulums', 'selectedKurikulum'
        ));
    }
}
