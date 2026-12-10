<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Auth;
use Session;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{

    protected $maxAttempts = 3;
    protected $decayMinutes = 2;

    public function __construct()
    {
        $this->middleware('guest:web')->except('postLogout');
    }

    public function getLogin()
    {
        return view('login');
    }

    // public function postLogin(Request $request)
    // {
    //     $input = $request->input('email');
    //     $password = $request->input('password');

    //     $credentials = [
    //         'email' => $input,
    //         'password' => $password,
    //     ];

    //     if (Auth::attempt($credentials)) {
    //         return redirect('/home');
    //     } else {
    //         Session::flash('error', 'Email/Nomor atau Password Salah');
    //         return redirect('/admin');
    //     }
    // }

    public function postLogin(Request $request)
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post('https://siakad.sugenghartono.ac.id/api/login', [
            'email' => $request->email,
            'password' => $request->password,
        ]);
        
        if ($response->successful()) {
            $data = $response->json('data');
            $token = $data['access_token'] ?? null;
            $user = $data['user'] ?? [];
    
            if ($token) {
                session([
                    'siakad_token' => $token,
                    'siakad_user_id' => $user['id'] ?? null,
                    'siakad_user_name' => $user['name'] ?? 'Pengguna',
                    'siakad_user_email' => $user['email'] ?? null,
                    'siakad_user_username' => $user['username'] ?? null,
                    'siakad_user_role' => $user['role'] ?? null,
                    'siakad_user_nidn' => $user['nidn'] ?? null,
                    'siakad_user_prodi_id' => $user['id_prodi'] ?? null,
                ]);

                // Simpan token aktif terakhir untuk background task / auto-sync scheduler
                \App\Models\Setting::setByKey('latest_siakad_token', $token);
                \App\Models\Setting::setByKey('latest_siakad_token_at', now('Asia/Jakarta')->toDateTimeString());

                // Auto-sync data Mata Kuliah & Mahasiswa khusus saat Akademik/Admin (Role 1, 2, 3, 12) login
                $userRole = (int)($user['role'] ?? 0);
                if (in_array($userRole, [1, 2, 3, 12])) {
                    try {
                        $syncService = app(\App\Services\SiakadSyncService::class);
                        $resMatkul = $syncService->syncMatkul($token);
                        $resMhs = $syncService->syncMahasiswa($token);

                        $mkChanges = (int)($resMatkul['count'] ?? 0);
                        $mhsChanges = (int)($resMhs['count'] ?? 0);
                        $totalChanges = $mkChanges + $mhsChanges;

                        // Pop-up hanya dimunculkan jika BENAR-BENAR ADA data baru atau data yang diperbarui
                        if ($totalChanges > 0) {
                            session()->flash('sync_login_info', [
                                'success'         => true,
                                'matkul_changes'  => $mkChanges,
                                'matkul_created'  => (int)($resMatkul['created_count'] ?? 0),
                                'matkul_updated'  => (int)($resMatkul['updated_count'] ?? 0),
                                'matkul_total'    => (int)($resMatkul['total_processed'] ?? 0),
                                'mhs_changes'     => $mhsChanges,
                                'mhs_created'     => (int)($resMhs['created_count'] ?? 0),
                                'mhs_updated'     => (int)($resMhs['updated_count'] ?? 0),
                                'mhs_total'       => (int)($resMhs['total_processed'] ?? 0),
                                'timestamp'       => now('Asia/Jakarta')->format('H:i') . ' WIB',
                                'message'         => 'Pembaruan data SIAKAD berhasil diterapkan.',
                            ]);
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Auto-sync login Akademik gagal: ' . $e->getMessage());
                    }
                }

                return redirect('/home');
            }
            else {
                return back()->with('error', 'Token tidak tersedia di response.');
            }
        }
        return back()->with('error', 'Login gagal: ' . $response->json('message'));
    }

    public function postLogout(Request $request)
    {
        session()->forget('siakad_token');
        // Http::withToken(session('siakad_token'))->post('https://siakad.sugenghartono.ac.id/api/logout');
        session()->flush();
        return redirect('/');
    }
}