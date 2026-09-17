<?php
/**
 * Smoke Test Runner for OBE Laravel System
 * Verifies Database connectivity, Model relations, and Controller endpoints across all roles.
 */

require __DIR__ . '/../../../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;
$errors = [];

function runTest($title, callable $test) {
    global $passed, $failed, $errors;
    try {
        $result = $test();
        echo "[PASS] $title" . ($result ? " ($result)" : "") . "\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] $title -> " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine() . "\n";
        $failed++;
        $errors[] = [
            'title' => $title,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }
}

echo "===============================================================\n";
echo "🧪 RUNNING SMOKE TEST: DATA FLOW & ENDPOINT INTEGRITY\n";
echo "===============================================================\n\n";

// 1. Database Connection Test
runTest("Database Connection (MySQL)", function() {
    DB::connection()->getPdo();
    $count = DB::table('kurikulum')->count();
    return "DB Connected, Kurikulum count: $count";
});

// 2. Models & Data Mapping Test
runTest("Prodi Faculty Mapping (FTHB & FITH)", function() {
    $fthbProdis = \App\Models\Prodi::where('ID_PRODI', '!=', 1)->where('FAKULTAS', 'like', '%TEKNOLOGI%')->count();
    $fithProdis = \App\Models\Prodi::where('ID_PRODI', '!=', 1)->where(function($q) {
        $q->where('FAKULTAS', 'like', '%TERAPAN%')->orWhere('FAKULTAS', 'like', '%HUMANIORA%');
    })->count();
    if ($fthbProdis === 0 || $fithProdis === 0) {
        throw new \Exception("Prodi fakultas mapping empty! FTHB: $fthbProdis, FITH: $fithProdis");
    }
    return "FTHB: $fthbProdis prodis, FITH: $fithProdis prodis";
});

runTest("Multi-Semester Matkul Support (SIF304)", function() {
    $mks = \App\Models\Matkul::where('kode_mk', 'LIKE', '%SIF304%')->get();
    $semesters = $mks->pluck('semester')->toArray();
    return "Instances found: " . count($semesters) . " in semesters [" . implode(', ', $semesters) . "]";
});

// 3. Controller Endpoints Across Key Roles
$controllersToTest = [
    'Dashboard'         => [\App\Http\Controllers\DashboardController::class, 'index'],
    'Profil Lulusan'    => [\App\Http\Controllers\Prodi\PLController::class, 'index'],
    'CPL'               => [\App\Http\Controllers\Prodi\CPLController::class, 'index'],
    'CPL-PL Matrix'     => [\App\Http\Controllers\Prodi\CPLPLController::class, 'index'],
    'MK-CPL Matrix'     => [\App\Http\Controllers\Prodi\MKCPLController::class, 'index'],
    'CPMK Master'       => [\App\Http\Controllers\Prodi\CPMKController::class, 'index'],
    'MK-CPMK Matrix'    => [\App\Http\Controllers\Prodi\MKCPMKController::class, 'index'],
    'CPMK-CPL Matrix'   => [\App\Http\Controllers\Prodi\CPMKCPLController::class, 'index'],
    'Sub-CPMK'          => [\App\Http\Controllers\Prodi\SubCPMKController::class, 'index'],
    'Kurikulum Matkul'  => [\App\Http\Controllers\Prodi\KurikulumMatkulController::class, 'index'],
    'Mata Kuliah'       => [\App\Http\Controllers\Admin\MataKuliahController::class, 'index'],
    'Nilai Asesmen'     => [\App\Http\Controllers\Dosen\NilaiAssesmentController::class, 'index'],
    'Nilai Akhir'       => [\App\Http\Controllers\Dosen\NilaiController::class, 'index'],
    'Statistik'         => [\App\Http\Controllers\Dosen\StatistikController::class, 'index'],
    'Evaluasi CPL'      => [\App\Http\Controllers\Prodi\EvaluasiCPLController::class, 'index'],
    'Kurikulum'         => [\App\Http\Controllers\Admin\KurikulumController::class, 'index'],
    'Prodi'             => [\App\Http\Controllers\Admin\ProdiController::class, 'index'],
];

$testRoles = [
    ['role' => 1,  'name' => 'Admin (Superadmin)', 'prodi' => null, 'email' => 'admin@test.com'],
    ['role' => 4,  'name' => 'Kaprodi (Informatika)', 'prodi' => 26, 'email' => 'kaprodi@test.com'],
    ['role' => 5,  'name' => 'Dosen', 'prodi' => 26, 'email' => 'dosen@test.com'],
    ['role' => 17, 'name' => 'Dekan FTHB', 'prodi' => null, 'email' => 'admin_tfhb@sugenghartono.ac.id'],
    ['role' => 17, 'name' => 'Dekan FITH', 'prodi' => null, 'email' => 'fpik@sugenghartono.ac.id'],
];

echo "\n--- Controller Index Invocations Across 5 Roles ---\n";
foreach ($testRoles as $r) {
    session([
        'siakad_user_role'     => $r['role'],
        'siakad_user_prodi_id' => $r['prodi'],
        'siakad_user_email'    => $r['email'],
        'siakad_user_name'     => $r['name'],
        'siakad_token'         => 'smoke_test_mock_token',
    ]);

    foreach ($controllersToTest as $name => [$class, $method]) {
        runTest("$name Controller as {$r['name']}", function() use ($class, $method) {
            $controller = new $class();
            $request = new Request();
            $response = $controller->$method($request);
            if ($response instanceof \Illuminate\View\View) {
                return "View: " . $response->name();
            }
            if ($response instanceof \Illuminate\Http\RedirectResponse) {
                return "Redirect: " . $response->getTargetUrl();
            }
            return "OK";
        });
    }
}

// 4. Role Guard Verification for Setting OBE
echo "\n--- Role Guard Verification (Setting OBE) ---\n";
runTest("Setting OBE Allowed for Admin (Role 1)", function() {
    session(['siakad_user_role' => 1]);
    $sc = new \App\Http\Controllers\Admin\SettingController();
    $resp = $sc->index();
    return "Accessible for Admin";
});

runTest("Setting OBE Guarded for Dekan (Role 17)", function() {
    session(['siakad_user_role' => 17]);
    try {
        $sc = new \App\Http\Controllers\Admin\SettingController();
        // Trigger constructor middleware check
        $reflection = new ReflectionClass($sc);
        $property = $reflection->getProperty('middleware');
        $property->setAccessible(true);
        $middlewares = $property->getValue($sc);
        if (!empty($middlewares)) {
            $closure = $middlewares[0]['middleware'];
            $req = Request::create('/settings');
            $closure($req, function($r) { return $r; });
        }
        throw new \Exception("Security failure: SettingController was NOT guarded for role 17!");
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            return "Correctly blocked with 403 Forbidden";
        }
        throw $e;
    }
});

// Summary
echo "\n===============================================================\n";
echo "📊 SMOKE TEST SUMMARY\n";
echo "Total Passed: $passed\n";
echo "Total Failed: $failed\n";
echo "===============================================================\n";

if ($failed > 0) {
    echo "❌ SMOKE TEST FAILED! Fix the issues before proceeding.\n";
    exit(1);
} else {
    echo "✅ ALL SMOKE TESTS PASSED CLEANLY!\n";
    exit(0);
}
