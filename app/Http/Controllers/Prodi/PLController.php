<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\PL;
use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PLController extends Controller
{
    public function index(Request $request)
    {
        $query = PL::with(['kurikulums', 'programs', 'cpl_pls.cpls']);

        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');
        $dekanProdiIds = [];

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $query->where('program_id', $prodiId);
            $selectedProdi = $prodiId;
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            if ($request->filled('program_id') && in_array($request->program_id, $dekanProdiIds)) {
                $query->where('program_id', $request->program_id);
                $selectedProdi = $request->program_id;
            } else {
                $query->whereIn('program_id', $dekanProdiIds);
                $selectedProdi = $request->get('program_id');
            }
        } elseif ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $response = Http::withToken($token)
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
                    \Log::error('Gagal mengambil mata kuliah dosen di PLController: ' . $e->getMessage());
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
                $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            }
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
            $query->whereIn('program_id', $prodiIds);
            $selectedProdi = $request->get('program_id');
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            if ($request->filled('program_id')) {
                $query->where('program_id', $request->program_id);
            }
            $selectedProdi = $request->get('program_id');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('kode_pl', 'like', "%{$search}%")
                  ->orWhere('jenis_pl', 'like', "%{$search}%")
                  ->orWhere('deskripsi_pl', 'like', "%{$search}%")
                  ->orWhere('capaian_pl', 'like', "%{$search}%");
            });
        }

        $kurikulumQuery = \App\Models\Kurikulum::query();
        if ($selectedProdi) {
            $kurikulumQuery->where('ID_PRODI', $selectedProdi);
        } elseif ((int)$userRole === 17 && !empty($dekanProdiIds)) {
            $kurikulumQuery->whereIn('ID_PRODI', $dekanProdiIds);
        }
        $kurikulums = $kurikulumQuery->get();

        $selectedKurikulum = $request->get('id_kurikulum');
        if ($selectedKurikulum && $kurikulums->isNotEmpty()) {
            $isValid = $kurikulums->contains(function($k) use ($selectedKurikulum) {
                return $k->id == $selectedKurikulum || $k->ID_KURIKULUM == $selectedKurikulum;
            });
            if (!$isValid) {
                $selectedKurikulum = $kurikulums->first()->id;
            }
        } elseif (!$request->has('id_kurikulum') && $kurikulums->isNotEmpty()) {
            $selectedKurikulum = $kurikulums->first()->id;
        } elseif ($kurikulums->isEmpty()) {
            $selectedKurikulum = null;
        }

        if ($selectedKurikulum) {
            $kur = \App\Models\Kurikulum::where('id', $selectedKurikulum)->orWhere('ID_KURIKULUM', $selectedKurikulum)->first();
            if ($kur) {
                $query->where(function($q) use ($kur) {
                    $q->where('id_kurikulum', $kur->id)->orWhere('id_kurikulum', $kur->ID_KURIKULUM);
                });
            }
        }

        $data = $query->orderBy('kode_pl')->get();

        // Calculate KPI Metrics for PL
        $kpiTotalPl = $data->count();
        $kpiProdiPl = $data->filter(function($item) {
            return strtolower($item->jenis_pl) === 'prodi';
        })->count();
        $kpiFakultasPl = $data->filter(function($item) {
            return in_array(strtolower($item->jenis_pl), ['fakultas', 'universitas']);
        })->count();
        $kpiMappedPl = $data->filter(function($item) {
            return $item->cpl_pls && $item->cpl_pls->count() > 0;
        })->count();

        $activeKurikulumName = null;
        if ($selectedKurikulum) {
            $activeKur = $kurikulums->first(function($k) use ($selectedKurikulum) {
                return $k->id == $selectedKurikulum || $k->ID_KURIKULUM == $selectedKurikulum;
            });
            $activeKurikulumName = $activeKur ? $activeKur->NAMA_KURIKULUM : null;
        }

        $activeProdiName = null;
        if ($selectedProdi && isset($programs)) {
            $activePr = $programs->first(function($p) use ($selectedProdi) {
                return $p->ID_PRODI == $selectedProdi;
            });
            $activeProdiName = $activePr ? $activePr->NAMA_PRODI : null;
        }

        return view('prodi.pl.index', compact(
            'data',
            'kurikulums',
            'selectedKurikulum',
            'programs',
            'selectedProdi',
            'kpiTotalPl',
            'kpiProdiPl',
            'kpiFakultasPl',
            'kpiMappedPl',
            'activeKurikulumName',
            'activeProdiName'
        ));
    }

    public function create(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $kurikulum = Kurikulum::where('ID_PRODI', $prodiId)->get();
            $program = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $program = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $program->pluck('ID_PRODI')->toArray();
            $kurikulum = Kurikulum::whereIn('ID_PRODI', $dekanProdiIds)->get();
        } else {
            $kurikulum = Kurikulum::all();
            $program = Prodi::where('ID_PRODI', '!=', 1)->get();
        }
        $selectedKurikulum = $request->get('id_kurikulum', $kurikulum->first()->id ?? null);
        return view('prodi.pl.create', compact('kurikulum', 'program', 'selectedKurikulum'));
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

        $request->validate([
            'kode_pl' => 'required|string|max:50',
            'jenis_pl' => 'required|string',
            'program_id' => 'required',
            'deskripsi_pl' => 'required|string',
            'capaian_pl' => 'required|string',
            'id_kurikulum' => 'required'
        ]);

        $saveData = $request->all();
        $saveData['tahun_akademik'] = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $saveData['semester'] = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

        PL::create($saveData);
        return redirect()->route('pl.index')->with('success', 'Data PL berhasil ditambahkan');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $pl = PL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $pl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        $kurikulum = Kurikulum::all();
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $program = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $program = Prodi::getFacultyProdisForDekan();
        } else {
            $program = Prodi::where('ID_PRODI', '!=', 1)->get();
        }
        return view('prodi.pl.edit', compact('pl', 'kurikulum', 'program'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $pl = PL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($pl->program_id != $prodiId || $request->program_id != $prodiId)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $request->validate([
            'kode_pl' => 'required|string|max:50',
            'jenis_pl' => 'required|string',
            'program_id' => 'required',
            'deskripsi_pl' => 'required|string',
            'capaian_pl' => 'required|string',
            'id_kurikulum' => 'required'
        ]);

        $pl->update($request->all());
        return redirect()->route('pl.index')->with('success', 'Data PL berhasil diupdate');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $pl = PL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $pl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $pl->delete();
        return redirect()->route('pl.index')->with('success', 'Data PL berhasil dihapus');
    }
}