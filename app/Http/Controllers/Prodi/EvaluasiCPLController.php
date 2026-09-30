<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\{
    CPL, CPMK, SubCPMK, Hasil, Mahasiswa, Matkul, Prodi, Dosen, 
    Assesment, NilaiAssesment, Setting, MKCPMK, CPMKCPL, MKCPL,
    Kurikulum, KurikulumMatkul, PL, CPLPL, BobotAssesment
};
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

        $allFakultas = [
            'FTHB' => 'Fakultas Teknologi, Hukum dan Bisnis (FTHB)',
            'FITH' => 'Fakultas Ilmu Terapan dan Humaniora (FITH)',
        ];
        $selectedFakultas = $request->get('fakultas', 'all');

        $dekanFacultyInfo = null;
        if ((int)$userRole === 17) {
            $dekanFacultyInfo = Prodi::getDekanFacultyInfo();
            $selectedFakultas = $dekanFacultyInfo['short'] ?? 'all';
        }

        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
            $allPrograms = $programs;
            $selectedFakultas = 'all';
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
            if (!in_array($selectedProdi, $dekanProdiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
            $allPrograms = $programs;
        } else {
            // Role Admin / Akademik (1, 2, 3, 12, etc.)
            $allPrograms = Prodi::where('ID_PRODI', '!=', 1)->orderBy('FAKULTAS')->orderBy('NAMA_PRODI')->get();

            // Filter prodi berdasarkan Fakultas jika dipilih
            if ($selectedFakultas === 'FTHB') {
                $programs = $allPrograms->filter(fn($p) => str_contains($p->FAKULTAS, 'TEKNOLOGI'))->values();
            } elseif ($selectedFakultas === 'FITH') {
                $programs = $allPrograms->filter(fn($p) => str_contains($p->FAKULTAS, 'TERAPAN') || str_contains($p->FAKULTAS, 'HUMANIORA'))->values();
            } else {
                $programs = $allPrograms;
            }

            $selectedProdi = $request->get('program_id');
            // Jika program_id tidak dikirim atau tidak ada di fakultas yang dipilih, pilih prodi pertama dari daftar
            if (!$selectedProdi || !$programs->contains('ID_PRODI', $selectedProdi)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        }

        $skalaMode = $request->get('skala_mode', '4'); // '4' for GPA scale 0.00-4.00, '100' for 0-100

        // Filter Kurikulum & Konsentrasi (Peminatan 144 SKS)
        $kurikulums = Kurikulum::where('ID_PRODI', $selectedProdi)->get();
        $selectedKurikulum = $request->get('id_kurikulum', 'all');
        if ($selectedKurikulum !== 'all' && !$kurikulums->contains('id', $selectedKurikulum) && !$kurikulums->contains('ID_KURIKULUM', $selectedKurikulum)) {
            $selectedKurikulum = 'all';
        }

        $kurikulumObj = null;
        if ($selectedKurikulum !== 'all') {
            $kurikulumObj = Kurikulum::where(function($q) use ($selectedKurikulum) {
                $q->where('id', $selectedKurikulum)->orWhere('ID_KURIKULUM', $selectedKurikulum);
            })->first();
        }

        // Daftar Konsentrasi yang tersedia pada prodi & kurikulum aktif
        $konsentrasiQuery = KurikulumMatkul::where('id_prodi', $selectedProdi)
            ->whereNotNull('konsentrasi')
            ->where('konsentrasi', '!=', '');
        if ($kurikulumObj) {
            $konsentrasiQuery->where('id_kurikulum', $kurikulumObj->id);
        }
        $konsentrasiList = $konsentrasiQuery->distinct()->pluck('konsentrasi')->values()->toArray();
        $selectedKonsentrasi = $request->get('konsentrasi', 'all'); // 'all', 'umum', or specific name

        // Additional Dashboard Filters
        $selectedTahunAkademik = $request->get('tahun_akademik', 'all');
        $selectedSemester      = $request->get('semester', $request->get('semester_type', 'all'));
        $selectedAngkatan      = $request->get('angkatan', 'all');
        $selectedCplId         = $request->get('id_cpl', 'all');
        $selectedMkId          = $request->get('id_matkul', 'all');

        // Active Tab Persistence Logic
        $activeTab = $request->get('active_tab');
        if (!$activeTab) {
            if ($request->has('id_cpl')) {
                $activeTab = 'analisis-cpl';
            } elseif ($request->has('id_cpmk')) {
                $activeTab = 'analisis-cpmk';
            } elseif ($request->has('id_sub_mk') || $request->has('id_subcpmk')) {
                $activeTab = 'analisis-subcpmk';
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

        // 1. Ambil Data CPL
        $cplQuery = CPL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cplQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $cpls = $cplQuery->get();

        // 2. Scoping Mata Kuliah via KurikulumMatkul & Jalur Konsentrasi
        $kmQuery = KurikulumMatkul::where('id_prodi', $selectedProdi);
        if ($kurikulumObj) {
            $kmQuery->where('id_kurikulum', $kurikulumObj->id);
        }
        if ($selectedKonsentrasi !== 'all') {
            if ($selectedKonsentrasi === 'umum') {
                $kmQuery->where(function($q) {
                    $q->whereNull('konsentrasi')->orWhere('konsentrasi', '');
                });
            } else {
                $kmQuery->where(function($q) use ($selectedKonsentrasi) {
                    $q->whereNull('konsentrasi')
                      ->orWhere('konsentrasi', '')
                      ->orWhere('konsentrasi', $selectedKonsentrasi);
                });
            }
        }
        $kmList = $kmQuery->get();

        $kmSemesterMap = [];
        foreach ($kmList as $km) {
            if ($km->semester) {
                $kmSemesterMap[$km->kode_mk] = (int)$km->semester;
            }
        }

        $kmMatkulIds = $kmList->pluck('id_matkul')->filter()->unique()->toArray();
        $kmKodeMks   = $kmList->pluck('kode_mk')->filter()->unique()->toArray();
        $kmMatkulIdMap = $kmList->pluck('id_matkul', 'id')->toArray();
        $kmByMatkulId = [];
        foreach ($kmList as $km) {
            if ($km->id_matkul && !isset($kmByMatkulId[$km->id_matkul])) {
                $kmByMatkulId[$km->id_matkul] = $km;
            }
        }

        $matkulsQuery = Matkul::where('id_prodi', $selectedProdi);
        if ($kmList->isNotEmpty()) {
            $matkulsQuery->where(function($q) use ($kmMatkulIds, $kmKodeMks) {
                if (!empty($kmMatkulIds)) {
                    $q->whereIn('id', $kmMatkulIds);
                }
                if (!empty($kmKodeMks)) {
                    $q->orWhereIn('kode_mk', $kmKodeMks);
                }
            });
        }

        // Filter Semester Ganjil / Genap / Spesifik 1-10
        if (is_numeric($selectedSemester)) {
            $targetSem = (int)$selectedSemester;
            $kodesInSem = array_keys(array_filter($kmSemesterMap, fn($v) => (int)$v === $targetSem));
            $matkulsQuery->where(function($q) use ($targetSem, $kodesInSem) {
                $q->where('semester', $targetSem);
                if (!empty($kodesInSem)) {
                    $q->orWhereIn('kode_mk', $kodesInSem);
                }
            });
        } elseif ($selectedSemester === 'Ganjil') {
            $kodesGanjil = array_keys(array_filter($kmSemesterMap, fn($v) => ((int)$v % 2 !== 0)));
            $matkulsQuery->where(function($q) use ($kodesGanjil) {
                $q->whereIn('semester', [1, 3, 5, 7, 9, '1', '3', '5', '7', '9', 'Ganjil', 'ganjil']);
                if (!empty($kodesGanjil)) {
                    $q->orWhereIn('kode_mk', $kodesGanjil);
                }
            });
        } elseif ($selectedSemester === 'Genap') {
            $kodesGenap = array_keys(array_filter($kmSemesterMap, fn($v) => ((int)$v % 2 === 0)));
            $matkulsQuery->where(function($q) use ($kodesGenap) {
                $q->whereIn('semester', [2, 4, 6, 8, 10, '2', '4', '6', '8', '10', 'Genap', 'genap']);
                if (!empty($kodesGenap)) {
                    $q->orWhereIn('kode_mk', $kodesGenap);
                }
            });
        }

        $matkuls = $matkulsQuery->get();
        $activeMatkulIds = $matkuls->pluck('id')->toArray();

        // Pemetaan Semester per Mata Kuliah (Prioritas kurikulum_matkul)
        $semesterMkMap = [];
        for ($s = 1; $s <= 10; $s++) {
            $semesterMkMap[$s] = [];
        }
        foreach ($matkuls as $mk) {
            $sem = $kmSemesterMap[$mk->kode_mk] ?? (int)$mk->semester;
            if ($sem >= 1 && $sem <= 10) {
                $semesterMkMap[$sem][] = $mk->id;
            }
        }

        // 3. Data Mahasiswa & Dosen (Dinamis tersaring per Kurikulum, Angkatan, dan Tahun Akademik)
        $mhsQuery = Mahasiswa::where('prodi', $selectedProdi);

        // Jika filter Angkatan spesifik dipilih
        if ($selectedAngkatan !== 'all') {
            $mhsQuery->where('angkatan', $selectedAngkatan);
        } elseif ($selectedKurikulum !== 'all') {
            // Pemetaan kurikulum ke mahasiswa:
            // 1. Mahasiswa yang memiliki nilai asesmen pada kurikulum ini
            $nimsInKurikulum = NilaiAssesment::where('id_kurikulum', $selectedKurikulum)
                ->where('program_id', $selectedProdi)
                ->whereNotNull('nilai')
                ->distinct('nim')
                ->pluck('nim')
                ->toArray();

            // 2. Pemetaan angkatan berbasis kurikulum aktif
            $kurName = $kurikulumObj ? $kurikulumObj->NAMA_KURIKULUM : '';
            preg_match('/\b(20\d{2})\b/', $kurName, $kmYearMatch);
            $targetAngkatans = [];
            if (!empty($kmYearMatch[1])) {
                $baseYear = (int)$kmYearMatch[1];
                if ($baseYear == 2026) {
                    $targetAngkatans = ['2026'];
                } elseif ($baseYear == 2024) {
                    $targetAngkatans = ['2024', '2025'];
                } elseif ($baseYear == 2022) {
                    $targetAngkatans = ['2022', '2023'];
                } else {
                    $targetAngkatans = [(string)$baseYear];
                }
            }

            $mhsQuery->where(function($q) use ($nimsInKurikulum, $targetAngkatans) {
                if (!empty($nimsInKurikulum)) {
                    $q->whereIn('nim', $nimsInKurikulum);
                }
                if (!empty($targetAngkatans)) {
                    if (!empty($nimsInKurikulum)) {
                        $q->orWhereIn('angkatan', $targetAngkatans);
                    } else {
                        $q->whereIn('angkatan', $targetAngkatans);
                    }
                }
            });
        }

        // Jika filter Tahun Akademik spesifik dipilih (misal 2024/2025)
        if ($selectedTahunAkademik !== 'all') {
            $nimsInTa = NilaiAssesment::where('tahun_ajaran', $selectedTahunAkademik)
                ->where('program_id', $selectedProdi)
                ->whereNotNull('nilai')
                ->distinct('nim')
                ->pluck('nim')
                ->toArray();

            preg_match('/^(\d{4})/', $selectedTahunAkademik, $taYearMatch);
            if (!empty($taYearMatch[1])) {
                $maxEntryYear = (int)$taYearMatch[1];
                $mhsQuery->where(function($q) use ($nimsInTa, $maxEntryYear) {
                    if (!empty($nimsInTa)) {
                        $q->whereIn('nim', $nimsInTa)
                          ->orWhere('angkatan', '<=', $maxEntryYear);
                    } else {
                        $q->where('angkatan', '<=', $maxEntryYear);
                    }
                });
            }
        }

        $students = $mhsQuery->orderBy('nim', 'asc')->get();
        $dosens   = Dosen::all();

        // Pilihan Tahun Akademik secara dinamis dari Settings & DB
        $currentTa = Setting::getByKey('aktif_tahun_ajaran', '2025/2026');
        $tahunAkademikList = ['2023/2024', '2024/2025', '2025/2026'];
        if (!in_array($currentTa, $tahunAkademikList)) {
            $tahunAkademikList[] = $currentTa;
        }

        // 4. Evaluasi CPL Tahunan (Dinamis dari Data Riil Mahasiswa & Hasil OBE)
        $dbYears = Mahasiswa::where('prodi', $selectedProdi)
            ->whereNotNull('angkatan')
            ->pluck('angkatan')
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        // Tentukan tahun awal dan batas masa berlaku kurikulum aktif
        $baseKurikulumYear = null;
        $endKurikulumYear = null;
        if ($selectedKurikulum !== 'all' && $kurikulumObj) {
            preg_match('/\b(20\d{2})\b/', $kurikulumObj->NAMA_KURIKULUM, $kmYearMatch);
            if (!empty($kmYearMatch[1])) {
                $baseKurikulumYear = (int)$kmYearMatch[1];
            }

            // Cari kurikulum berikutnya yang lebih baru dan memiliki CPL/MK aktif
            $nextKur = Kurikulum::where('ID_PRODI', $selectedProdi)
                ->where('id', '!=', $selectedKurikulum)
                ->get()
                ->filter(function($other) use ($baseKurikulumYear) {
                    preg_match('/\b(20\d{2})\b/', $other->NAMA_KURIKULUM, $om);
                    $hasCplOrMk = CPL::where('id_kurikulum', $other->id)->count() > 0 
                        || KurikulumMatkul::where('id_kurikulum', $other->id)->count() > 0;
                    return !empty($om[1]) && (int)$om[1] > $baseKurikulumYear && $hasCplOrMk;
                })
                ->sortBy(function($other) {
                    preg_match('/\b(20\d{2})\b/', $other->NAMA_KURIKULUM, $om);
                    return (int)$om[1];
                })
                ->first();

            if ($nextKur) {
                preg_match('/\b(20\d{2})\b/', $nextKur->NAMA_KURIKULUM, $nom);
                if (!empty($nom[1])) {
                    $endKurikulumYear = (int)$nom[1] - 1;
                }
            }
        }

        // Tentukan batas maksimal angkatan berdasarkan Tahun Akademik yang dipilih (jika ada)
        $maxAngkatanInTa = null;
        if ($selectedTahunAkademik !== 'all') {
            preg_match('/^(\d{4})/', $selectedTahunAkademik, $taYearMatch);
            if (!empty($taYearMatch[1])) {
                $maxAngkatanInTa = (int)$taYearMatch[1];
            }
        }

        // Tentukan angkatan yang ditampilkan:
        // HANYA angkatan yang SUDAH ADA di database mahasiswa (tidak memunculkan tahun masa depan seperti 2028/2029 yang belum ada mahasiswanya)
        if ($baseKurikulumYear) {
            $filteredYears = array_values(array_filter($dbYears, function($y) use ($baseKurikulumYear, $endKurikulumYear) {
                $yInt = (int)$y;
                if ($yInt < $baseKurikulumYear) return false;
                if ($endKurikulumYear !== null && $yInt > $endKurikulumYear) return false;
                return true;
            }));
            $years = !empty($filteredYears) ? $filteredYears : [$baseKurikulumYear];
        } else {
            $years = !empty($dbYears) ? $dbYears : [2022, 2023, 2024, 2025, 2026];
        }

        // Pembagian Siklus Multi-Tahun
        if (count($years) >= 2) {
            $midYearIdx = (int)ceil(count($years) / 2);
            $siklus1Years = array_values(array_slice($years, 0, $midYearIdx));
            $siklus2Years = array_values(array_slice($years, $midYearIdx));
        } else {
            $siklus1Years = $years;
            $siklus2Years = [];
        }

        $tahunanMatrix = [];
        $tahunanAvgPerCpl = [];

        foreach ($cpls as $cpl) {
            $sumCpl = 0;
            $countCpl = 0;

            // Ambil ID CPMK dan MK terkait CPL ini (mendukung CPMK-CPL & direct MK-CPL)
            $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $cpl->id)->pluck('id_cpmk');
            $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk')->toArray();
            $mkIdsDirect   = MKCPL::where('id_cpl', $cpl->id)->pluck('id_mk')->toArray();
            $rawTargetMks  = array_unique(array_merge($mkIdsFromCpmk, $mkIdsDirect));
            $cplTargetMks  = [];
            foreach ($rawTargetMks as $tId) {
                $cplTargetMks[] = $tId;
                if (isset($kmMatkulIdMap[$tId])) {
                    $cplTargetMks[] = $kmMatkulIdMap[$tId];
                }
            }
            $cplTargetMks = array_unique($cplTargetMks);
            if (!empty($activeMatkulIds)) {
                $cplTargetMks = array_intersect($cplTargetMks, $activeMatkulIds);
            }
            $assIds = Assesment::whereIn('id_matkul', $cplTargetMks)->pluck('id');

            foreach ($years as $yr) {
                // Jika tahun angkatan melebihi Tahun Akademik yang dipilih, mahasiswa belum aktif/masuk
                if ($maxAngkatanInTa !== null && (int)$yr > $maxAngkatanInTa) {
                    $tahunanMatrix[$cpl->id][$yr] = null;
                    continue;
                }

                $nims = Mahasiswa::where('prodi', $selectedProdi)
                    ->where('angkatan', $yr)
                    ->pluck('nim');

                $avgScore = null;
                if ($nims->isNotEmpty()) {
                    $hasilQuery = Hasil::whereIn('nim', $nims)->where('id_cpl', $cpl->id);
                    if ($selectedTahunAkademik !== 'all') {
                        preg_match('/^(\d{4})/', $selectedTahunAkademik, $taYearMatch);
                        $taYearVal = $taYearMatch[1] ?? $selectedTahunAkademik;
                        $hasilQuery->where(function($hq) use ($selectedTahunAkademik, $taYearVal) {
                            $hq->where('tahun_akademik', $selectedTahunAkademik)
                               ->orWhere('tahun_akademik', $taYearVal)
                               ->orWhere('tahun_akademik', '<=', $taYearVal);
                        });
                    }
                    $avgHasil = $hasilQuery->avg('nilai_cpl');

                    if ($avgHasil !== null) {
                        $avgScore = $avgHasil;
                    } elseif ($assIds->isNotEmpty()) {
                        $naQuery = NilaiAssesment::whereIn('id_assesment', $assIds)
                            ->whereIn('nim', $nims)
                            ->whereNotNull('nilai');
                        if ($selectedTahunAkademik !== 'all') {
                            $naQuery->where(function($nq) use ($selectedTahunAkademik, $maxAngkatanInTa) {
                                $nq->where('tahun_ajaran', $selectedTahunAkademik);
                                if ($maxAngkatanInTa !== null) {
                                    $nq->orWhereRaw("CAST(SUBSTRING(tahun_ajaran, 1, 4) AS UNSIGNED) <= ?", [$maxAngkatanInTa]);
                                }
                            });
                        }
                        $avgScore = $naQuery->avg('nilai');
                    }
                }

                if ($avgScore !== null) {
                    $val100 = (float)$avgScore;
                    $tahunanMatrix[$cpl->id][$yr] = round($val100, 2);
                    $sumCpl += $val100;
                    $countCpl++;
                } else {
                    $tahunanMatrix[$cpl->id][$yr] = null; // Tidak memakai dummy 75
                }
            }

            $tahunanAvgPerCpl[$cpl->id] = $countCpl > 0 ? round($sumCpl / $countCpl, 2) : null;
        }

        // 5. Evaluasi CPL Tiap Siklus Multi-Tahun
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
                'siklus1'      => $avg1 !== null ? round($avg1, 2) : null,
                'siklus2'      => $avg2 !== null ? round($avg2, 2) : null,
                'status'       => $status,
                'status_label' => $statusLabel,
                'badge_class'  => $badgeClass,
            ];
        }

        // 6. Evaluasi CPL tiap Siklus Semester (Ganjil vs Genap & Semester 1-10 Spesifik per CPL)
        $studentNims = $students->pluck('nim');
        $siklusSemesterMatrix = [];

        // Cache helper untuk kalkulasi Capaian CPMK terbobot mahasiswa
        $cpmkScoreCache = [];
        $calculateCpmkScore = function($cpmkId, $mkId) use (&$cpmkScoreCache, $studentNims, $selectedTahunAkademik, $maxAngkatanInTa, $kmMatkulIdMap, $kmByMatkulId) {
            $cacheKey = "{$cpmkId}_{$mkId}";
            if (isset($cpmkScoreCache[$cacheKey])) {
                return $cpmkScoreCache[$cacheKey];
            }

            $possibleMkIds = [$mkId];
            if (isset($kmMatkulIdMap[$mkId])) {
                $possibleMkIds[] = $kmMatkulIdMap[$mkId];
            }
            if (isset($kmByMatkulId[$mkId])) {
                $possibleMkIds[] = $kmByMatkulId[$mkId]->id;
            }
            $possibleMkIds = array_unique($possibleMkIds);

            // SubCPMK HANYA untuk mata kuliah ini (tidak boleh mengambil SubCPMK milik mata kuliah lain)
            $subs = SubCPMK::where('id_cpmk', $cpmkId)->whereIn('id_matkul', $possibleMkIds)->get();

            if ($subs->isNotEmpty()) {
                $weightedSubSum = 0;
                $totalSubWeight = 0;
                foreach ($subs as $sub) {
                    $bobots = BobotAssesment::where('id_sub_cpmk', $sub->id)->pluck('id_assesment');
                    if ($bobots->isNotEmpty()) {
                        $naQuery = NilaiAssesment::whereIn('id_assesment', $bobots)
                            ->whereIn('nim', $studentNims)
                            ->whereNotNull('nilai');
                        if ($selectedTahunAkademik !== 'all') {
                            $naQuery->where(function($nq) use ($selectedTahunAkademik, $maxAngkatanInTa) {
                                $nq->where('tahun_ajaran', $selectedTahunAkademik);
                                if ($maxAngkatanInTa !== null) {
                                    $nq->orWhereRaw("CAST(SUBSTRING(tahun_ajaran, 1, 4) AS UNSIGNED) <= ?", [$maxAngkatanInTa]);
                                }
                            });
                        }
                        $subAvg = $naQuery->avg('nilai');
                    } else {
                        $assIds = Assesment::whereIn('id_matkul', $possibleMkIds)->pluck('id');
                        if ($assIds->isNotEmpty()) {
                            $naQuery = NilaiAssesment::whereIn('id_assesment', $assIds)
                                ->whereIn('nim', $studentNims)
                                ->whereNotNull('nilai');
                            if ($selectedTahunAkademik !== 'all') {
                                $naQuery->where(function($nq) use ($selectedTahunAkademik, $maxAngkatanInTa) {
                                    $nq->where('tahun_ajaran', $selectedTahunAkademik);
                                    if ($maxAngkatanInTa !== null) {
                                        $nq->orWhereRaw("CAST(SUBSTRING(tahun_ajaran, 1, 4) AS UNSIGNED) <= ?", [$maxAngkatanInTa]);
                                    }
                                });
                            }
                            $subAvg = $naQuery->avg('nilai');
                        } else {
                            $subAvg = null;
                        }
                    }

                    if ($subAvg !== null) {
                        $rawW = (float)($sub->bobot ?? 0);
                        $w = ($rawW > 0) ? ($rawW > 1 ? $rawW / 100 : $rawW) : 0.25;
                        $weightedSubSum += ((float)$subAvg * $w);
                        $totalSubWeight += $w;
                    }
                }
                $score = ($totalSubWeight > 0) ? ($weightedSubSum / $totalSubWeight) : null;
            } else {
                $assIds = Assesment::whereIn('id_matkul', $possibleMkIds)->pluck('id');
                if ($assIds->isNotEmpty()) {
                    $naQuery = NilaiAssesment::whereIn('id_assesment', $assIds)
                        ->whereIn('nim', $studentNims)
                        ->whereNotNull('nilai');
                    if ($selectedTahunAkademik !== 'all') {
                        $naQuery->where(function($nq) use ($selectedTahunAkademik, $maxAngkatanInTa) {
                            $nq->where('tahun_ajaran', $selectedTahunAkademik);
                            if ($maxAngkatanInTa !== null) {
                                $nq->orWhereRaw("CAST(SUBSTRING(tahun_ajaran, 1, 4) AS UNSIGNED) <= ?", [$maxAngkatanInTa]);
                            }
                        });
                    }
                    $score = $naQuery->avg('nilai');
                } else {
                    $score = null;
                }
            }

            $cpmkScoreCache[$cacheKey] = $score;
            return $score;
        };

        foreach ($cpls as $cpl) {
            $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $cpl->id)->pluck('id_cpmk');
            $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk')->toArray();
            $mkIdsDirect   = MKCPL::where('id_cpl', $cpl->id)->pluck('id_mk')->toArray();
            $rawTargetMks  = array_unique(array_merge($mkIdsFromCpmk, $mkIdsDirect));
            $cplTargetMks  = [];
            foreach ($rawTargetMks as $tId) {
                $cplTargetMks[] = $tId;
                if (isset($kmMatkulIdMap[$tId])) {
                    $cplTargetMks[] = $kmMatkulIdMap[$tId];
                }
            }
            $cplTargetMks = array_unique($cplTargetMks);
            if (!empty($activeMatkulIds)) {
                $cplTargetMks = array_intersect($cplTargetMks, $activeMatkulIds);
            }

            $semBreakdown = [];
            $ganjilScores = [];
            $genapScores  = [];

            for ($s = 1; $s <= 10; $s++) {
                $mksInSem = array_intersect($cplTargetMks, $semesterMkMap[$s] ?? []);

                if (empty($mksInSem) || $studentNims->isEmpty()) {
                    $valSem = null;
                } else {
                    $courseScores = [];
                    foreach ($mksInSem as $mkId) {
                        $possibleMkIds = [$mkId];
                        if (isset($kmMatkulIdMap[$mkId])) $possibleMkIds[] = $kmMatkulIdMap[$mkId];
                        if (isset($kmByMatkulId[$mkId]))  $possibleMkIds[] = $kmByMatkulId[$mkId]->id;
                        $possibleMkIds = array_unique($possibleMkIds);

                        // Cari pemetaan CPMK-CPL untuk MK ini
                        $cpmkMappings = CPMKCPL::where('id_cpl', $cpl->id)->get();
                        $mkCpmkIds = MKCPMK::whereIn('id_mk', $possibleMkIds)->pluck('id_cpmk')->toArray();
                        if (empty($mkCpmkIds)) {
                            $mkCpmkIds = SubCPMK::whereIn('id_matkul', $possibleMkIds)->pluck('id_cpmk')->filter()->unique()->toArray();
                        }

                        $relevantMappings = $cpmkMappings->whereIn('id_cpmk', $mkCpmkIds);
                        if ($relevantMappings->isNotEmpty()) {
                            $weightedCpmkSum = 0;
                            $totalCpmkWeight = 0;
                            foreach ($relevantMappings as $m) {
                                $cpmkScore = $calculateCpmkScore($m->id_cpmk, $mkId);
                                if ($cpmkScore !== null) {
                                    $w = (float)($m->bobot ?? 0);
                                    if ($w <= 0) $w = 1.0;
                                    if ($w > 1) $w = $w / 100;
                                    $weightedCpmkSum += ($cpmkScore * $w);
                                    $totalCpmkWeight += $w;
                                }
                            }
                            if ($totalCpmkWeight > 0) {
                                $courseScores[] = $weightedCpmkSum / $totalCpmkWeight;
                            }
                        } else {
                            // Fallback jika belum dikonfigurasi CPMK-CPL: rata-rata nilai asesmen MK
                            $assIds = Assesment::whereIn('id_matkul', $possibleMkIds)->pluck('id');
                            if ($assIds->isNotEmpty()) {
                                $naSemQuery = NilaiAssesment::whereIn('id_assesment', $assIds)
                                    ->whereIn('nim', $studentNims)
                                    ->whereNotNull('nilai');
                                if ($selectedTahunAkademik !== 'all') {
                                    $naSemQuery->where(function($nq) use ($selectedTahunAkademik, $maxAngkatanInTa) {
                                        $nq->where('tahun_ajaran', $selectedTahunAkademik);
                                        if ($maxAngkatanInTa !== null) {
                                            $nq->orWhereRaw("CAST(SUBSTRING(tahun_ajaran, 1, 4) AS UNSIGNED) <= ?", [$maxAngkatanInTa]);
                                        }
                                    });
                                }
                                $avgSem = $naSemQuery->avg('nilai');
                                if ($avgSem !== null) {
                                    $courseScores[] = (float)$avgSem;
                                }
                            }
                        }
                    }

                    $valSem = !empty($courseScores) ? round(array_sum($courseScores) / count($courseScores), 2) : null;
                }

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

        // 7. Analisis Berdasarkan Mata Kuliah (Sebaran Nilai Riil Mahasiswa)
        $selectedMkId = $request->get('id_matkul', $matkuls->first()->id ?? null);
        $selectedMk = Matkul::find($selectedMkId);

        $mkDistribution = [];
        $totalRealSangatBaik = 0;
        $totalRealBaik       = 0;
        $totalRealCukup      = 0;
        $totalRealKurang     = 0;
        $totalRealGradesCount = 0;

        foreach ($matkuls as $mk) {
            $assesmentIds = Assesment::where('id_matkul', $mk->id)->pluck('id');
            $studentGrades = NilaiAssesment::whereIn('id_assesment', $assesmentIds)
                ->whereIn('nim', $studentNims)
                ->whereNotNull('nilai')
                ->get()
                ->groupBy('nim')
                ->map(function($rows) {
                    return round($rows->avg('nilai'), 2);
                });

            $totalMhsMk = $studentGrades->count();
            if ($totalMhsMk > 0) {
                $sangatBaik = $studentGrades->filter(fn($v) => $v >= 80)->count();
                $baik       = $studentGrades->filter(fn($v) => $v >= 70 && $v < 80)->count();
                $cukup      = $studentGrades->filter(fn($v) => $v >= 60 && $v < 70)->count();
                $kurang     = $studentGrades->filter(fn($v) => $v < 60)->count();
                $avgScoreMk = round($studentGrades->avg(), 2);
                $hasData    = true;

                $totalRealSangatBaik += $sangatBaik;
                $totalRealBaik       += $baik;
                $totalRealCukup      += $cukup;
                $totalRealKurang     += $kurang;
                $totalRealGradesCount += $totalMhsMk;
            } else {
                $hasData    = false;
                $sangatBaik = 0;
                $baik       = 0;
                $cukup      = 0;
                $kurang     = 0;
                $avgScoreMk = 0;
            }

            $mkDistribution[$mk->id] = [
                'kode_mk'          => $mk->kode_mk,
                'nama_mk'          => $mk->nama_mk,
                'semester'         => $kmSemesterMap[$mk->kode_mk] ?? ((int)$mk->semester ?: '-'),
                'has_data'         => $hasData,
                'total_mhs'        => $totalMhsMk,
                'avg_score'        => $avgScoreMk,
                'sangat_baik'      => $sangatBaik,
                'baik'             => $baik,
                'cukup'            => $cukup,
                'kurang'           => $kurang,
            ];
        }

        if ($totalRealGradesCount > 0) {
            $overallSebaran = [
                round(($totalRealSangatBaik / $totalRealGradesCount) * 100, 1),
                round(($totalRealBaik / $totalRealGradesCount) * 100, 1),
                round(($totalRealCukup / $totalRealGradesCount) * 100, 1),
                round(($totalRealKurang / $totalRealGradesCount) * 100, 1),
            ];
        } else {
            $overallSebaran = [0, 0, 0, 0];
        }

        // 8. Analisis Berdasarkan CP Prodi - Peta Output by MK (TAB 4)
        $selectedCplId = $request->get('id_cpl', $cpls->first()->id ?? null);
        $selectedCpl   = CPL::find($selectedCplId);

        $radarCpmkLabels = [];
        $radarCpmkData   = [];
        $cplCpmkBreakdown = [];

        if ($selectedCpl) {
            $cpmkIdsForCpl = CPMKCPL::where('id_cpl', $selectedCplId)->pluck('id_cpmk');
            $mkIdsFromCpmk = MKCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->pluck('id_mk');
            $mkIdsDirect   = MKCPL::where('id_cpl', $selectedCplId)->pluck('id_mk');
            $subMatkulIds  = SubCPMK::whereIn('id_cpmk', $cpmkIdsForCpl)->whereNotNull('id_matkul')->pluck('id_matkul');
            $rawTargetMks  = $mkIdsFromCpmk->merge($mkIdsDirect)->merge($subMatkulIds)->unique();
            $targetMkIds   = [];
            foreach ($rawTargetMks as $tId) {
                $targetMkIds[] = $tId;
                if (isset($kmMatkulIdMap[$tId])) {
                    $targetMkIds[] = $kmMatkulIdMap[$tId];
                }
            }
            $targetMkIds = array_unique($targetMkIds);

            $activeMatkuls = $matkuls->whereIn('id', $targetMkIds);

            foreach ($activeMatkuls as $mk) {
                $assIds = Assesment::where('id_matkul', $mk->id)->pluck('id');
                $realAvg = ($assIds->isNotEmpty() && $studentNims->isNotEmpty()) 
                    ? NilaiAssesment::whereIn('id_assesment', $assIds)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai')
                    : null;
                
                if ($realAvg !== null) {
                    $radarCpmkLabels[] = $mk->nama_mk;
                    $sc100 = (float)$realAvg;
                    $radarCpmkData[] = $skalaMode === '4' ? round($sc100 / 25, 2) : round($sc100, 1);
                }
            }

            // Breakdown CPMK & Sub-CPMK untuk CPL yang dipilih (Hirarkis: CPMK -> Mata Kuliah -> Sub-CPMK)
            $cpmkCplMappings = \DB::table('cpmk_cpl')
                ->where('id_cpl', $selectedCplId)
                ->get()
                ->keyBy('id_cpmk');

            $mappedCpmks = CPMK::whereIn('id', $cpmkIdsForCpl)->get();
            foreach ($mappedCpmks as $cpmk) {
                $cpmkWeightRow = $cpmkCplMappings->get($cpmk->id);
                $rawBobotCpmk = $cpmkWeightRow ? (float)$cpmkWeightRow->bobot : 0;
                $bobotCpmkPct = $rawBobotCpmk <= 1 ? round($rawBobotCpmk * 100, 1) : round($rawBobotCpmk, 1);

                $subQuery = SubCPMK::where('id_cpmk', $cpmk->id)->with('matkuls');
                if (!empty($targetMkIds)) {
                    $subQuery->whereIn('id_matkul', $targetMkIds);
                } elseif (!empty($activeMatkulIds)) {
                    $subQuery->whereIn('id_matkul', $activeMatkulIds);
                }
                $rawSubs = $subQuery->get();

                // Deduplikasi Sub-CPMK (id_matkul + kode_sub_cpmk) agar tidak terulang lintas TA
                $uniqueSubs = $rawSubs->unique(function($item) {
                    return $item->id_matkul . '_' . strtolower(trim($item->kode_sub_cpmk));
                });

                $mkGroups = [];
                $groupedByMk = $uniqueSubs->groupBy('id_matkul');

                foreach ($groupedByMk as $mkId => $subsInMk) {
                    $firstSub = $subsInMk->first();
                    $mkObj = $firstSub->matkuls;
                    $kmObj = $kmByMatkulId[$mkId] ?? null;
                    $sem = $kmObj ? $kmObj->semester : ($kmSemesterMap[$mkObj->kode_mk ?? ''] ?? ($mkObj ? $mkObj->semester : 1));
                    $sks = $kmObj ? $kmObj->sks : ($mkObj ? $mkObj->sks : 3);
                    $mkName = $mkObj ? ($mkObj->kode_mk . ' - ' . $mkObj->nama_mk) : "MK ID #$mkId";
                    $kodeMk = $mkObj ? $mkObj->kode_mk : "MK-$mkId";

                    $subItems = [];
                    foreach ($subsInMk as $sub) {
                        $bobots = BobotAssesment::where('id_sub_cpmk', $sub->id)->pluck('id_assesment');
                        if ($bobots->isNotEmpty()) {
                            $subAvg = NilaiAssesment::whereIn('id_assesment', $bobots)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai');
                        } elseif ($sub->id_matkul) {
                            $assIds = Assesment::where('id_matkul', $sub->id_matkul)->pluck('id');
                            $subAvg = NilaiAssesment::whereIn('id_assesment', $assIds)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai');
                        } else {
                            $subAvg = null;
                        }

                        $subVal100 = $subAvg !== null ? round((float)$subAvg, 1) : null;
                        $rawSubBobot = (float)$sub->bobot;
                        $subBobotPct = round($rawSubBobot * ($rawSubBobot <= 1 ? 100 : 1), 1);

                        $subItems[] = [
                            'id' => $sub->id,
                            'kode' => $sub->kode_sub_cpmk ?: 'Sub-'.$sub->id,
                            'deskripsi' => $sub->deskripsi_subcpmk ?? $sub->deskripsi,
                            'mk' => $mkName,
                            'bobot' => $subBobotPct,
                            'nilai_100' => $subVal100,
                            'nilai_4' => $subVal100 !== null ? round($subVal100 / 25, 2) : null,
                            'status' => ($subVal100 === null) ? 'Belum Ada Data' : ($subVal100 >= 70 ? 'Tercapai' : 'Perlu Perbaikan'),
                            'badge' => ($subVal100 === null) ? 'badge-secondary' : ($subVal100 >= 70 ? 'badge-success' : 'badge-danger'),
                        ];
                    }

                    $mkGroups[] = [
                        'id_matkul' => $mkId,
                        'kode_mk' => $kodeMk,
                        'nama_mk' => $mkName,
                        'semester' => $sem,
                        'sks' => $sks,
                        'subs_count' => count($subItems),
                        'subs' => $subItems,
                    ];
                }

                $allSubVals = [];
                $allFlatSubs = [];
                foreach ($mkGroups as $g) {
                    foreach ($g['subs'] as $si) {
                        if ($si['nilai_100'] !== null) {
                            $allSubVals[] = $si['nilai_100'];
                        }
                        $allFlatSubs[] = $si;
                    }
                }
                $cpmkVal100 = !empty($allSubVals) ? round(array_sum($allSubVals) / count($allSubVals), 1) : null;
                $totalSubsCount = array_sum(array_column($mkGroups, 'subs_count'));

                $cplCpmkBreakdown[] = [
                    'id' => $cpmk->id,
                    'kode_cpmk' => $cpmk->kode_cpmk,
                    'deskripsi' => $cpmk->deskripsi_cpmk ?? $cpmk->deskripsi,
                    'bobot_thd_cpl' => $bobotCpmkPct,
                    'nilai_100' => $cpmkVal100,
                    'nilai_4' => $cpmkVal100 !== null ? round($cpmkVal100 / 25, 2) : null,
                    'status' => ($cpmkVal100 === null) ? 'Belum Ada Data' : ($cpmkVal100 >= 70 ? 'Tercapai' : 'Perlu Perbaikan'),
                    'badge' => ($cpmkVal100 === null) ? 'badge-secondary' : ($cpmkVal100 >= 70 ? 'badge-success' : 'badge-danger'),
                    'total_subs_count' => $totalSubsCount > 0 ? $totalSubsCount : 1,
                    'has_subs' => $totalSubsCount > 0,
                    'mk_groups' => $mkGroups,
                    'subs' => $allFlatSubs,
                ];
            }
        }

        // 8B. Analisis Mandiri CPMK (TAB 5)
        $cpmkQuery = CPMK::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cpmkQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $cpmkList = $cpmkQuery->get();
        if ($cpmkList->isEmpty()) {
            $cpmkList = CPMK::where('program_id', $selectedProdi)->get();
        }

        $cpmkAttainmentList = [];
        $cpmkRadarLabels = [];
        $cpmkRadarData = [];

        foreach ($cpmkList as $cpmk) {
            $cplIds = CPMKCPL::where('id_cpmk', $cpmk->id)->pluck('id_cpl')->toArray();
            $mappedCpls = $cpls->whereIn('id', $cplIds);
            $cplCodes = $mappedCpls->map(fn($c) => $c->kode_cpl ?: 'CPL-'.$c->id)->toArray();

            $subs = SubCPMK::where('id_cpmk', $cpmk->id)->get();
            $subCount = $subs->count();
            $mkIds = $subs->pluck('id_matkul')->filter()->unique()->toArray();
            if (empty($mkIds)) {
                $mkIds = MKCPMK::where('id_cpmk', $cpmk->id)->pluck('id_mk')->toArray();
            }

            $assIds = Assesment::whereIn('id_matkul', $mkIds)->pluck('id');
            $cpmkAvg = ($assIds->isNotEmpty() && $studentNims->isNotEmpty())
                ? NilaiAssesment::whereIn('id_assesment', $assIds)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai')
                : null;

            $val100 = $cpmkAvg !== null ? round((float)$cpmkAvg, 1) : null;
            $val4 = $val100 !== null ? round($val100 / 25, 2) : null;

            $status = ($val100 === null) ? 'Belum Ada Data' : ($val100 >= 70 ? 'Tercapai' : 'Perlu Perbaikan');
            $badge = ($val100 === null) ? 'badge-secondary' : ($val100 >= 70 ? 'badge-success' : 'badge-danger');

            $cpmkAttainmentList[] = [
                'id' => $cpmk->id,
                'kode_cpmk' => $cpmk->kode_cpmk,
                'deskripsi' => $cpmk->deskripsi_cpmk ?? $cpmk->deskripsi,
                'cpl_codes' => $cplCodes,
                'sub_count' => $subCount,
                'nilai_100' => $val100,
                'nilai_4' => $val4,
                'status' => $status,
                'badge' => $badge,
            ];

            if ($val100 !== null) {
                $cpmkRadarLabels[] = $cpmk->kode_cpmk ?: 'CPMK-'.$cpmk->id;
                $cpmkRadarData[] = $skalaMode === '4' ? $val4 : $val100;
            }
        }

        // 8C. Analisis Mandiri Sub-CPMK (TAB 6)
        $selectedSubMkId = $request->get('id_sub_mk', 'all');
        $subCpmkQuery = SubCPMK::where('program_id', $selectedProdi)->with(['cpmks', 'matkuls']);
        if ($kurikulumObj) {
            $subCpmkQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        if ($selectedSubMkId !== 'all') {
            $subCpmkQuery->where('id_matkul', $selectedSubMkId);
        }
        $subCpmkList = $subCpmkQuery->get();
        if ($subCpmkList->isEmpty() && $selectedSubMkId === 'all') {
            $subCpmkList = SubCPMK::where('program_id', $selectedProdi)->with(['cpmks', 'matkuls'])->get();
        }

        $subCpmkAttainmentList = [];
        $subCpmkChartLabels = [];
        $subCpmkChartData = [];
        $subCpmkHierarchical = [];

        // Kelompokkan Sub-CPMK secara berjenjang: Mata Kuliah -> CPMK Induk -> Sub-CPMK (Format Sheet SubCPMK-CPMK Excel)
        $groupedByMk = $subCpmkList->groupBy('id_matkul');

        foreach ($groupedByMk as $mkId => $subsInMk) {
            $firstSub = $subsInMk->first();
            $mk = $firstSub->matkuls;
            $sem = $kmSemesterMap[$mk->kode_mk ?? ''] ?? ($mk->semester ?? '-');
            $sks = $mk->sks ?? 2;
            $mkName = $mk ? "{$mk->kode_mk} - {$mk->nama_mk}" : "Mata Kuliah #{$mkId}";

            $cpmkGroups = [];
            foreach ($subsInMk->groupBy('id_cpmk') as $cpmkId => $subList) {
                $cpmk = $subList->first()->cpmks;
                $kodeCpmk = $cpmk ? ($cpmk->kode_cpmk ?: 'CPMK-'.$cpmk->id) : 'CPMK-'.$cpmkId;

                // Bobot CPMK terhadap MK (dari matriks MK-CPMK)
                $rawCpmkBobot = \DB::table('mk_cpmk')
                    ->where('id_mk', $mkId)
                    ->where('id_cpmk', $cpmkId)
                    ->value('bobot');
                if ($rawCpmkBobot !== null) {
                    $cpmkBobotPct = round((float)$rawCpmkBobot * ($rawCpmkBobot <= 1 ? 100 : 1), 1);
                } else {
                    $cpmkBobotPct = 100 / max(1, $subsInMk->groupBy('id_cpmk')->count());
                    $cpmkBobotPct = round($cpmkBobotPct, 1);
                }

                $items = [];
                $uniqueSubList = $subList->unique(function($item) {
                    return strtolower(trim($item->kode_sub_cpmk));
                });

                foreach ($uniqueSubList as $sub) {
                    $matchingSubIds = $subList->filter(function($it) use ($sub) {
                        return strtolower(trim($it->kode_sub_cpmk)) === strtolower(trim($sub->kode_sub_cpmk));
                    })->pluck('id')->toArray();

                    $bobots = BobotAssesment::whereIn('id_sub_cpmk', $matchingSubIds)->pluck('id_assesment');
                    if ($bobots->isNotEmpty()) {
                        $subAvg = NilaiAssesment::whereIn('id_assesment', $bobots)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai');
                    } elseif ($sub->id_matkul) {
                        $assIds = Assesment::where('id_matkul', $sub->id_matkul)->pluck('id');
                        $subAvg = NilaiAssesment::whereIn('id_assesment', $assIds)->whereIn('nim', $studentNims)->whereNotNull('nilai')->avg('nilai');
                    } else {
                        $subAvg = null;
                    }

                    $val100 = $subAvg !== null ? round((float)$subAvg, 1) : null;
                    $val4 = $val100 !== null ? round($val100 / 25, 2) : null;

                    $status = ($val100 === null) ? 'Belum Ada Data' : ($val100 >= 70 ? 'Tercapai' : 'Perlu Perbaikan');
                    $badge = ($val100 === null) ? 'badge-secondary' : ($val100 >= 70 ? 'badge-success' : 'badge-danger');

                    $rawSubBobot = (float)$sub->bobot;
                    $subBobotPct = round($rawSubBobot * ($rawSubBobot <= 1 ? 100 : 1), 1);
                    $bobotThdMk = round(($cpmkBobotPct * $subBobotPct) / 100, 2);

                    $subItemData = [
                        'id' => $sub->id,
                        'kode_sub_cpmk' => $sub->kode_sub_cpmk ?: 'Sub-'.$sub->id,
                        'deskripsi' => $sub->deskripsi_subcpmk ?? $sub->deskripsi,
                        'kode_cpmk' => $kodeCpmk,
                        'nama_mk' => $mkName,
                        'bobot_cpmk' => $cpmkBobotPct,
                        'bobot_thd_cpmk' => $subBobotPct,
                        'bobot_thd_mk' => $bobotThdMk,
                        'bobot' => $subBobotPct,
                        'nilai_100' => $val100,
                        'nilai_4' => $val4,
                        'status' => $status,
                        'badge' => $badge,
                    ];

                    $items[] = $subItemData;
                    $subCpmkAttainmentList[] = $subItemData;

                    if ($val100 !== null && count($subCpmkChartLabels) < 15) {
                        $subCpmkChartLabels[] = $sub->kode_sub_cpmk ?: 'Sub-'.$sub->id;
                        $subCpmkChartData[] = $skalaMode === '4' ? $val4 : $val100;
                    }
                }

                $cpmkGroups[] = [
                    'cpmk_id' => $cpmkId,
                    'kode_cpmk' => $kodeCpmk,
                    'bobot_cpmk' => $cpmkBobotPct,
                    'sub_items' => $items,
                    'count' => count($items),
                ];
            }

            $totalSubsInThisMk = array_sum(array_column($cpmkGroups, 'count'));

            $subCpmkHierarchical[] = [
                'mk_id' => $mkId,
                'semester' => $sem,
                'nama_mk' => $mkName,
                'sks' => $sks,
                'total_count' => $totalSubsInThisMk,
                'cpmk_groups' => $cpmkGroups,
            ];
        }

        // 9. Analisis Berdasarkan Mahasiswa (TAB 7)
        $selectedNim = $request->get('nim');
        if ($selectedNim && $students->where('nim', $selectedNim)->isNotEmpty()) {
            $selectedStudent = $students->firstWhere('nim', $selectedNim);
        } else {
            $selectedStudent = $students->first();
            $selectedNim = $selectedStudent->nim ?? null;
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
                    $rawTargetMks  = $mkIdsFromCpmk->merge($mkIdsDirect)->unique();
                    $targetCplMks  = [];
                    foreach ($rawTargetMks as $tId) {
                        $targetCplMks[] = $tId;
                        if (isset($kmMatkulIdMap[$tId])) {
                            $targetCplMks[] = $kmMatkulIdMap[$tId];
                        }
                    }
                    $targetCplMks = array_unique($targetCplMks);
                    $assIds       = Assesment::whereIn('id_matkul', $targetCplMks)->pluck('id');
                    
                    $val100 = $assIds->isNotEmpty() 
                        ? NilaiAssesment::whereIn('id_assesment', $assIds)->where('nim', $selectedNim)->whereNotNull('nilai')->avg('nilai')
                        : null;
                }

                if ($val100 !== null) {
                    $studentRadarLabels[] = $cplCode;
                    $studentRadarData[]   = $skalaMode === '4' ? round($val100 / 25, 2) : round($val100, 1);
                } else {
                    $studentRadarLabels[] = $cplCode;
                    $studentRadarData[]   = null;
                }
            }
        }

        // 10. Analisis Berdasarkan Dosen (TAB 6)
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
            $dmkStudentGrades = NilaiAssesment::whereIn('id_assesment', $assIds)
                ->whereNotNull('nilai')
                ->get()
                ->groupBy('nim')
                ->map(function($rows) {
                    return round($rows->avg('nilai'), 2);
                });

            if ($dmkStudentGrades->isNotEmpty()) {
                $sb = $dmkStudentGrades->filter(fn($v) => $v >= 80)->count();
                $b  = $dmkStudentGrades->filter(fn($v) => $v >= 70 && $v < 80)->count();
                $c  = $dmkStudentGrades->filter(fn($v) => $v >= 60 && $v < 70)->count();
                $k  = $dmkStudentGrades->filter(fn($v) => $v < 60)->count();
                $avgSc = round($dmkStudentGrades->avg(), 2);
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

        // 11. Evaluasi Ketercapaian Profil Lulusan (PL)
        $plQuery = PL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $plQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $pls = $plQuery->get();
        $plAttainment = [];

        foreach ($pls as $pl) {
            $plCplQuery = CPLPL::where('id_pl', $pl->id);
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

                $cplAvg = $tahunanAvgPerCpl[$cplId] ?? null;
                if ($cplAvg !== null && $weight > 0) {
                    $totalPlScore += ($cplAvg * $weight);
                    $totalPlWeight += $weight;
                }
            }

            $plScore100 = $totalPlWeight > 0 ? round($totalPlScore / $totalPlWeight, 2) : null;
            $plScore4   = $plScore100 !== null ? round($plScore100 / 25, 2) : null;
            $targetMin  = $skalaMode === '4' ? 3.00 : 70.0;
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

        $standarMinimum = $skalaMode === '4' ? '3.0' : '70.0';

        // 12. Executive Summary Metrics (KPI Cards)
        $validCplScores = array_filter($tahunanAvgPerCpl, fn($v) => $v !== null);
        $kpiOverallAvg100 = !empty($validCplScores) ? round(array_sum($validCplScores) / count($validCplScores), 2) : null;
        $kpiOverallAvg4   = $kpiOverallAvg100 !== null ? round($kpiOverallAvg100 / 25, 2) : null;

        $standarThreshold100 = 70.0;
        $kpiCplTercapaiCount = 0;
        $kpiCplPriorityCount = 0;
        foreach ($validCplScores as $score) {
            if ($score >= $standarThreshold100) {
                $kpiCplTercapaiCount++;
            } else {
                $kpiCplPriorityCount++;
            }
        }
        $kpiTotalCpl = $cpls->count();

        $kpiTotalAssessments = NilaiAssesment::where('program_id', $selectedProdi)->whereNotNull('nilai')->count();
        $kpiTotalStudentsWithScores = NilaiAssesment::where('program_id', $selectedProdi)->whereNotNull('nilai')->distinct('nim')->count('nim');

        // Identitas Lembaga Resmi USH untuk Dokumen SKPI
        $fthbProdis = [24, 26, 31, 32];
        $fakultasName = in_array((int)$selectedProdi, $fthbProdis)
            ? 'FAKULTAS TEKNOLOGI, HUKUM DAN BISNIS (FTHB)'
            : 'FAKULTAS ILMU TERAPAN DAN HUMANIORA (FITH)';

        $currentProdi = $allPrograms->where('ID_PRODI', $selectedProdi)->first() ?? Prodi::where('ID_PRODI', $selectedProdi)->first();
        $currentProdiName = $currentProdi ? $currentProdi->NAMA_PRODI : 'INFORMATIKA';

        return view('prodi.evaluasi_cpl.index', compact(
            'programs', 'selectedProdi', 'allPrograms', 'allFakultas', 'selectedFakultas', 'dekanFacultyInfo', 'userRole',
            'cpls', 'years', 'tahunanMatrix', 
            'tahunanAvgPerCpl', 'siklus1Years', 'siklus2Years', 'siklusMatrix', 'siklusSemesterMatrix',
            'matkuls', 'mkDistribution', 'overallSebaran', 'selectedMk', 'selectedMkId', 
            'selectedCpl', 'selectedCplId', 'radarCpmkLabels', 'radarCpmkData', 'cplCpmkBreakdown',
            'cpmkAttainmentList', 'cpmkRadarLabels', 'cpmkRadarData',
            'subCpmkAttainmentList', 'subCpmkChartLabels', 'subCpmkChartData', 'selectedSubMkId', 'subCpmkHierarchical',
            'students', 'selectedNim', 'selectedStudent', 'studentRadarLabels', 'studentRadarData',
            'dosens', 'selectedNip', 'selectedDosen', 'dosenMkDistribution', 'dosenRadarLabels', 'dosenRadarData',
            'pls', 'plAttainment',
            'standarMinimum', 'skalaMode', 'selectedTahunAkademik', 'selectedSemester', 'selectedAngkatan',
            'tahunAkademikList', 'activeTab', 'kurikulums', 'selectedKurikulum', 'kurikulumObj',
            'konsentrasiList', 'selectedKonsentrasi',
            'kpiOverallAvg100', 'kpiOverallAvg4', 'kpiCplTercapaiCount', 'kpiCplPriorityCount', 'kpiTotalCpl',
            'kpiTotalAssessments', 'kpiTotalStudentsWithScores', 'fakultasName', 'currentProdiName'
        ));
    }
}
