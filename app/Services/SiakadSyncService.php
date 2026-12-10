<?php

namespace App\Services;

use App\Models\Matkul;
use App\Models\Mahasiswa;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SiakadSyncService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.siakad.url', env('SIAKAD_API_URL', 'https://siakad.sugenghartono.ac.id')), '/');
    }

    /**
     * Dapatkan token SIAKAD yang valid:
     * 1. Coba login otomatis jika kredensial sistem tersedia di .env / setting
     * 2. Fallback ke token aktif terakhir yang tersimpan saat admin/user login
     */
    public function getValidToken(): ?string
    {
        $email = env('SIAKAD_API_EMAIL', Setting::getByKey('siakad_sync_email'));
        $password = env('SIAKAD_API_PASSWORD', Setting::getByKey('siakad_sync_password'));

        if ($email && $password) {
            try {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])->timeout(10)->post($this->baseUrl . '/api/login', [
                    'email' => $email,
                    'password' => $password,
                ]);

                if ($response->successful()) {
                    $token = $response->json('data.access_token');
                    if ($token) {
                        Setting::setByKey('latest_siakad_token', $token);
                        Setting::setByKey('latest_siakad_token_at', now()->toDateTimeString());
                        return $token;
                    }
                }
            } catch (\Exception $e) {
                Log::warning('SiakadSyncService: Gagal login otomatis dengan kredensial sistem: ' . $e->getMessage());
            }
        }

        // Fallback: Token dari session yang tersimpan di DB
        return session('siakad_token') ?? Setting::getByKey('latest_siakad_token');
    }

    /**
     * Sinkronisasi Mata Kuliah dari SIAKAD
     */
    public function syncMatkul(?string $token = null): array
    {
        $token = $token ?? $this->getValidToken();

        if (!$token) {
            return [
                'success' => false,
                'count' => 0,
                'message' => 'Token SIAKAD tidak ditemukan. Pastikan ada user login atau atur SIAKAD_API_EMAIL & PASSWORD di .env.',
            ];
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->get($this->baseUrl . '/api/all-lessons');

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'count' => 0,
                    'message' => 'API SIAKAD mengembalikan status ' . $response->status() . ': ' . $response->body(),
                ];
            }

            $matkulList = $response->json()['data'] ?? [];
            if (empty($matkulList)) {
                return [
                    'success' => true,
                    'count' => 0,
                    'message' => 'Tidak ada data mata kuliah yang diterima dari SIAKAD.',
                ];
            }

            // Deduplikasi list mata kuliah dari SIAKAD berdasarkan (code, id_prodi, semester)
            // agar entri ganda/typo di SIAKAD tidak saling menimpa secara berulang
            $uniqueMatkuls = [];
            foreach ($matkulList as $mks) {
                $semesters = !empty($mks['semester']) ? array_filter(array_map('trim', explode(',', $mks['semester']))) : [null];
                foreach ($semesters as $sem) {
                    $key = trim($mks['code']) . '|' . ($mks['id_prodi'] ?? '') . '|' . $sem;
                    if (!isset($uniqueMatkuls[$key])) {
                        $uniqueMatkuls[$key] = [
                            'code'     => trim($mks['code']),
                            'name'     => trim($mks['name']),
                            'id_prodi' => $mks['id_prodi'] ?? null,
                            'semester' => $sem,
                            'sks'      => ($mks['sks_teori'] ?? 0) + ($mks['sks_praktek'] ?? 0),
                        ];
                    }
                }
            }

            DB::beginTransaction();
            $createdCount = 0;
            $updatedCount = 0;
            $totalProcessed = count($uniqueMatkuls);

            foreach ($uniqueMatkuls as $item) {
                $kodeMk  = $item['code'];
                $namaMk  = $item['name'];
                $idProdi = $item['id_prodi'];
                $sem     = $item['semester'];
                $sks     = $item['sks'];

                $matkul = Matkul::where('kode_mk', $kodeMk)
                    ->where('id_prodi', $idProdi)
                    ->where('semester', $sem)
                    ->first();

                if (!$matkul) {
                    Matkul::create([
                        'kode_mk'  => $kodeMk,
                        'nama_mk'  => $namaMk,
                        'id_prodi' => $idProdi,
                        'semester' => $sem,
                        'sks'      => $sks,
                    ]);
                    $createdCount++;
                } else {
                    $isDirty = false;
                    if ($matkul->nama_mk !== $namaMk) {
                        $matkul->nama_mk = $namaMk;
                        $isDirty = true;
                    }
                    if ($matkul->sks != $sks) {
                        $matkul->sks = $sks;
                        $isDirty = true;
                    }
                    if ($isDirty) {
                        $matkul->save();
                        $updatedCount++;
                    }
                }
            }
            DB::commit();

            $changesCount = $createdCount + $updatedCount;
            Setting::setByKey('last_sync_matkul_at', now('Asia/Jakarta')->toDateTimeString());
            Setting::setByKey('last_sync_matkul_count', $changesCount);
            Setting::setByKey('last_sync_matkul_status', 'success');

            return [
                'success'         => true,
                'count'           => $changesCount,
                'created_count'   => $createdCount,
                'updated_count'   => $updatedCount,
                'total_processed' => $totalProcessed,
                'message'         => $changesCount > 0
                    ? "Berhasil menyinkronkan data mata kuliah ({$createdCount} baru, {$updatedCount} diperbarui)."
                    : "Seluruh data mata kuliah ({$totalProcessed} MK) sudah mutakhir.",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SiakadSyncService: Gagal sync matkul: ' . $e->getMessage());
            Setting::setByKey('last_sync_matkul_status', 'error: ' . $e->getMessage());
            return [
                'success'         => false,
                'count'           => 0,
                'created_count'   => 0,
                'updated_count'   => 0,
                'total_processed' => 0,
                'message'         => 'Exception: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sinkronisasi Mahasiswa dari SIAKAD
     */
    public function syncMahasiswa(?string $token = null): array
    {
        $token = $token ?? $this->getValidToken();

        if (!$token) {
            return [
                'success'         => false,
                'count'           => 0,
                'created_count'   => 0,
                'updated_count'   => 0,
                'total_processed' => 0,
                'message'         => 'Token SIAKAD tidak ditemukan. Pastikan ada user login atau atur SIAKAD_API_EMAIL & PASSWORD di .env.',
            ];
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->get($this->baseUrl . '/api/get-data-mahasiswa');

            if (!$response->successful()) {
                // Fallback ke direct database jika API SIAKAD ada kendala
                try {
                    $dbMahasiswa = DB::table('acc_tess_new.mahasiswa')->get();
                    if ($dbMahasiswa->isNotEmpty()) {
                        DB::beginTransaction();
                        $createdCount = 0;
                        $updatedCount = 0;
                        $totalProcessed = 0;

                        foreach ($dbMahasiswa as $mhs) {
                            $nim = trim($mhs->nim ?? '');
                            if (empty($nim) || strtolower($nim) === 'belum' || $nim === '-') {
                                continue;
                            }
                            $totalProcessed++;
                            $nama = trim($mhs->name);
                            $angkatan = $mhs->tahun_masuk;
                            $prodi = $mhs->id_prodi;

                            $mhsRecord = Mahasiswa::where('nim', $nim)->first();
                            if (!$mhsRecord) {
                                Mahasiswa::create([
                                    'nim'      => $nim,
                                    'nama'     => $nama,
                                    'angkatan' => $angkatan,
                                    'prodi'    => $prodi,
                                ]);
                                $createdCount++;
                            } else {
                                $isDirty = false;
                                if ($mhsRecord->nama !== $nama) {
                                    $mhsRecord->nama = $nama;
                                    $isDirty = true;
                                }
                                if ($mhsRecord->angkatan != $angkatan) {
                                    $mhsRecord->angkatan = $angkatan;
                                    $isDirty = true;
                                }
                                if ($mhsRecord->prodi != $prodi) {
                                    $mhsRecord->prodi = $prodi;
                                    $isDirty = true;
                                }
                                if ($isDirty) {
                                    $mhsRecord->save();
                                    $updatedCount++;
                                }
                            }
                        }
                        DB::commit();

                        $changesCount = $createdCount + $updatedCount;
                        Setting::setByKey('last_sync_mahasiswa_at', now('Asia/Jakarta')->toDateTimeString());
                        Setting::setByKey('last_sync_mahasiswa_count', $changesCount);
                        Setting::setByKey('last_sync_mahasiswa_status', 'success');

                        return [
                            'success'         => true,
                            'count'           => $changesCount,
                            'created_count'   => $createdCount,
                            'updated_count'   => $updatedCount,
                            'total_processed' => $totalProcessed,
                            'message'         => $changesCount > 0
                                ? "Berhasil menyinkronkan data mahasiswa ({$createdCount} baru, {$updatedCount} diperbarui)."
                                : "Seluruh data mahasiswa ({$totalProcessed} Mhs) sudah mutakhir.",
                        ];
                    }
                } catch (\Throwable $ex) {
                    Log::warning('Fallback DB mahasiswa sync gagal: ' . $ex->getMessage());
                }

                return [
                    'success'         => false,
                    'count'           => 0,
                    'created_count'   => 0,
                    'updated_count'   => 0,
                    'total_processed' => 0,
                    'message'         => 'API SIAKAD mengembalikan status ' . $response->status() . ': ' . $response->body(),
                ];
            }

            $mahasiswaList = $response->json()['data'] ?? [];
            if (empty($mahasiswaList)) {
                return [
                    'success'         => true,
                    'count'           => 0,
                    'created_count'   => 0,
                    'updated_count'   => 0,
                    'total_processed' => 0,
                    'message'         => 'Tidak ada data mahasiswa yang diterima dari SIAKAD.',
                ];
            }

            DB::beginTransaction();
            $createdCount = 0;
            $updatedCount = 0;
            $totalProcessed = 0;

            foreach ($mahasiswaList as $mhs) {
                $nim = trim($mhs['nim'] ?? '');
                if (empty($nim) || strtolower($nim) === 'belum' || $nim === '-') {
                    continue;
                }
                $totalProcessed++;
                $nama = trim($mhs['name']);
                $angkatan = $mhs['tahun_masuk'];
                $prodi = $mhs['id_prodi'];

                $mhsRecord = Mahasiswa::where('nim', $nim)->first();
                if (!$mhsRecord) {
                    Mahasiswa::create([
                        'nim'      => $nim,
                        'nama'     => $nama,
                        'angkatan' => $angkatan,
                        'prodi'    => $prodi,
                    ]);
                    $createdCount++;
                } else {
                    $isDirty = false;
                    if ($mhsRecord->nama !== $nama) {
                        $mhsRecord->nama = $nama;
                        $isDirty = true;
                    }
                    if ($mhsRecord->angkatan != $angkatan) {
                        $mhsRecord->angkatan = $angkatan;
                        $isDirty = true;
                    }
                    if ($mhsRecord->prodi != $prodi) {
                        $mhsRecord->prodi = $prodi;
                        $isDirty = true;
                    }
                    if ($isDirty) {
                        $mhsRecord->save();
                        $updatedCount++;
                    }
                }
            }
            DB::commit();

            $changesCount = $createdCount + $updatedCount;
            Setting::setByKey('last_sync_mahasiswa_at', now('Asia/Jakarta')->toDateTimeString());
            Setting::setByKey('last_sync_mahasiswa_count', $changesCount);
            Setting::setByKey('last_sync_mahasiswa_status', 'success');

            return [
                'success'         => true,
                'count'           => $changesCount,
                'created_count'   => $createdCount,
                'updated_count'   => $updatedCount,
                'total_processed' => $totalProcessed,
                'message'         => $changesCount > 0
                    ? "Berhasil menyinkronkan data mahasiswa ({$createdCount} baru, {$updatedCount} diperbarui)."
                    : "Seluruh data mahasiswa ({$totalProcessed} Mhs) sudah mutakhir.",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SiakadSyncService: Gagal sync mahasiswa: ' . $e->getMessage());
            Setting::setByKey('last_sync_mahasiswa_status', 'error: ' . $e->getMessage());
            return [
                'success' => false,
                'count' => 0,
                'message' => 'Exception: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sinkronisasi Tahun Akademik & Semester Aktif dari REST API SIAKAD
     */
    public function syncAcademicPeriod(?string $token = null): array
    {
        $token = $token ?? $this->getValidToken();
        if (!$token) {
            return ['success' => false, 'message' => 'Token SIAKAD tidak ditemukan.'];
        }

        try {
            $response = Http::withToken($token)
                ->timeout(5)
                ->acceptJson()
                ->get($this->baseUrl . '/api/batch-years');

            if ($response->successful()) {
                $json = $response->json();
                $updated = [];

                if (!empty($json['active_year'])) {
                    Setting::setByKey('aktif_tahun_ajaran', $json['active_year']);
                    $updated['tahun_ajaran'] = $json['active_year'];
                }
                if (!empty($json['active_semester'])) {
                    Setting::setByKey('aktif_semester', $json['active_semester']);
                    $updated['semester'] = $json['active_semester'];
                }

                return [
                    'success' => true,
                    'data'    => $updated,
                    'message' => 'Tahun akademik dan semester aktif berhasil disinkronkan dari API SIAKAD.',
                ];
            }
        } catch (\Exception $e) {
            Log::warning('SiakadSyncService: Gagal sinkron tahun akademik: ' . $e->getMessage());
        }

        return ['success' => false, 'message' => 'Gagal mengambil data periode dari API SIAKAD.'];
    }
}
