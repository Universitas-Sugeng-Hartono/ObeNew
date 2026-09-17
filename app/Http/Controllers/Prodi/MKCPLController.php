<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\CPL;
use App\Models\Kurikulum;
use App\Models\Matkul;
use App\Models\MKCPL;
use App\Models\Prodi;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * MKCPLController
 *
 * Mengelola matriks bobot langsung Mata Kuliah → CPL.
 * Sesuai Sheet "MK-CPL" pada Excel Pembobotan OBE USH.
 *
 * Aturan OBE: SUM(bobot CPL per baris MK) = 1.00 (100%)
 * Data ini digunakan oleh kalkulasi "CPL Studi 100%" (normalisasi berbasis SKS).
 */
class MKCPLController extends Controller
{
    // ─── INDEX ────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $userRole = (int) session('siakad_user_role');
        $prodiId  = session('siakad_user_prodi_id');

        // Tentukan daftar prodi yang bisa diakses
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs      = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ($userRole === 17) {
            $programs      = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
            if (!in_array($selectedProdi, $dekanProdiIds)) {
                $selectedProdi = $programs->first()->ID_PRODI ?? null;
            }
        } else {
            $programs      = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id', $programs->first()->ID_PRODI ?? null);
        }

        if ($request->filled('program_id') && !in_array($userRole, [4, 7])) {
            if ($userRole === 17) {
                if (in_array($request->program_id, $dekanProdiIds)) {
                    $selectedProdi = $request->program_id;
                }
            } else {
                $selectedProdi = $request->program_id;
            }
        }

        // Kurikulum
        $kurikulums = Kurikulum::where('ID_PRODI', $selectedProdi)->get();
        $selectedKurikulum = $request->get('id_kurikulum');
        if (!$selectedKurikulum && $kurikulums->isNotEmpty()) {
            $selectedKurikulum = $kurikulums->first()->id;
        }

        $kurikulumObj = null;
        if ($selectedKurikulum) {
            $kurikulumObj = Kurikulum::where('id', $selectedKurikulum)
                ->orWhere('ID_KURIKULUM', $selectedKurikulum)
                ->first();
        }

