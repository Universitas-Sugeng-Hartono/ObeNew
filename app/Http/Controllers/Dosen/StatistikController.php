<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use App\Models\Statistik;
use App\Models\CPMK;
use App\Models\{CPL, Prodi};
use Illuminate\Http\Request;

class StatistikController extends Controller
{
    // public function index()
    // {
    //     // $data = Statistik::with('cpmks', 'cpls')->simplePaginate(15);
    //     // return view('statisik.index', compact('data'));

    //     $data = Statistik::with('cpmks', 'cpls')->get();
    //     $grouped = $data->groupBy(function ($item) {
    //         return $item->id_cpmk . '-' . $item->id_cpl;
    //     });

    //     $rata_rata_per_grup = [];

    //     foreach ($grouped as $key => $items) {
    //         $avg = $items->avg('rata_rata_cpmk');
    //         $parts = explode('-', $key);
    //         $rata_rata_per_grup[] = [
    //             'id_cpmk' => $parts[0],
    //             'id_cpl' => $parts[1],
    //             'rata_rata_cpmk' => $avg,
    //         ];
    //     }

    //     $jumlah_rata_rata_global = collect($rata_rata_per_grup)->avg('rata_rata_cpmk');

    //     return view('statisik.index', [
    //         'data' => Statistik::with('cpmks', 'cpls')->simplePaginate(15),
    //         'rata_rata_per_grup' => $rata_rata_per_grup,
    //         'jumlah_rata_rata_global' => $jumlah_rata_rata_global
    //     ]);
    // }


    public function index(Request $request)
    {
        $programId = $request->program_id;
        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');

        $query = Statistik::with('cpmks.matkuls', 'cpls');

        if ($userRole == 5) {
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
                    \Log::error('Gagal mengambil matkul dosen di StatistikController: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = \App\Models\DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            if (!empty($taughtMatkuls)) {
                $query->whereHas('cpmks.matkuls', function ($q) use ($taughtMatkuls) {
                    $q->whereIn('kode_mk', $taughtMatkuls);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($userRole == 5 && !empty($taughtMatkuls)) {
            $prodiIds = \App\Models\Matkul::whereIn('kode_mk', $taughtMatkuls)->pluck('id_prodi')->unique()->toArray();
            $programs = Prodi::whereIn('ID_PRODI', $prodiIds)->get();
        } elseif ((int)$userRole === 17) {
            $programs = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
        } else {
            $programs = Prodi::where('ID_PRODI', '!=', 1)->get();
        }

        if ((int)$userRole === 17) {
            if ($programId && in_array($programId, $dekanProdiIds)) {
                $query->whereHas('cpmks.matkuls', function ($qq) use ($programId) {
                    $qq->where('id_prodi', $programId);
                });
            } else {
                $query->whereHas('cpmks.matkuls', function ($qq) use ($dekanProdiIds) {
                    $qq->whereIn('id_prodi', $dekanProdiIds);
                });
            }
        } else {
            $query->when($programId, function ($q, $pId) {
                return $q->whereHas('cpmks.matkuls', function ($qq) use ($pId) {
                    $qq->where('id_prodi', $pId);
                });
            });
        }

        $data = $query->get();

        $grouped = $data->groupBy(function ($item) {
            return $item->id_cpmk . '-' . $item->id_cpl;
        });

        $rata_rata_per_grup = [];

        foreach ($grouped as $items) {
            $avg = $items->avg('rata_rata_cpmk');
            $firstItem = $items->first();

            $deskripsi_cpmk = $firstItem->cpmks->deskripsi ?? 'Deskripsi CPMK tidak ditemukan';
            $deskripsi_cpl = $firstItem->cpls->deskripsi_cpl ?? 'CPL tidak ditemukan';

            $rata_rata_per_grup[] = [
                'id_cpmk' => $firstItem->id_cpmk,
                'id_cpl' => $firstItem->id_cpl,
                'rata_rata_cpmk' => $avg,
                'deskripsi_cpl' => $deskripsi_cpl,
                'deskripsi_cpmk' => $deskripsi_cpmk,
            ];
        }

        $jumlah_rata_rata_global = collect($rata_rata_per_grup)->avg('rata_rata_cpmk');

        return view('dosen.statisik.index', [
            'rata_rata_per_grup' => $rata_rata_per_grup,
            'jumlah_rata_rata_global' => $jumlah_rata_rata_global,
            'programs' => $programs,
            'selectedProgram' => $programId,
        ]);
    }

    public function create()
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $cpmk = CPMK::all();
        $cpl = CPL::all();
        return view('dosen.statisik.create', compact('cpmk', 'cpl'));
    }

    public function store(Request $request)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        Statistik::create($request->all());
        return redirect()->route('statisik.index');
    }

    public function edit($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $statisik = Statistik::findOrFail($id);
        $cpmk = CPMK::all();
        $cpl = CPL::all();
        return view('dosen.statisik.edit', compact('cpmk', 'statisik', 'cpl'));
    }

    public function update(Request $request, $id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $statisik = Statistik::findOrFail($id);
        $statisik->update($request->all());
        return redirect()->route('statisik.index');
    }

    public function destroy($id)
    {
        if (session('siakad_user_role') == 5) {
            abort(403, 'Tindakan ini hanya untuk Admin/Prodi.');
        }

        $statisik = Statistik::findOrFail($id);
        $statisik->delete();
        return redirect()->route('statisik.index');
    }
}