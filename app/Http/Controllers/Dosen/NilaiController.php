<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use App\Models\Matkul;
use App\Models\Mahasiswa;
use App\Models\DosenMatkul;
use App\Models\Nilai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DB;

class NilaiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $userRole = session('siakad_user_role');
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        $selectedProdi = $request->get('program_id');

        $query = Nilai::with('mahasiswas', 'matkuls', 'dosenmatkuls');
        $programs = collect();

        if ((int)$userRole === 17) {
            $programs = \App\Models\Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            if ($selectedProdi && in_array($selectedProdi, $dekanProdiIds)) {
                $query->whereHas('matkuls', function($q) use ($selectedProdi) {
                    $q->where('id_prodi', $selectedProdi);
                });
            } else {
                $query->whereHas('matkuls', function($q) use ($dekanProdiIds) {
                    $q->whereIn('id_prodi', $dekanProdiIds);
                });
            }
        } elseif (in_array((int)$userRole, [1, 2, 3, 12])) {
            $programs = \App\Models\Prodi::where('ID_PRODI', '!=', 1)->get();
            if ($selectedProdi) {
                $query->whereHas('matkuls', function($q) use ($selectedProdi) {
                    $q->where('id_prodi', $selectedProdi);
                });
            }
        } elseif (in_array((int)$userRole, [4, 7])) {
            $prodiId = session('siakad_user_prodi_id');
            if ($prodiId) {
                $programs = \App\Models\Prodi::where('ID_PRODI', $prodiId)->get();
                $query->whereHas('matkuls', function($q) use ($prodiId) {
                    $q->where('id_prodi', $prodiId);
                });
            }
        } elseif ($userRole == 5) {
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
                } catch (\Exception $e) {
                    \Log::error('Gagal mengambil matkul dosen di NilaiController: ' . $e->getMessage());
                }
            }

            if (empty($taughtMatkuls) && $dosenNip) {
                $normalizedNip = ltrim($dosenNip, '0');
                $dosen = \App\Models\Dosen::whereRaw("TRIM(LEADING '0' FROM nip) = ?", [$normalizedNip])->first();
                if ($dosen) {
                    $taughtMatkuls = DosenMatkul::where('nip', $dosen->nip)->pluck('kode_mk')->toArray();
                }
            }

            if (!empty($taughtMatkuls)) {
                $query->whereIn('kode_mk', $taughtMatkuls);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $data = $query->when($search, function ($q) use ($search) {
                $q->where(function($sq) use ($search) {
                    $sq->where('nim', 'like', "%{$search}%")
                      ->orWhere('kode_mk', 'like', "%{$search}%")
                      ->orWhereHas('mahasiswas', fn($q2) => $q2->where('nama', 'like', "%{$search}%"))
                      ->orWhereHas('matkuls', fn($q2) => $q2->where('nama_mk', 'like', "%{$search}%"));
                });
            })
            ->orderBy('nim', 'asc')
            ->simplePaginate(15)
            ->withQueryString();

        return view('dosen.nilai.index', compact('data', 'search', 'programs', 'selectedProdi'));
    }

    public function syncFromAPI()
    {
        ini_set('max_execution_time', 300);
        $token = session('siakad_token');

        if (!$token) {
            return redirect('/admin')->with('error', 'Token tidak ditemukan. Silakan login ulang.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get('http://127.0.0.1:8081/api/grades-per-course');

        if (!$response->successful()) {
            return redirect('/nilai')->with('error', 'Gagal mengambil data dari API.');
        }

        $datas = $response->json()['data'];

        DB::beginTransaction();
        try {
            foreach ($datas as $mahasiswa) {
                $nim = $mahasiswa['nim'] ?? null;
                foreach ($mahasiswa['grade'] as $grade) {
                    $kode_mk = $grade['lesson_code'] ?? null;
                    $nilai = $grade['nilai_100'] ?? null;
                    $tahun_ajaran = $grade['semester'] ?? null;

                    if ($nim && $kode_mk) {
                        $tahunStart = $tahun_ajaran ? explode('/', $tahun_ajaran)[0] : date('Y');
                        Nilai::updateOrCreate(
                            [
                                'nim' => $nim,
                                'kode_mk' => $kode_mk,
                            ],
                            [
                                'nilai' => $nilai,
                                'tahun_ajaran' => $tahunStart,
                                'id_dosen_mata_kuliah' => '0'
                            ]
                        );
                    }
                }
            }

            DB::commit();
            return redirect('/nilai')->with('success', 'Sinkronisasi nilai berhasil.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Gagal sinkron nilai:', ['error' => $e->getMessage()]);
            return redirect('/nilai')->with('error', 'Gagal sinkron nilai: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $matkul = Matkul::all();
        $mahasiswa = Mahasiswa::all();
        $dosenmatkul = DosenMatkul::all();
        return view('dosen.nilai.create', compact('matkul', 'mahasiswa', 'dosenmatkul'));
    }

    public function store(Request $request)
    {
        Nilai::create($request->all());
        return redirect()->route('nilai.index');
    }

    public function edit($id)
    {
        $nilai = Nilai::findOrFail($id);
        $matkul = Matkul::all();
        $mahasiswa = Mahasiswa::all();
        $dosenmatkul = DosenMatkul::all();
        return view('dosen.nilai.edit', compact('matkul', 'mahasiswa', 'dosenmatkul', 'nilai'));
    }

    public function update(Request $request, $id)
    {
        $nilai = Nilai::findOrFail($id);
        $nilai->update($request->all());
        return redirect()->route('nilai.index');
    }

    public function destroy($id)
    {
        $nilai = Nilai::findOrFail($id);
        $nilai->delete();
        return redirect()->route('nilai.index');
    }

    public function pushToSiakad()
    {
        ini_set('max_execution_time', 300);
        $token = session('siakad_token');

        if (!$token) {
            return redirect('/nilai')->with('error', 'Token tidak ditemukan. Silakan login ulang.');
        }

        // Fetch all Nilai Akhir records from local OBE database
        $nilaiRecords = Nilai::all();

        if ($nilaiRecords->isEmpty()) {
            return redirect('/nilai')->with('error', 'Tidak ada data nilai untuk dikirim.');
        }

        $gradesPayload = [];
        foreach ($nilaiRecords as $record) {
            $gradesPayload[] = [
                'nim' => $record->nim,
                'lesson_code' => $record->kode_mk,
                'nilai' => $record->nilai
            ];
        }

        try {
            // Send to Siakad API
            $response = Http::withToken($token)
                ->acceptJson()
                ->post('http://127.0.0.1:8081/api/update-grades-from-obe', [
                    'grades' => $gradesPayload
                ]);

            if (!$response->successful()) {
                return redirect('/nilai')->with('error', 'Gagal mengirim nilai ke SIAKAD: ' . ($response->json()['message'] ?? 'Kesalahan Server'));
            }

            $result = $response->json();
            $msg = $result['message'] ?? 'Sinkronisasi nilai ke SIAKAD berhasil.';
            
            if (!empty($result['errors'])) {
                $msg .= ' Beberapa data dilewati: ' . implode(', ', array_slice($result['errors'], 0, 3));
            }

            return redirect('/nilai')->with('success', $msg);
        } catch (\Exception $e) {
            return redirect('/nilai')->with('error', 'Gagal kirim nilai ke SIAKAD: ' . $e->getMessage());
        }
    }
}