<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\PL;
use App\Models\CPL;
use App\Models\Prodi;
use App\Models\Matkul;
use App\Models\Dosen;
use App\Models\DosenMatkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CPLController extends Controller
{
    public function index(Request $request)
    {
        $query = CPL::with(['pls', 'cplPls.pls', 'kurikulums', 'programs']);

        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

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

        $selectedProdi = $request->get('program_id');
        if (!$selectedProdi && isset($programs) && $programs->isNotEmpty()) {
            if ((int)$userRole === 17 || (in_array((int)$userRole, [4, 7]) && $prodiId)) {
                $selectedProdi = $programs->first()->ID_PRODI;
            }
        }

        $kurikulums = \App\Models\Kurikulum::when($selectedProdi, function($q) use ($selectedProdi) {
            $q->where('ID_PRODI', $selectedProdi);
        })->get();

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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('kode_cpl', 'like', "%{$search}%")
                  ->orWhere('deskripsi_cpl', 'like', "%{$search}%");
            });
        }

        // Calculate KPI Metrics for CPL (using scoped collection)
        $scopedAll = (clone $query)->get();
        $kpiTotalCpl = $scopedAll->count();
        $kpiMappedCpl = $scopedAll->filter(function($item) {
            return $item->cplPls && $item->cplPls->count() > 0;
        })->count();
        $kpiUnmappedCpl = $kpiTotalCpl - $kpiMappedCpl;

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

        $data = $query->orderBy('kode_cpl')->paginate(20)->appends($request->all());

        return view('prodi.cpl.index', compact(
            'data',
            'programs',
            'kurikulums',
            'selectedKurikulum',
            'selectedProdi',
            'kpiTotalCpl',
            'kpiMappedCpl',
            'kpiUnmappedCpl',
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
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
            $pl = PL::where('program_id', $prodiId)->get();
            $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $pl = PL::whereIn('program_id', $dekanProdiIds)->get();
            $kurikulums = \App\Models\Kurikulum::whereIn('ID_PRODI', $dekanProdiIds)->get();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
            $pl = PL::all();
            $kurikulums = \App\Models\Kurikulum::all();
        }
        $selectedKurikulum = $request->get('id_kurikulum', $kurikulums->first()->id ?? null);
        return view('prodi.cpl.create', compact('pl', 'programs', 'kurikulums', 'selectedKurikulum'));
    }

    public function getPLByProgram($program_id)
    {
        $pls = PL::where('program_id', $program_id)->get();
        return response()->json($pls);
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
            'kode_cpl'      => 'required|string|max:50',
            'id_pl'         => 'nullable',
            'program_id'    => 'required',
            'deskripsi_cpl' => 'required|string'
        ]);

        $data = $request->all();
        if (!$request->filled('id_pl')) {
            $data['id_pl'] = null;
        }
        $pl = $request->filled('id_pl') ? PL::find($request->id_pl) : null;
        if ($request->filled('id_kurikulum')) {
            $data['id_kurikulum'] = $request->id_kurikulum;
        } elseif ($pl) {
            $data['id_kurikulum'] = $pl->id_kurikulum;
        }
        $data['tahun_akademik'] = $request->input('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $data['semester'] = $request->input('semester') ?: \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');

        CPL::create($data);
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil ditambahkan');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit data prodi ini.');
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $programs = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }
        $pl = PL::where('program_id', $cpl->program_id)->get();
        $kurikulums = \App\Models\Kurikulum::where('ID_PRODI', $cpl->program_id)->get();
        return view('prodi.cpl.edit', compact('cpl', 'programs', 'pl', 'kurikulums'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($cpl->program_id != $prodiId || $request->program_id != $prodiId)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui data prodi ini.');
        }

        $request->validate([
            'kode_cpl'      => 'required|string|max:50',
            'id_pl'         => 'nullable',
            'program_id'    => 'required',
            'deskripsi_cpl' => 'required|string'
        ]);

        $data = $request->all();
        if (!$request->filled('id_pl')) {
            $data['id_pl'] = null;
        }
        $pl = $request->filled('id_pl') ? PL::find($request->id_pl) : null;
        if ($request->filled('id_kurikulum')) {
            $data['id_kurikulum'] = $request->id_kurikulum;
        } elseif ($pl) {
            $data['id_kurikulum'] = $pl->id_kurikulum;
        }

        $cpl->update($data);
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil diupdate');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $cpl = CPL::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $cpl->program_id != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data prodi ini.');
        }

        $cpl->delete();
        return redirect()->route('cpl.index')->with('success', 'Data CPL berhasil dihapus');
    }
}