<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\PL;
use App\Models\CPL;
use App\Models\CPLPL;
use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPLPLController extends Controller
{
    public function index(Request $request)
    {
        $userRole = (int)session('siakad_user_role');
        $token    = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId  = session('siakad_user_prodi_id');

        $selectedProdi = $request->get('program_id');
        if (in_array($userRole, [4, 7]) && $prodiId) {
            $selectedProdi = $prodiId;
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ($userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $selectedProdi = ($selectedProdi && in_array($selectedProdi, $dekanProdiIds)) ? $selectedProdi : null;
        } elseif ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting    = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester'     => $semesterSetting
                        ]);

                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen di CPLPLController: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            $prodiIds = [];
            if (!empty($taughtMatkuls)) {
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            $selectedProdi = ($selectedProdi && in_array($selectedProdi, $prodiIds)) ? $selectedProdi : null;
            if (!$selectedProdi && count($programs) === 1) {
                $selectedProdi = $programs->first()->ID_PRODI;
            }
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id') ?: null;
        }

        if ($selectedProdi) {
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

            // Get PL list
            $plQuery = PL::query();
            $plQuery->where('program_id', $selectedProdi);
            if ($kurikulumObj) {
                $plQuery->where(function($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
                });
            }
            $pls = $plQuery->orderBy('kode_pl')->get();

            // Get CPL list
            $cplQuery = CPL::query();
            $cplQuery->where('program_id', $selectedProdi);
            if ($kurikulumObj) {
                $cplQuery->where(function($q) use ($kurikulumObj) {
                    $q->where('id_kurikulum', $kurikulumObj->id)
                      ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
                });
            }
            $cpls = $cplQuery->orderBy('kode_cpl')->get();

            // Get Matrix mappings
            $cplIds = $cpls->pluck('id')->toArray();
            $plIds = $pls->pluck('id')->toArray();
            $auditData = collect();
            $matrix = [];
            $plTotals = [];

            if (!empty($cplIds) && !empty($plIds)) {
                $mappingsQuery = CPLPL::with('pls', 'cpls');
                $mappingsQuery->where('program_id', $selectedProdi);
                $mappingsQuery->whereIn('id_cpl', $cplIds)->whereIn('id_pl', $plIds);
                $auditData = $mappingsQuery->get();

                foreach ($auditData as $m) {
                    $matrix[$m->id_cpl][$m->id_pl] = (float)$m->bobot;
                    if (!isset($plTotals[$m->id_pl])) {
                        $plTotals[$m->id_pl] = 0;
                    }
                    $plTotals[$m->id_pl] += (float)$m->bobot;
                }
            }
        } else {
            $kurikulums        = collect();
            $selectedKurikulum = null;
            $kurikulumObj      = null;
            $pls               = collect();
            $cpls              = collect();
            $auditData         = collect();
            $matrix            = [];
            $plTotals          = [];
        }

        $data = $pls;
        $aktifTahunAjaran = \App\Models\Setting::getByKey('aktif_tahun_ajaran', '2026/2027');
        $aktifSemester    = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
        $currentProdiObj  = $programs->where('ID_PRODI', $selectedProdi)->first();
        $currentProdiName = $currentProdiObj ? $currentProdiObj->NAMA_PRODI : 'Program Studi';

        return view('prodi.cplpl.index', compact(
            'data', 'auditData', 'pls', 'cpls', 'matrix', 'plTotals', 
            'selectedProdi', 'programs', 'kurikulums', 'selectedKurikulum',
            'kurikulumObj', 'aktifTahunAjaran', 'aktifSemester', 'currentProdiName'
        ));
    }

    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } else {
            $programs = Prodi::all();
        }
        return view('prodi.cplpl.create', compact('programs'));
    }

    public function getPLByProgram($program_id)
    {
        $pl = PL::where('program_id', $program_id)->get();
        return response()->json($pl);
    }

    public function getCPLByPL($pl_id)
    {
        $cpl = CPL::where('id_pl', $pl_id)->get();
        return response()->json($cpl);
    }

    public function storeMatrix(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole    = session('siakad_user_role');
        $prodiId     = session('siakad_user_prodi_id');
        $programId   = $request->input('program_id');
        $idKurikulum = $request->input('id_kurikulum');

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $programId != $prodiId) {
            abort(403, 'Anda hanya dapat mengelola matriks prodi Anda sendiri.');
        }

        $matrix = $request->input('matrix', []);

        // ── FIX 1: Auto-normalize & hitung total per PL ──────────────────────
        // Input bisa berupa desimal (0.25) atau persen (25) — keduanya diterima.
        // Nilai > 1 dan <= 100 dianggap persen dan akan dibagi 100 secara otomatis.
        $plTotals    = [];
        $normalized  = []; // matrix yang sudah dinormalisasi

        foreach ($matrix as $cplId => $plWeights) {
            foreach ($plWeights as $plId => $val) {
                if ($val !== '' && $val !== null) {
                    $raw = (float)str_replace(',', '.', $val);

                    // Auto-normalize: jika input dalam persen (> 1, <= 100), bagi 100
                    $bobotVal = ($raw > 1 && $raw <= 100) ? round($raw / 100, 4) : round($raw, 4);

                    $normalized[$cplId][$plId] = ($bobotVal > 0) ? $bobotVal : 0;

                    if ($bobotVal > 0) {
                        $plTotals[$plId] = ($plTotals[$plId] ?? 0) + $bobotVal;
                    }
                } else {
                    $normalized[$cplId][$plId] = 0;
                }
            }
        }

        // ── FIX 2: Validasi HARD STOP — tidak boleh melebihi 100% ────────────
        foreach ($plTotals as $plId => $total) {
            $totalRounded = round($total, 4);
            if ($totalRounded > 1.0001) {
                $pl     = PL::find($plId);
                $kodePl = $pl ? ($pl->kode_pl ?? 'PL') : "PL ID {$plId}";
                $pct    = number_format($total * 100, 2, ',', '.');
                return redirect()->back()
                    ->with('error', "Gagal menyimpan: Total bobot untuk Profil Lulusan '{$kodePl}' adalah {$pct}%, melebihi batas maksimal 100%. Silakan periksa kembali.")
                    ->withInput();
            }
        }

        // ── Resolve kurikulum ─────────────────────────────────────────────────
        $kurikulumObj   = null;
        $kurikulumIdVal = null;
        if ($idKurikulum) {
            $kurikulumObj   = \App\Models\Kurikulum::where('ID_KURIKULUM', $idKurikulum)->orWhere('id', $idKurikulum)->first();
            $kurikulumIdVal = $kurikulumObj ? $kurikulumObj->id : null;
        }

        $activeTa  = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $activeSem = $request->input('semester')       ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

        // ── FIX 3: Simpan nilai yang sudah dinormalisasi (selalu desimal) ─────
        foreach ($normalized as $cplId => $plWeights) {
            foreach ($plWeights as $plId => $bobotVal) {
                if ($bobotVal > 0) {
                    CPLPL::updateOrCreate(
                        [
                            'id_cpl'       => $cplId,
                            'id_pl'        => $plId,
                            'program_id'   => $programId,
                            'id_kurikulum' => $kurikulumIdVal,
                        ],
                        [
                            'bobot'          => $bobotVal,
                            'tahun_akademik' => $activeTa,
                            'semester'       => $activeSem,
                        ]
                    );
                } else {
                    // Bobot 0 atau kosong → hapus dari database
                    $delQuery = CPLPL::where('id_cpl', $cplId)
                        ->where('id_pl', $plId)
                        ->where('program_id', $programId);
                    if ($kurikulumIdVal) {
                        $delQuery->where('id_kurikulum', $kurikulumIdVal);
                    }
                    $delQuery->delete();
                }
            }
        }

        // ── FIX 2 (lanjutan): Warning jika ada PL yang totalnya < 100% ───────
        // Validasi HANYA untuk PL pada kurikulum yang sedang aktif dikelola di layar:
        $plQuery = PL::where('program_id', $programId);
        if ($kurikulumObj) {
            $plQuery->where(function($q) use ($kurikulumObj) {
                $q->where('id_kurikulum', $kurikulumObj->id)
                  ->orWhere('id_kurikulum', $kurikulumObj->ID_KURIKULUM);
            });
        } else {
            // Jika kurikulum all/tidak dispesifikasikan, cek hanya PL yang ada di dalam form matriks
            $submittedPlIds = [];
            foreach ($matrix as $cplId => $plWeights) {
                foreach ($plWeights as $plId => $v) {
                    $submittedPlIds[] = (int)$plId;
                }
            }
            $submittedPlIds = array_unique($submittedPlIds);
            if (!empty($submittedPlIds)) {
                $plQuery->whereIn('id', $submittedPlIds);
            }
        }

        $allPls         = $plQuery->get();
        $belumLengkap   = [];
        foreach ($allPls as $pl) {
            $total = round($plTotals[$pl->id] ?? 0, 4);
            if ($total < 0.9999 && $total > 0) {
                $pct            = number_format($total * 100, 1, ',', '.');
                $belumLengkap[] = "{$pl->kode_pl} ({$pct}%)";
            } elseif ($total == 0) {
                $belumLengkap[] = "{$pl->kode_pl} (0%)";
            }
        }

        $redirectRoute = redirect()->route('cplpl.index', array_filter([
            'program_id'   => $programId,
            'id_kurikulum' => $idKurikulum,
        ]));

        if (!empty($belumLengkap)) {
            return $redirectRoute->with(
                'warning',
                'Matriks berhasil disimpan. ⚠️ Namun beberapa PL belum mencapai 100%: '
                . implode(', ', $belumLengkap)
                . '. Lengkapi agar sesuai standar OBE.'
            );
        }

        return $redirectRoute->with('success', 'Matriks Pemetaan CPL ke Profil Lulusan (PL) berhasil disimpan. Semua PL telah mencapai 100%.');
    }

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->program_id != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        CPLPL::create($request->all());
        return redirect()->route('cplpl.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cplpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $pl = PL::where('program_id', $prodiId)->get();
            $cpl = CPL::where('program_id', $prodiId)->get();
        } else {
            $programs = Prodi::all();
            $pl = PL::all();
            $cpl = CPL::all();
        }
        return view('prodi.cplpl.edit', compact('cplpl', 'programs', 'pl', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cplpl->program_id != $prodiId || $request->program_id != $prodiId)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $cplpl->update($request->all());
        return redirect()->route('cplpl.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cplpl = CPLPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cplpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cplpl->delete();
        return redirect()->route('cplpl.index');
    }
}