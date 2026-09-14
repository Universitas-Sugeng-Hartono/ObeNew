<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['pl', 'cpl', 'cpl_pl', 'cpmk', 'cpmk_cpl', 'statistik_cpl_cpmk'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'tahun_akademik')) {
                        $table->string('tahun_akademik')->nullable();
                    }
                    if (!Schema::hasColumn($tableName, 'semester')) {
                        $table->string('semester')->nullable();
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['pl', 'cpl', 'cpl_pl', 'cpmk', 'cpmk_cpl', 'statistik_cpl_cpmk'];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (Schema::hasColumn($tableName, 'semester')) {
                        $table->dropColumn('semester');
                    }
                    if (Schema::hasColumn($tableName, 'tahun_akademik')) {
                        $table->dropColumn('tahun_akademik');
                    }
                });
            }
        }
    }
};
