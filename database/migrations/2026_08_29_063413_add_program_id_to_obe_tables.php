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
        $tables = [
            'cpl', 'cpmk', 'statistik_cpl_cpmk', 'hasil_cpl_mahasiswa',
            'cpmk_cpl', 'mk_cpmk', 'cpl_pl'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $tableBlueprint) {
                $tableBlueprint->string('program_id')->nullable();
            });
        }

        Schema::table('pl', function (Blueprint $tableBlueprint) {
            $tableBlueprint->string('program_id')->nullable();
            $tableBlueprint->string('jenis_pl')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'cpl', 'cpmk', 'statistik_cpl_cpmk', 'hasil_cpl_mahasiswa',
            'cpmk_cpl', 'mk_cpmk', 'cpl_pl'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $tableBlueprint) {
                $tableBlueprint->dropColumn('program_id');
            });
        }

        Schema::table('pl', function (Blueprint $tableBlueprint) {
            $tableBlueprint->dropColumn(['program_id', 'jenis_pl']);
        });
    }
};
