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

        $currentTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
        $selectedTahun = $request->get('tahun_akademik', $currentTa);
        $selectedSemester = $request->get('semester', '');
        
        $dbYears = \App\Models\BobotAssesment::whereNotNull('tahun_akademik')->pluck('tahun_akademik')->unique()->toArray();
        $defaultYears = ['2023/2024', '2024/2025', '2025/2026', '2026/2027', $currentTa];
        $tahunAkademikList = array_values(array_unique(array_merge($defaultYears, $dbYears)));
        sort($tahunAkademikList);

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
            $taughtMatkuls = \App\Models\Matkul::getTaughtMatkulCodes($selectedTahun, $selectedSemester);

            if (!empty($taughtMatkuls)) {
                $query->whereIn('kode_mk', $taughtMatkuls);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($selectedSemester !== '') {
            $query->whereHas('matkuls', function($q) use ($selectedSemester) {
                $q->where('semester', (string)$selectedSemester)
                  ->orWhereHas('kurikulumMatkul', function($sq) use ($selectedSemester) {
                      $sq->where('semester', $selectedSemester);
                  });
            });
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

        return view('dosen.nilai.index', compact('data', 'search', 'programs', 'selectedProdi', 'tahunAkademikList', 'selectedTahun', 'selectedSemester'));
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
            ->get('https://siakad.sugenghartono.ac.id/api/grades-per-course');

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
                ->post('https://siakad.sugenghartono.ac.id/api/update-grades-from-obe', [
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