<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Kurikulum;
use App\Models\Prodi;
use App\Models\Matkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DB;

class MataKuliahController extends Controller
{
    public function index(Request $request)
    {
        $token = session('siakad_token');
        $userRole = session('siakad_user_role');
        $dosenNip = session('siakad_user_nidn');
        $prodiId = session('siakad_user_prodi_id');

        $query = Matkul::with('prodis', 'kurikulums', 'kurikulumMatkul.kurikulum');
        
        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $query->where('id_prodi', $prodiId);
            $prodi = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ($userRole == 5) {
            $taughtMatkuls = [];
            if ($token) {
                try {
                    $tahunAjaranSetting = $request->get('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    
                    if ($request->filled('semester')) {
                        $semesterSetting = ((int)$request->get('semester') % 2 != 0) ? 'Ganjil' : 'Genap';
                    } else {
                        $semesterSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    }

                    $response = Http::withToken($token)
                        ->acceptJson()
                        ->get('http://127.0.0.1:8081/api/lecturer-courses', [
                            'tahun_ajaran' => $tahunAjaranSetting,
                            'semester' => $semesterSetting
                        ]);

                    $siakadCourses = [];
                    if ($response->successful()) {
                        $siakadCourses = $response->json('data') ?? [];
                    }

                    if (empty($siakadCourses)) {
                        $fallbackResp = Http::withToken($token)
                            ->acceptJson()
                            ->get('http://127.0.0.1:8081/api/lecturer-courses');
                        if ($fallbackResp->successful()) {
                            $siakadCourses = $fallbackResp->json('data') ?? [];
                        }
                    }

                    if (!empty($siakadCourses)) {
                        \App\Models\Matkul::syncTaughtCourses($siakadCourses);
                        $taughtMatkuls = array_column($siakadCourses, 'code');
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil mata kuliah dosen dari SIAKAD: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = \App\Models\DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            $query->whereIn('kode_mk', $taughtMatkuls);
            $prodiIds = Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->filter()->unique()->toArray();
            $prodi = Prodi::whereIn('ID_PRODI', $prodiIds)->get();

            if ($request->filled('id_prodi')) {
                $query->where('id_prodi', $request->id_prodi);
            }
        } elseif ((int)$userRole === 17) {
            $prodi = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $prodi->pluck('ID_PRODI')->toArray();
            if ($request->filled('id_prodi') && in_array($request->id_prodi, $dekanProdiIds)) {
                $query->where('id_prodi', $request->id_prodi);
            } else {
                $query->whereIn('id_prodi', $dekanProdiIds);
            }
        } else {
            $prodi = Prodi::where('ID_PRODI', '!=', 1)->get();
            if ($request->filled('id_prodi')) {
                $query->where('id_prodi', $request->id_prodi);
            }
        }

        if ($request->filled('id_kurikulum')) {
            $query->where(function($q) use ($request) {
                $q->where('id_kurikulum', $request->id_kurikulum)
                  ->orWhereHas('kurikulumMatkul', function($kmQ) use ($request) {
                      $kmQ->where('id_kurikulum', $request->id_kurikulum);
                  });
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_mk', 'LIKE', "%{$search}%")
                  ->orWhere('nama_mk', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }
        
        $data = $query->orderBy('kode_mk')->orderBy('semester')->simplePaginate(15);
        $data->appends($request->all());

        $kurikulumQuery = Kurikulum::query();
        if ($request->filled('id_prodi')) {
            $kurikulumQuery->where('ID_PRODI', $request->id_prodi);
        } elseif ((int)$userRole === 17) {
            $kurikulumQuery->whereIn('ID_PRODI', $dekanProdiIds);
        }
        $kurikulum = $kurikulumQuery->get();
        if ($kurikulum->isEmpty()) {
            $kurikulum = (int)$userRole === 17 ? Kurikulum::whereIn('ID_PRODI', $dekanProdiIds)->get() : Kurikulum::all();
        }

        if ($request->query('mode') === 'obe') {
            // Build Tahun Akademik list for local filter dropdown
            $currentTaSetting = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            $currentSemSetting = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
            $defaultYears = [];
            $startYear = 2022;
            $endYear = (int)date('Y') + 2;
            for ($y = $startYear; $y <= $endYear; $y++) {
                $defaultYears[] = $y . '/' . ($y + 1);
            }
            $tahunAkademikList = array_values(array_unique($defaultYears));
            rsort($tahunAkademikList);

            // Selected values: prioritize URL params, fallback to Setting Global
            $selectedTahunAkademik = $request->get('tahun_akademik', $currentTaSetting);

            return view('admin.matkul.index_obe', compact(
                'data', 'prodi', 'kurikulum',
                'tahunAkademikList', 'selectedTahunAkademik'
            ));
        }

        return view('admin.matkul.index', compact('data', 'prodi', 'kurikulum'));
    }

    public function syncFromAPI()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $token = session('siakad_token');

        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('http://127.0.0.1:8081/api/all-lessons');

        if ($response->successful()) {
            $matkulList = $response->json()['data'];

            DB::beginTransaction();
            try {
                $count = 0;
                foreach ($matkulList as $mks) {
                    $semesters = !empty($mks['semester']) ? array_filter(array_map('trim', explode(',', $mks['semester']))) : [null];
                    foreach ($semesters as $sem) {
                        $payload = [
                            'sks'      => ($mks['sks_teori'] ?? 0) + ($mks['sks_praktek'] ?? 0),
                            'semester' => $sem,
                        ];

                        Matkul::updateOrCreate(
                            [
                                'kode_mk'  => trim($mks['code']),
                                'nama_mk'  => trim($mks['name']),
                                'id_prodi' => $mks['id_prodi'] ?? null,
                                'semester' => $sem,
                            ],
                            $payload
                        );
                        $count++;
                    }
                }
                DB::commit();
                return redirect('/matkul')->with('success', 'Sinkron berhasil: ' . $count . ' data matkul.');
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Gagal menyimpan data:', ['message' => $e->getMessage()]);
                return redirect('/matkul')->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
            }
        }

        return redirect('/matkul')->with('error', 'Gagal mengambil data dari SIAKAD.');
    }

    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $prodi = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $prodi = Prodi::getFacultyProdisForDekan();
        } else {
            $prodi = Prodi::where('ID_PRODI', '!=', 1)->get();
        }
        $kurikulum = Kurikulum::all();
        return view('admin.matkul.create', compact('prodi', 'kurikulum'));
    }

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $request->id_prodi != $prodiId) {
            abort(403, 'Anda hanya dapat menambahkan data untuk prodi Anda sendiri.');
        }

        Matkul::create($request->all());
        return redirect()->route('matkul.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $matkul = Matkul::findOrFail($id);
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $matkul->id_prodi != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit mata kuliah prodi ini.');
        }

        if (in_array((int)$userRole, [4, 7]) && $prodiId) {
            $prodi = Prodi::where('ID_PRODI', $prodiId)->get();
        } elseif ((int)$userRole === 17) {
            $prodi = Prodi::getFacultyProdisForDekan();
        } else {
            $prodi = Prodi::where('ID_PRODI', '!=', 1)->get();
        }
        $kurikulum = Kurikulum::all();
        return view('admin.matkul.edit', compact('matkul', 'prodi', 'kurikulum'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $matkul = Matkul::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && ($matkul->id_prodi != $prodiId || ($request->filled('id_prodi') && $request->id_prodi != $prodiId))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui mata kuliah prodi ini.');
        }

        $matkul->update($request->all());
        return redirect()->route('matkul.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $matkul = Matkul::findOrFail($id);

        if (in_array((int)$userRole, [4, 7]) && $prodiId && $matkul->id_prodi != $prodiId) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus mata kuliah prodi ini.');
        }

        $matkul->delete();
        return redirect()->route('matkul.index');
    }

    public function updateKurikulum(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:matakuliah,id',
            'id_kurikulum' => 'nullable',
        ]);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $matkul = Matkul::findOrFail($request->id);
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $matkul->id_prodi != $prodiId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses.'], 403);
        }

        if ($matkul->is_locked) {
            return response()->json(['success' => false, 'message' => 'Kurikulum mata kuliah ini sedang dikunci. Silakan buka kunci terlebih dahulu untuk mengedit.'], 403);
        }

        $kurikulumIdVal = null;
        if ($request->id_kurikulum) {
            $kur = Kurikulum::where('ID_KURIKULUM', $request->id_kurikulum)->orWhere('id', $request->id_kurikulum)->first();
            $kurikulumIdVal = $kur ? $kur->id : $request->id_kurikulum;
        }

        $matkul->id_kurikulum = $kurikulumIdVal;
        $matkul->save();

        return response()->json([
            'success' => true,
            'message' => 'Kurikulum mata kuliah berhasil diperbarui.',
            'id_kurikulum' => $kurikulumIdVal
        ]);
    }

    public function toggleLockKurikulum(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:matakuliah,id',
        ]);

        $userRole = session('siakad_user_role');
        $prodiId = session('siakad_user_prodi_id');

        $matkul = Matkul::findOrFail($request->id);
        if (in_array((int)$userRole, [4, 7]) && $prodiId && $matkul->id_prodi != $prodiId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses.'], 403);
        }

        $matkul->is_locked = !$matkul->is_locked;
        $matkul->save();

        $statusMsg = $matkul->is_locked ? 'Kurikulum mata kuliah berhasil dikunci.' : 'Kunci kurikulum mata kuliah berhasil dibuka.';

        return response()->json([
            'success' => true,
            'message' => $statusMsg,
            'is_locked' => (bool)$matkul->is_locked
        ]);
    }
}