        // CPL untuk prodi ini
        $cplQuery = CPL::where('program_id', $selectedProdi);
        if ($kurikulumObj) {
            $cplQuery->where(function ($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        }
        $cpls = $cplQuery->orderBy('kode_cpl')->get();

        // Mata Kuliah untuk prodi dan kurikulum ini (utamakan dari KurikulumMatkul)
        $matkuls = collect();
        if ($kurikulumObj) {
            $matkuls = \App\Models\KurikulumMatkul::where('id_kurikulum', $kurikulumObj->id)
                ->where('id_prodi', $selectedProdi)
                ->orderBy('semester')
                ->orderBy('kode_mk')
                ->get();
        }

        if ($matkuls->isEmpty()) {
            $matkulQuery = Matkul::where('id_prodi', $selectedProdi);
            if ($kurikulumObj) {
                $matkulQuery->where(function ($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM)
                      ->orWhereNull('id_kurikulum');
                });
            }
            $matkuls = $matkulQuery->orderBy('semester')->orderBy('nama_mk')->get();
        }

        // Bangun matriks: $matrix[id_mk][id_cpl] = bobot
        $matrix   = [];
        $mkTotals = []; // total bobot per MK (seharusnya = 1.00)

        $cplIds = $cpls->pluck('id')->toArray();
        $mkIds  = $matkuls->pluck('id')->toArray();
        $matkulSiakadIds = $matkuls->pluck('id_matkul')->filter()->toArray();
        $allMkIds = array_unique(array_merge($mkIds, $matkulSiakadIds));

        if (!empty($cplIds) && !empty($allMkIds)) {
            $mkCplQuery = MKCPL::where('program_id', $selectedProdi)
                ->whereIn('id_mk', $allMkIds)
                ->whereIn('id_cpl', $cplIds);
            if ($kurikulumObj) {
                $mkCplQuery->where(function ($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
                });
            }
            $mappings = $mkCplQuery->get();

            foreach ($mappings as $m) {
                $matrix[$m->id_mk][$m->id_cpl] = (float) $m->bobot;
            }

            foreach ($matkuls as $mk) {
                $mkTotal = 0;
                foreach ($cpls as $cpl) {
                    $b = $matrix[$mk->id][$cpl->id] ?? ($mk->id_matkul ? ($matrix[$mk->id_matkul][$cpl->id] ?? null) : null);
                    if ($b !== null) {
                        $matrix[$mk->id][$cpl->id] = (float) $b;
                        $mkTotal += (float) $b;
                    }
                }
                $mkTotals[$mk->id] = $mkTotal;
            }
        }

        // ── Hitung CPL Studi 100% (Normalisasi berbasis SKS per Kolom CPL) ──────
        $rawScoreMatrix = [];
        $totalCplScores = [];
        $cplStudiMatrix = [];

        foreach ($matkuls as $mk) {
            $sks = (float) ($mk->sks ?? 0);
            foreach ($cpls as $cpl) {
                $bobot    = $matrix[$mk->id][$cpl->id] ?? 0;
                $bobotDec = ($bobot > 1.0) ? $bobot / 100.0 : (float) $bobot;

                $rawScore = $sks * $bobotDec;
                $rawScoreMatrix[$mk->id][$cpl->id] = $rawScore;
                $totalCplScores[$cpl->id] = ($totalCplScores[$cpl->id] ?? 0) + $rawScore;
            }
        }

        foreach ($matkuls as $mk) {
            foreach ($cpls as $cpl) {
                $rawScore    = $rawScoreMatrix[$mk->id][$cpl->id] ?? 0;
                $totalForCpl = $totalCplScores[$cpl->id] ?? 0;

                if ($totalForCpl > 0) {
                    $cplStudiMatrix[$mk->id][$cpl->id] = ($rawScore / $totalForCpl) * 100.0;
                } else {
                    $cplStudiMatrix[$mk->id][$cpl->id] = 0.0;
                }
            }
        }

        return view('prodi.mkcpl.index', compact(
            'programs',
            'selectedProdi',
            'kurikulums',
            'selectedKurikulum',
            'cpls',
            'matkuls',
            'matrix',
            'mkTotals',
            'rawScoreMatrix',
            'totalCplScores',
            'cplStudiMatrix'
        ));
    }

    // ─── STORE MATRIX ─────────────────────────────────────────────────────────

