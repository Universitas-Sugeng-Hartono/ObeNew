<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SiakadSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    protected $syncService;

    public function __construct(?SiakadSyncService $syncService = null)
    {
        $this->syncService = $syncService ?? app(SiakadSyncService::class);

        $this->middleware(function ($request, $next) {
            $userRole = (int) session('siakad_user_role');
            if (!in_array($userRole, [1, 2, 3, 12])) {
                abort(403, 'Halaman Setting OBE hanya dapat diakses oleh Akademik / Admin.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        // Pastikan rumus nilai akhir selalu default 'obe' secara otomatis
        $settings = [
            'aktif_tahun_ajaran'     => Setting::getByKey('aktif_tahun_ajaran', '2026/2027'),
            'aktif_semester'         => Setting::getByKey('aktif_semester', 'Ganjil'),
            'status_pengisian_nilai' => Setting::getByKey('status_pengisian_nilai', 'Buka'),
            'mode_periode'           => Setting::getByKey('mode_periode', 'otomatis'), // 'otomatis' | 'manual'
            'rumus_nilai_akhir'      => 'obe',
        ];

        $batchYears = [];
        $token = session('siakad_token') ?? Setting::getByKey('latest_siakad_token');
        $apiUrl = env('SIAKAD_API_URL', 'https://siakad.sugenghartono.ac.id');

        // 1. PRIORITAS UTAMA: REST API SIAKAD (Aman untuk Production dengan Database Terpisah)
        if ($token) {
            try {
                $response = Http::withToken($token)
                    ->timeout(5)
                    ->acceptJson()
                    ->get($apiUrl . '/api/batch-years');

                if ($response->successful()) {
                    $json = $response->json();
                    $raw = $json['data'] ?? [];

                    // Jika mode otomatis, selaraskan tahun & semester dari SIAKAD
                    if ($settings['mode_periode'] === 'otomatis') {
                        if (!empty($json['active_year'])) {
                            $settings['aktif_tahun_ajaran'] = $json['active_year'];
                            Setting::setByKey('aktif_tahun_ajaran', $json['active_year']);
                        }
                        if (!empty($json['active_semester'])) {
                            $settings['aktif_semester'] = $json['active_semester'];
                            Setting::setByKey('aktif_semester', $json['active_semester']);
                        }
                    }

                    foreach ($raw as $idx => $r) {
                        $isRowActive = ($r['name'] === $settings['aktif_tahun_ajaran']);
                        $batchYears[] = (object)[
                            'id'         => $r['id'] ?? ($idx + 1),
                            'name'       => $r['name'],
                            'status'     => $isRowActive ? 'Y' : ($r['status'] ?? 'N'),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('SettingController: Gagal request REST API batch-years: ' . $e->getMessage());
            }
        }

        // 2. FALLBACK DATABASE: Jika di lingkungan local shared database saat token belum ada
        if (empty($batchYears)) {
            try {
                $batchYears = DB::connection('mysql')->select("
                    SELECT id, name, status, created_at, updated_at 
                    FROM acc_tess_new.batch_year 
                    WHERE is_deleted = 'N' 
                    ORDER BY id DESC
                ");

                if ($settings['mode_periode'] === 'otomatis') {
                    $activeDb = DB::connection('mysql')->selectOne("SELECT name FROM acc_tess_new.batch_year WHERE status = 'Y'");
                    if ($activeDb) {
                        $settings['aktif_tahun_ajaran'] = $activeDb->name;
                        Setting::setByKey('aktif_tahun_ajaran', $activeDb->name);
                    }

                    $activeSub = DB::connection('mysql')->selectOne("SELECT name FROM acc_tess_new.sub_by WHERE status = 'Y'");
                    if ($activeSub) {
                        $settings['aktif_semester'] = $activeSub->name;
                        Setting::setByKey('aktif_semester', $activeSub->name);
                    }
                }
            } catch (\Exception $e) {
                // Ignore jika database acc_tess_new tidak ada (kondisi server production terpisah)
            }
        }

        // 3. FALLBACK STATIS DARURAT: Jika kedua jalur sedang offline
        if (empty($batchYears)) {
            $defaults = ['2026/2027', '2026/2027 PMB', '2025/2026 PMB', '2025/2026', '2024/2025', '2024/2025 PMB', '2021/2022', '2023/2024', '2023/2024 PMB', '2022/2023'];
            foreach ($defaults as $i => $name) {
                $batchYears[] = (object)[
                    'id'         => 10 - $i,
                    'name'       => $name,
                    'status'     => ($name === $settings['aktif_tahun_ajaran']) ? 'Y' : 'N',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        return view('admin.settings.index', compact('settings', 'batchYears'));
    }

    public function store(Request $request)
    {
        $action = $request->input('action', 'update_all');

        // Selalu pastikan rumus nilai akhir OBE aktif
        Setting::setByKey('rumus_nilai_akhir', 'obe');

        // Aksi 1: Sinkronisasi Manual dari SIAKAD via REST API
        if ($action === 'sync_siakad') {
            $token = session('siakad_token') ?? Setting::getByKey('latest_siakad_token');
            $res = $this->syncService->syncAcademicPeriod($token);

            if ($res['success']) {
                $ta = $res['data']['tahun_ajaran'] ?? Setting::getByKey('aktif_tahun_ajaran');
                $sem = $res['data']['semester'] ?? Setting::getByKey('aktif_semester');
                return redirect()->route('settings.index')->with('success', "Tahun Akademik ({$ta}) dan Semester ({$sem}) berhasil disinkronkan otomatis dari REST API SIAKAD.");
            }

            return redirect()->route('settings.index')->with('error', $res['message'] ?? 'Gagal menyinkronkan data periode dari API SIAKAD.');
        }

        // Aksi 2: Ganti Mode Periode (Otomatis SIAKAD vs Manual OBE)
        if ($action === 'toggle_mode') {
            $mode = $request->input('mode_periode', 'otomatis');
            Setting::setByKey('mode_periode', $mode);

            if ($mode === 'otomatis') {
                $token = session('siakad_token') ?? Setting::getByKey('latest_siakad_token');
                $this->syncService->syncAcademicPeriod($token);
                return redirect()->route('settings.index')->with('success', 'Mode Periode dialihkan ke OTOMATIS (Mengikuti SIAKAD secara realtime).');
            }

            return redirect()->route('settings.index')->with('success', 'Mode Periode dialihkan ke MANUAL (Bebas diatur mandiri oleh Admin OBE).');
        }

        // Aksi 3: Set Aktif Manual (Klik 1-tombol pada tabel)
        if ($action === 'set_active_manual') {
            $name = $request->input('name');
            if ($name) {
                Setting::setByKey('aktif_tahun_ajaran', $name);
                Setting::setByKey('mode_periode', 'manual');

                try {
                    DB::connection('mysql')->statement("UPDATE acc_tess_new.batch_year SET status = 'N' WHERE status = 'Y'");
                    DB::connection('mysql')->statement("UPDATE acc_tess_new.batch_year SET status = 'Y' WHERE name = ?", [$name]);
                } catch (\Exception $e) {
                    // Ignore DB error if separate server
                }

                return redirect()->route('settings.index')->with('success', "Tahun Akademik '{$name}' berhasil diaktifkan secara MANUAL di OBE.");
            }
        }

        // Aksi 4: Quick Toggle Status Kunci Nilai
        if ($action === 'quick_status_nilai') {
            $status = $request->input('status_pengisian_nilai', 'Buka');
            Setting::setByKey('status_pengisian_nilai', $status);
            return redirect()->route('settings.index')->with('success', 'Akses pengisian nilai ujian dosen berhasil diubah menjadi: ' . $status);
        }

        // Aksi 5: Quick Toggle Semester Aktif
        if ($action === 'quick_semester') {
            $semester = $request->input('aktif_semester', 'Ganjil');
            Setting::setByKey('aktif_semester', $semester);
            Setting::setByKey('mode_periode', 'manual');
            return redirect()->route('settings.index')->with('success', 'Semester aktif perkuliahan berhasil diubah menjadi: Semester ' . $semester . ' (Mode Manual)');
        }

        // Aksi 6: Tambah Tahun Akademik
        if ($action === 'add_year') {
            $request->validate([
                'name'   => 'required|string|max:50',
                'status' => 'required|in:Y,N,P',
            ]);

            $name = trim($request->name);
            $status = $request->status;

            try {
                if ($status === 'Y') {
                    DB::connection('mysql')->statement("UPDATE acc_tess_new.batch_year SET status = 'N' WHERE status = 'Y'");
                    Setting::setByKey('aktif_tahun_ajaran', $name);
                }

                DB::connection('mysql')->statement("
                    INSERT INTO acc_tess_new.batch_year (name, status, is_deleted, created_at, updated_at) 
                    VALUES (?, ?, 'N', NOW(), NOW())
                ", [$name, $status]);

                return redirect()->route('settings.index')->with('success', "Tahun Akademik '{$name}' berhasil ditambahkan.");
            } catch (\Exception $e) {
                // Di server terpisah, simpan ke setting lokal
                if ($status === 'Y') {
                    Setting::setByKey('aktif_tahun_ajaran', $name);
                }
                return redirect()->route('settings.index')->with('success', "Tahun Akademik '{$name}' berhasil disimpan ke setting OBE.");
            }
        }

        // Aksi 7: Update Tahun Akademik
        if ($action === 'update_year') {
            $request->validate([
                'id'     => 'required',
                'status' => 'required|in:Y,N,P',
            ]);

            $id = $request->id;
            $status = $request->status;

            try {
                $row = DB::connection('mysql')->selectOne("SELECT * FROM acc_tess_new.batch_year WHERE id = ?", [$id]);
                if ($row) {
                    if ($status === 'Y') {
                        DB::connection('mysql')->statement("UPDATE acc_tess_new.batch_year SET status = 'N' WHERE status = 'Y'");
                        Setting::setByKey('aktif_tahun_ajaran', $row->name);
                    }

                    DB::connection('mysql')->statement("
                        UPDATE acc_tess_new.batch_year 
                        SET status = ?, updated_at = NOW() 
                        WHERE id = ?
                    ", [$status, $id]);
                }
            } catch (\Exception $e) {
                // Di server terpisah jika DB direct tidak ada
            }

            if ($request->filled('aktif_semester')) {
                Setting::setByKey('aktif_semester', $request->aktif_semester);
            }
            if ($request->filled('status_pengisian_nilai')) {
                Setting::setByKey('status_pengisian_nilai', $request->status_pengisian_nilai);
            }

            return redirect()->route('settings.index')->with('success', "Pengaturan Tahun Akademik berhasil diperbarui.");
        }

        // Default update all (backward compatibility)
        if ($request->filled('aktif_tahun_ajaran')) {
            Setting::setByKey('aktif_tahun_ajaran', $request->aktif_tahun_ajaran);
        }
        if ($request->filled('aktif_semester')) {
            Setting::setByKey('aktif_semester', $request->aktif_semester);
        }
        if ($request->filled('status_pengisian_nilai')) {
            Setting::setByKey('status_pengisian_nilai', $request->status_pengisian_nilai);
        }

        return redirect()->route('settings.index')->with('success', 'Pengaturan Tahun Akademik OBE berhasil disimpan.');
    }
}
