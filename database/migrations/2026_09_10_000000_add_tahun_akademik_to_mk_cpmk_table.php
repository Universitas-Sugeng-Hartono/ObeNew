<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Setting;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('mk_cpmk', 'tahun_akademik')) {
            Schema::table('mk_cpmk', function (Blueprint $table) {
                $table->string('tahun_akademik', 20)->nullable()->after('program_id');
            });

            // Backfill existing records with active academic year setting or default
            $activeTa = Setting::getByKey('aktif_tahun_ajaran', '2024/2025');
            DB::table('mk_cpmk')->whereNull('tahun_akademik')->update([
                'tahun_akademik' => $activeTa
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('mk_cpmk', 'tahun_akademik')) {
            Schema::table('mk_cpmk', function (Blueprint $table) {
                $table->dropColumn('tahun_akademik');
            });
        }
    }
};