    /**
     * Simpan matriks MK × CPL.
     * Validasi: SUM(bobot per MK) tidak boleh > 1.00 (100%)
     */
    public function storeMatrix(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole    = (int) session('siakad_user_role');
        $prodiId     = session('siakad_user_prodi_id');
        $programId   = $request->input('program_id');
        $idKurikulum = $request->input('id_kurikulum');

        if (in_array($userRole, [4, 7]) && $prodiId && $programId != $prodiId) {
            abort(403, 'Anda hanya dapat mengelola matriks prodi Anda sendiri.');
        }

        $matrix = $request->input('matrix', []);

        // ── Validasi server-side: SUM bobot per MK ≤ 1.00 ──────────────────
        $mkTotals = [];
        foreach ($matrix as $mkId => $cplWeights) {
            foreach ($cplWeights as $cplId => $val) {
                if ($val !== '' && $val !== null) {
                    $bobotVal = (float) str_replace(',', '.', $val);
                    // Auto-normalize: jika input dalam format persen (> 1), bagi 100
                    if ($bobotVal > 1 && $bobotVal <= 100) {
                        $bobotVal = $bobotVal / 100;
                    }
                    if ($bobotVal > 0) {
                        $mkTotals[$mkId] = ($mkTotals[$mkId] ?? 0) + $bobotVal;
                    }
                }
            }
        }

        foreach ($mkTotals as $mkId => $total) {
            $totalRounded = round($total, 4);
            if ($totalRounded > 1.0001) {
                $mk     = Matkul::find($mkId);
                $namaMk = $mk ? ($mk->nama_mk ?? 'MK') : "MK ID {$mkId}";
                $pct    = number_format($total * 100, 1, ',', '.');
                return redirect()->back()
                    ->with('error', "Gagal menyimpan: Total bobot CPL untuk mata kuliah \"{$namaMk}\" adalah {$pct}%, melebihi batas 100%. Silakan periksa kembali.")
                    ->withInput();
            }
        }

        // ── Resolve kurikulum ────────────────────────────────────────────────
        $kurikulumObj    = null;
        $kurikulumIdVal  = null;
        if ($idKurikulum) {
            $kurikulumObj   = Kurikulum::where('id', $idKurikulum)->orWhere('ID_KURIKULUM', $idKurikulum)->first();
            $kurikulumIdVal = $kurikulumObj ? $kurikulumObj->id : null;
        }

        $activeTa  = $request->input('tahun_akademik') ?: Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $activeSem = $request->input('semester') ?: Setting::getByKey('aktif_semester', 'Ganjil');

        // ── Simpan ke database ───────────────────────────────────────────────
        foreach ($matrix as $mkId => $cplWeights) {
            foreach ($cplWeights as $cplId => $val) {
                if ($val !== '' && $val !== null) {
                    $bobotVal = (float) str_replace(',', '.', $val);
                    // Auto-normalize
                    if ($bobotVal > 1 && $bobotVal <= 100) {
                        $bobotVal = $bobotVal / 100;
                    }

                    if ($bobotVal > 0) {
                        MKCPL::updateOrCreate(
                            [
                                'id_mk'        => $mkId,
                                'id_cpl'       => $cplId,
                                'program_id'   => $programId,
                                'id_kurikulum' => $kurikulumIdVal,
                            ],
                            [
                                'bobot'          => round($bobotVal, 4),
                                'tahun_akademik' => $activeTa,
                                'semester'       => $activeSem,
                            ]
                        );
                    } else {
                        // Hapus entri jika bobot di-nol-kan
                        $delQ = MKCPL::where('id_mk', $mkId)
                            ->where('id_cpl', $cplId)
                            ->where('program_id', $programId);
                        if ($kurikulumIdVal) {
                            $delQ->where('id_kurikulum', $kurikulumIdVal);
                        }
                        $delQ->delete();
                    }
                } else {
                    // Kosong → hapus
                    $delQ = MKCPL::where('id_mk', $mkId)
                        ->where('id_cpl', $cplId)
                        ->where('program_id', $programId);
                    if ($kurikulumIdVal) {
                        $delQ->where('id_kurikulum', $kurikulumIdVal);
                    }
                    $delQ->delete();
                }
            }
        }

        return redirect()->route('mkcpl.index', array_filter([
            'program_id'   => $programId,
            'id_kurikulum' => $idKurikulum,
        ]))->with('success', 'Matriks Pemetaan MK ke CPL berhasil disimpan.');
    }

    // ─── COPY MATRIX ──────────────────────────────────────────────────────────

    /**
     * Salin matriks MK-CPL dari kurikulum / periode lain.
     */
    public function copyMatrix(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $request->validate([
            'program_id'         => 'required',
            'id_kurikulum_tujuan' => 'required',
            'id_kurikulum_sumber' => 'required',
        ]);

        $programId         = $request->program_id;
        $kurikulumSumber   = $request->id_kurikulum_sumber;
        $kurikulumTujuan   = $request->id_kurikulum_tujuan;
        $activeTa          = Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $activeSem         = Setting::getByKey('aktif_semester', 'Ganjil');

        $sumberObj = Kurikulum::where('id', $kurikulumSumber)->orWhere('ID_KURIKULUM', $kurikulumSumber)->first();
        $tujuanObj = Kurikulum::where('id', $kurikulumTujuan)->orWhere('ID_KURIKULUM', $kurikulumTujuan)->first();

        if (!$sumberObj || !$tujuanObj) {
            return redirect()->back()->with('error', 'Kurikulum sumber atau tujuan tidak ditemukan.');
        }

        $sourceMappings = MKCPL::where('program_id', $programId)
            ->where(function ($q) use ($sumberObj) {
                $q->where('id_kurikulum', $sumberObj->id)
                  ->orWhere('id_kurikulum', $sumberObj->ID_KURIKULUM);
            })
            ->get();

        if ($sourceMappings->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data MK-CPL pada kurikulum sumber.');
        }

        $copied = 0;
        foreach ($sourceMappings as $src) {
            MKCPL::updateOrCreate(
                [
                    'id_mk'        => $src->id_mk,
                    'id_cpl'       => $src->id_cpl,
                    'program_id'   => $programId,
                    'id_kurikulum' => $tujuanObj->id,
                ],
                [
                    'bobot'          => $src->bobot,
                    'tahun_akademik' => $activeTa,
                    'semester'       => $activeSem,
                ]
            );
            $copied++;
        }

        return redirect()->route('mkcpl.index', [
            'program_id'   => $programId,
            'id_kurikulum' => $kurikulumTujuan,
        ])->with('success', "Berhasil menyalin {$copied} data MK-CPL dari kurikulum sumber.");
    }

