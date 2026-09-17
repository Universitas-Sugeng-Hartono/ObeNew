<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct()
    {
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
        $settings = [
            'aktif_tahun_ajaran' => Setting::getByKey('aktif_tahun_ajaran', '2023/2024'),
            'aktif_semester' => Setting::getByKey('aktif_semester', 'Ganjil'),
            'status_pengisian_nilai' => Setting::getByKey('status_pengisian_nilai', 'Buka'),
            'rumus_nilai_akhir' => Setting::getByKey('rumus_nilai_akhir', 'obe'),
        ];

        $batchYears = [];
        $token = session('siakad_token');
        if ($token) {
            try {
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->acceptJson()
                    ->get('http://127.0.0.1:8081/api/batch-years');
                if ($response->successful()) {
                    $batchYears = $response->json('data') ?? [];
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil tahun ajaran dari SIAKAD: ' . $e->getMessage());
            }
        }

        // Fallback options if API offline
        if (empty($batchYears)) {
            $batchYears = [
                ['name' => '2026/2027'],
                ['name' => '2025/2026'],
                ['name' => '2024/2025'],
                ['name' => '2023/2024'],
                ['name' => '2022/2023'],
                ['name' => '2021/2022'],
            ];
        }

        return view('admin.settings.index', compact('settings', 'batchYears'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'aktif_tahun_ajaran' => 'required|string',
            'aktif_semester' => 'required|string',
            'status_pengisian_nilai' => 'required|string',
            'rumus_nilai_akhir' => 'required|string',
        ]);

        Setting::setByKey('aktif_tahun_ajaran', $request->aktif_tahun_ajaran);
        Setting::setByKey('aktif_semester', $request->aktif_semester);
        Setting::setByKey('status_pengisian_nilai', $request->status_pengisian_nilai);
        Setting::setByKey('rumus_nilai_akhir', $request->rumus_nilai_akhir);

        return redirect()->route('settings.index')->with('success', 'Pengaturan global OBE berhasil diperbarui.');
    }
}
