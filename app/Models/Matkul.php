<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matkul extends Model
{
    use HasFactory;
    protected $table = 'matakuliah';
    protected $fillable = [
        'id',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'id_prodi',
        'id_kurikulum',
        'is_locked',
    ];

    public function prodis()
    {
        return $this->belongsTo(Prodi::class, 'id_prodi', 'ID_PRODI');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum');
    }

    public function kurikulumMatkul()
    {
        return $this->hasOne(KurikulumMatkul::class, 'id_matkul');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'id_prodi', 'ID_PRODI');
    }

    public function cpmks()
    {
        return $this->belongsToMany(CPMK::class, 'mk_cpmk', 'id_mk', 'id_cpmk')
                    ->withPivot('bobot');
    }

    public static function syncTaughtCourses($siakadCourses)
    {
        if (empty($siakadCourses)) return;
        
        $syncedIds = [];
        $syncedKodes = [];
        
        foreach ($siakadCourses as $sc) {
            $syncedKodes[] = $sc['code'];
            $semesters = !empty($sc['semester']) ? array_filter(array_map('trim', explode(',', $sc['semester']))) : [null];
            foreach ($semesters as $sem) {
                $payload = [
                    'sks'      => $sc['sks'] ?? 0,
                    'semester' => $sem,
                ];
                $record = self::updateOrCreate(
                    [
                        'kode_mk'  => trim($sc['code']),
                        'nama_mk'  => trim($sc['name']),
                        'id_prodi' => $sc['id_prodi'] ?? null,
                        'semester' => $sem,
                    ],
                    $payload
                );
                $syncedIds[] = $record->id;
            }
        }
        
        if (!empty($syncedKodes) && !empty($syncedIds)) {
            $toDelete = self::whereIn('kode_mk', $syncedKodes)
                ->whereNotIn('id', $syncedIds)
                ->get();
                
            foreach ($toDelete as $matkul) {
                $hasMatrix = \App\Models\MKCPMK::where('id_mk', $matkul->id)->exists();
                $hasAssesment = \Illuminate\Support\Facades\DB::table('assesment')->where('id_matkul', $matkul->id)->exists();
                
                if (!$hasMatrix && !$hasAssesment) {
                    $matkul->delete();
                }
            }
        }
    }

    public static function getTaughtMatkulCodes($tahunAkademik = null, $semester = null)
    {
        $token = session('siakad_token');
        $dosenNip = session('siakad_user_nidn');
        
        $taughtMatkuls = [];
        if ($token) {
            try {
                $tahunAjaranSetting = !empty($tahunAkademik) ? $tahunAkademik : \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                $semesterSetting = !empty($semester) ? $semester : \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                if (is_numeric($semesterSetting)) {
                    $semesterSetting = ((int)$semesterSetting % 2 != 0) ? 'Ganjil' : 'Genap';
                }
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->acceptJson()
                    ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses', [
                        'tahun_ajaran' => $tahunAjaranSetting,
                        'semester' => $semesterSetting
                    ]);

                $siakadCourses = [];
                if ($response->successful()) {
                    $siakadCourses = $response->json('data') ?? [];
                }

                if (empty($siakadCourses)) {
                    $fallbackResp = \Illuminate\Support\Facades\Http::withToken($token)
                        ->acceptJson()
                        ->get('https://siakad.sugenghartono.ac.id/api/lecturer-courses');
                    if ($fallbackResp->successful()) {
                        $siakadCourses = $fallbackResp->json('data') ?? [];
                    }
                }

                if (!empty($siakadCourses)) {
                    self::syncTaughtCourses($siakadCourses);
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
        
        return $taughtMatkuls;
    }
}