    // ─── AJAX: Ambil MK Berdasarkan Prodi ────────────────────────────────────

    public function getMatkulByProdi(Request $request, $programId)
    {
        $userRole = (int) session('siakad_user_role');
        $prodiId  = session('siakad_user_prodi_id');

        if (in_array($userRole, [4, 7]) && $prodiId && $programId != $prodiId) {
            return response()->json([]);
        }

        $idKurikulum = $request->get('id_kurikulum');
        if ($idKurikulum) {
            $kur = Kurikulum::where('id', $idKurikulum)->orWhere('ID_KURIKULUM', $idKurikulum)->first();
            if ($kur) {
                $kms = \App\Models\KurikulumMatkul::where('id_kurikulum', $kur->id)
                    ->where('id_prodi', $programId)
                    ->orderBy('semester')
                    ->orderBy('kode_mk')
                    ->get(['id', 'kode_mk', 'nama_mk', 'sks', 'semester']);
                if ($kms->isNotEmpty()) {
                    return response()->json($kms);
                }
            }
        }

        $matkuls = Matkul::where('id_prodi', $programId)
            ->orderBy('semester')
            ->orderBy('nama_mk')
            ->get(['id', 'kode_mk', 'nama_mk', 'sks', 'semester']);

        return response()->json($matkuls);
    }

    // ─── AJAX: Data matriks per prodi+kurikulum ───────────────────────────────

    public function getMatrixData(Request $request)
    {
        $programId   = $request->program_id;
        $kurikulumId = $request->id_kurikulum;

        $cplIds = CPL::where('program_id', $programId)->pluck('id');
        $mkIds  = Matkul::where('id_prodi', $programId)->pluck('id');

        $query = MKCPL::where('program_id', $programId)
            ->whereIn('id_mk', $mkIds)
            ->whereIn('id_cpl', $cplIds);

        if ($kurikulumId) {
            $kur = Kurikulum::where('id', $kurikulumId)->orWhere('ID_KURIKULUM', $kurikulumId)->first();
            if ($kur) {
                $query->where(function ($q) use ($kur) {
                    $q->where('id_kurikulum', $kur->id)
                      ->orWhere('id_kurikulum', $kur->ID_KURIKULUM);
                });
            }
        }

        $matrix = [];
        foreach ($query->get() as $m) {
            $matrix[$m->id_mk][$m->id_cpl] = (float) $m->bobot;
        }

        return response()->json(['matrix' => $matrix]);
    }

    // ─── Standard Resource stubs (tidak dipakai secara langsung) ──────────────

    public function create()        { return redirect()->route('mkcpl.index'); }
    public function store(Request $r) { return redirect()->route('mkcpl.index'); }
    public function show($id)       { return redirect()->route('mkcpl.index'); }
    public function edit($id)       { return redirect()->route('mkcpl.index'); }
    public function update(Request $r, $id) { return redirect()->route('mkcpl.index'); }
    public function destroy($id)    { return redirect()->route('mkcpl.index'); }
}
