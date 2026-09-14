<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan template Bootstrap 4 untuk pagination
        Paginator::useBootstrapFour();

        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                    $aktifTa = \App\Models\Setting::getByKey('aktif_tahun_ajaran', date('Y') . '/' . (date('Y') + 1));
                    $aktifSem = \App\Models\Setting::getByKey('aktif_semester', 'Ganjil');
                    $view->with('aktifTahunAjaranGlobal', $aktifTa);
                    $view->with('aktifSemesterGlobal', $aktifSem);
                }
            } catch (\Exception $e) {
                // Fallback silently if DB is not ready
            }
        });
    }
}
