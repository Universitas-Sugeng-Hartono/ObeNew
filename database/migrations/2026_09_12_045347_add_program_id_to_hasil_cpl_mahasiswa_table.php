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
        Schema::table('hasil_cpl_mahasiswa', function (Blueprint $table) {
            $table->unsignedBigInteger('program_id')->nullable()->after('tahun_akademik');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hasil_cpl_mahasiswa', function (Blueprint $table) {
            $table->dropColumn('program_id');
        });
    }
};
