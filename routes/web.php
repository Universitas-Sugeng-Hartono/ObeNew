<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{SiakadController, DashboardController, LoginController};
use App\Http\Controllers\Admin\{ProdiController, KurikulumController, DosenController, DosenMatkulController, MahasiswaController, MataKuliahController, SettingController, SkalaNilaiController};
use App\Http\Controllers\Prodi\{PLController, CPLController, CPLPLController, CPMKController, CPMKCPLController, MKCPMKController, MKCPLController, SubCPMKController, EvaluasiCPLController, KurikulumMatkulController};
use App\Http\Controllers\Dosen\{AssesmentController, BobotAssesmentController, NilaiAssesmentController, NilaiController, HasilController, StatistikController};


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('/siakad/login', [SiakadController::class, 'showLoginForm'])->name('siakad.login.form');
Route::post('/siakad/login', [SiakadController::class, 'login'])->name('siakad.login');
Route::get('/', [LoginController::class, 'getLogin'])->name('login');
Route::post('/login', [LoginController::class, 'postLogin']);
Route::get('/logout', [LoginController::class, 'postLogout']);
Route::middleware('checkToken')->group(function () {
    // Admin & Prodi (Kaprodi) & Dekan routes (roles 1, 2, 3, 4, 7, 12, 17)
    Route::middleware('role:admin,prodi,dekan')->group(function () {
        Route::get('/skala-nilai/sync', [SkalaNilaiController::class, 'syncFromAPI']);
        Route::resource('skala-nilai', SkalaNilaiController::class);
        Route::get('/prodi/sync', [ProdiController::class, 'syncFromAPI']);
        Route::resource('prodi', ProdiController::class);
        Route::resource('kurikulum', KurikulumController::class);
        Route::resource('dosen', DosenController::class);
        Route::resource('dosenmatkul', DosenMatkulController::class);

        Route::get('/mahasiswa/sync', [MahasiswaController::class, 'syncFromAPI']);
        Route::get('/matkul/sync', [MataKuliahController::class, 'syncFromAPI']);
        Route::get('/download-template-cpmk', [CPMKController::class, 'downloadTemplate'])->name('cpmk.download_template');
        Route::get('/nilai/sync', [NilaiController::class, 'syncFromAPI']);
        Route::get('/nilai/push', [NilaiController::class, 'pushToSiakad']);
    });

    // Admin / Akademik only routes (roles 1, 2, 3, 12)
    Route::middleware('role:admin')->group(function () {
        Route::resource('settings', SettingController::class)->only(['index', 'store']);
    });

    // All roles (Admin, Dekan, Prodi, Dosen) routes
    Route::middleware('role:admin,prodi,dosen,dekan')->group(function () {
        Route::get('/home', [App\Http\Controllers\DashboardController::class, 'index'])->name('home');
        Route::resource('mahasiswa', MahasiswaController::class)->except(['show']);
        Route::get('/api/dashboard-data', [MahasiswaController::class, 'getSiakadData']);

        Route::post('/matkul/update-kurikulum', [MataKuliahController::class, 'updateKurikulum'])->name('matkul.update_kurikulum');
        Route::post('/matkul/toggle-lock-kurikulum', [MataKuliahController::class, 'toggleLockKurikulum'])->name('matkul.toggle_lock_kurikulum');
        Route::resource('matkul', MataKuliahController::class)->except(['show']);
        Route::resource('pl', PLController::class);
        Route::resource('cpl', CPLController::class);

        // Pengelompokan Kurikulum - Daftar MK Resmi per Kurikulum
        Route::post('/kurikulum-matkul/store-manual', [KurikulumMatkulController::class, 'storeManual'])->name('kurikulum-matkul.store_manual');
        Route::post('/kurikulum-matkul/auto-import', [KurikulumMatkulController::class, 'autoImport'])->name('kurikulum-matkul.auto_import');
        Route::post('/kurikulum-matkul/auto-align', [KurikulumMatkulController::class, 'autoAlignSemesters'])->name('kurikulum-matkul.auto_align');
        Route::post('/kurikulum-matkul/reset', [KurikulumMatkulController::class, 'reset'])->name('kurikulum-matkul.reset');
        Route::post('/kurikulum-matkul/bulk-delete', [KurikulumMatkulController::class, 'bulkDelete'])->name('kurikulum-matkul.bulk_delete');
        Route::post('/kurikulum-matkul/quick-semester', [KurikulumMatkulController::class, 'quickUpdateSemester'])->name('kurikulum-matkul.quick_semester');
        Route::post('/kurikulum-matkul/quick-jenis', [KurikulumMatkulController::class, 'quickUpdateJenis'])->name('kurikulum-matkul.quick_jenis');
        Route::post('/kurikulum-matkul/quick-status', [KurikulumMatkulController::class, 'quickUpdateStatus'])->name('kurikulum-matkul.quick_status');
        Route::post('/kurikulum-matkul/quick-konsentrasi', [KurikulumMatkulController::class, 'quickUpdateKonsentrasi'])->name('kurikulum-matkul.quick_konsentrasi');
        Route::resource('kurikulum-matkul', KurikulumMatkulController::class)->except(['show', 'edit', 'create']);
        Route::post('/cplpl/matrix', [CPLPLController::class, 'storeMatrix'])->name('cplpl.store_matrix');
        Route::resource('cplpl', CPLPLController::class);

        Route::get('/get-pl-by-program/{program_id}', [CPLController::class, 'getPLByProgram']);
        Route::get('/get-pl-by-program/{id}', [CPLPLController::class, 'getPLByProgram']);
        Route::get('/get-cpl-by-pl/{id}', [CPLPLController::class, 'getCPLByPL']);

        Route::resource('cpmk', CPMKController::class);
        Route::get('/get-matkul-by-prodi/{id}', [CPMKController::class, 'getMatkulByProdi']);
        Route::get('/get-cpmk-by-matkul/{id}', [CPMKController::class, 'getCPMKByMatkul']);
        Route::get('/get-cpmk-by-prodi-matkul/{program_id}/{id_matkul}', [CPMKController::class, 'getCPMKByProdiAndMatkul']);

        Route::resource('cpmkcpl', CPMKCPLController::class);
        Route::get('/evaluasi-cpl', [EvaluasiCPLController::class, 'index'])->name('evaluasi_cpl.index');
        Route::get('/get-matkuls-by-prodi/{id}', [CPMKCPLController::class, 'getMatkulsByProdi']);
        Route::get('/get-cpl-by-prodi/{id}', [CPMKCPLController::class, 'getCPLByProdi']);
        Route::get('/get-matkul-cpmkcpl-by-prodi/{id}', [CPMKCPLController::class, 'getMatkulByProdi']);
        Route::get('/get-cpmk-by-program-and-matkul/{program_id}/{id_cpmk}', [CPMKCPLController::class, 'getCpmkByProgramAndMatkul']);
        Route::get('/get-cpmkcpl-by-matkul/{id}', [CPMKCPLController::class, 'getByMatkul']);

        Route::post('/mkcpmk/matrix', [MKCPMKController::class, 'storeMatrix'])->name('mkcpmk.store_matrix');
        Route::post('/mkcpmk/copy-matrix', [MKCPMKController::class, 'copyMatrix'])->name('mkcpmk.copy_matrix');
        Route::resource('mkcpmk', MKCPMKController::class);
        Route::get('/get-matkulss-by-prodi/{id}', [MKCPMKController::class, 'getMatkulssByProdi']);
        Route::get('/get-cpmk-by-prodi/{id}', [MKCPMKController::class, 'getCPMKByProdi']);

        // ─── MK-CPL: Bobot langsung Mata Kuliah → CPL (Sheet MK-CPL di Excel OBE) ───
        Route::post('/mkcpl/matrix', [MKCPLController::class, 'storeMatrix'])->name('mkcpl.store_matrix');
        Route::post('/mkcpl/copy-matrix', [MKCPLController::class, 'copyMatrix'])->name('mkcpl.copy_matrix');
        Route::get('/mkcpl/matrix-data', [MKCPLController::class, 'getMatrixData'])->name('mkcpl.matrix_data');
        Route::get('/get-matkul-mkcpl-by-prodi/{id}', [MKCPLController::class, 'getMatkulByProdi']);
        Route::resource('mkcpl', MKCPLController::class);

        Route::post('/subcpmk/copy', [SubCPMKController::class, 'copySubCpmk'])->name('subcpmk.copy');
        Route::resource('subcpmk', SubCPMKController::class);
        Route::get('/get-subcpmk-by-cpmk/{id_cpmk}', [SubCPMKController::class, 'getByCPMK']);
        Route::get('/get-subcpmk-by-matkul/{id_matkul}', function($id_matkul) {
            $matkul = \App\Models\Matkul::find($id_matkul);
            $kmQuery = \App\Models\KurikulumMatkul::where('id_matkul', $id_matkul)->orWhere('id', $id_matkul);
            if ($matkul) {
                $kmQuery->orWhere('kode_mk', $matkul->kode_mk);
            }
            $kms = $kmQuery->get();
            $targetMkIds = array_unique(array_filter(array_merge(
                [$id_matkul],
                $matkul ? [$matkul->id] : [],
                $kms->pluck('id')->toArray(),
                $kms->pluck('id_matkul')->toArray()
            )));
            $kurId = request('id_kurikulum') ?: ($matkul->id_kurikulum ?? ($kms->first()->id_kurikulum ?? null));

            $activeTa = request('tahun_akademik') ?: \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
            
            $mkCpmkQuery = \App\Models\MKCPMK::whereIn('id_mk', $targetMkIds);
            $hasTaMkCpmk = (clone $mkCpmkQuery)->where('tahun_akademik', $activeTa)->exists();
            if ($hasTaMkCpmk) {
                $mkCpmkQuery->where('tahun_akademik', $activeTa);
            }
            if ($kurId) {
                $mkCpmkQuery->whereHas('cpmks', function($q) use ($kurId) {
                    $q->where('id_kurikulum', $kurId);
                });
            }
            $mkCpmksMap = $mkCpmkQuery->pluck('bobot', 'id_cpmk');

            $subQuery = \App\Models\SubCPMK::with(['cpmks' => function($q) use ($kurId) {
                if ($kurId) {
                    $q->where('id_kurikulum', $kurId);
                }
            }])->whereIn('id_matkul', $targetMkIds);

            $hasTaSub = (clone $subQuery)->where('tahun_akademik', $activeTa)->exists();
            if ($hasTaSub) {
                $subQuery->where('tahun_akademik', $activeTa);
            }

            if ($kurId) {
                $subQuery->where(function($q) use ($kurId) {
                    $q->where('id_kurikulum', $kurId)
                      ->orWhereHas('cpmks', function($cq) use ($kurId) {
                          $cq->where('id_kurikulum', $kurId);
                      });
                });
            }

            $subs = $subQuery->get()->unique(function($item) {
                return $item->id_cpmk . '-' . $item->kode_sub_cpmk;
            })->values();

            foreach ($subs as $sub) {
                if ($sub->cpmks) {
                    $rawBobot = isset($mkCpmksMap[$sub->cpmks->id]) ? (float)$mkCpmksMap[$sub->cpmks->id] : null;
                    $sub->cpmks->mk_bobot = $rawBobot;
                    if ($rawBobot !== null && $rawBobot > 0) {
                        $pct = ($rawBobot <= 1) ? round($rawBobot * 100, 1) : round($rawBobot, 1);
                        $sub->cpmks->mk_bobot_pct = $pct;
                        $sub->cpmks->mk_bobot_label = "{$pct}% ({$rawBobot})";
                    } else {
                        $sub->cpmks->mk_bobot_pct = 100;
                        $sub->cpmks->mk_bobot_label = "Belum diatur";
                    }
                }
            }

            return response()->json($subs);
        });

        Route::resource('assesment', AssesmentController::class);
        Route::get('/get-assesment-by-matkul/{id_matkul}', [AssesmentController::class, 'getByMatkul']);

        Route::post('/bobot_assesment/copy', [BobotAssesmentController::class, 'copyBobot'])->name('bobot_assesment.copy');
        Route::resource('bobot_assesment', BobotAssesmentController::class);
        Route::get('/get-bobot-assesment-by-matkul/{id_matkul}', [BobotAssesmentController::class, 'getByMatkul']);

        Route::resource('hasil', HasilController::class);
        Route::get('/get-mahasiswa-by-prodi-semester/{prodi}/{semester}', [HasilController::class, 'getByProdiSemester']);
        Route::get('/get-cpls-by-prodi/{id}', [HasilController::class, 'getCPLByProdi']);

        Route::resource('nilai', NilaiController::class)->except(['show']);

        Route::resource('nilai_assesment', NilaiAssesmentController::class);
        Route::get('/get-matkul-by-prodi-active/{program_id}', [NilaiAssesmentController::class, 'ajaxGetMatkulByProdi'])->name('nilai_assesment.ajax_get_matkul');
        Route::get('/get-kelas-by-matkul-active/{id_matkul}', [NilaiAssesmentController::class, 'ajaxGetKelasByMatkul'])->name('nilai_assesment.ajax_get_kelas');
        Route::get('/get-mahasiswa-by-prodi/{prodi_id}', [NilaiAssesmentController::class, 'getMahasiswaByProdi']);
        Route::get('/get-student-grades-detail/{nim}', [NilaiAssesmentController::class, 'getStudentGradesDetail']);
        Route::get('/nilai_assesment/export-template', [NilaiAssesmentController::class, 'exportTemplate'])->name('nilai_assesment.export_template');
        Route::get('/get-cpmk-scores/{nim}/{id_matkul}', [NilaiAssesmentController::class, 'getCpmkScores'])->name('nilai_assesment.cpmk_scores');
        Route::post('/assesment/{id}/toggle-active', [NilaiAssesmentController::class, 'toggleAssesmentActive'])->name('assesment.toggle_active');
        Route::post('/nilai_assesment/recalculate', [NilaiAssesmentController::class, 'recalculate'])->name('nilai_assesment.recalculate');
        Route::post('/nilai-rumus/{id_matkul}', [NilaiAssesmentController::class, 'saveRumus'])->name('nilai_assesment.save_rumus');
        Route::delete('/nilai-rumus/{id_matkul}', [NilaiAssesmentController::class, 'deleteRumus'])->name('nilai_assesment.delete_rumus');

        Route::resource('statisik', StatistikController::class);
    });
});