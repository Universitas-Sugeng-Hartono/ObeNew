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
        Schema::table('kurikulum_matkul', function (Blueprint $table) {
            if (!Schema::hasColumn('kurikulum_matkul', 'konsentrasi')) {
                $table->string('konsentrasi', 100)->nullable()->after('jenis')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kurikulum_matkul', function (Blueprint $table) {
            if (Schema::hasColumn('kurikulum_matkul', 'konsentrasi')) {
                $table->dropColumn('konsentrasi');
            }
        });
    }
};
