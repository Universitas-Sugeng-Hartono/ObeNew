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
        if (Schema::hasTable('kurikulum_matkul')) {
            Schema::table('kurikulum_matkul', function (Blueprint $table) {
                if (!Schema::hasColumn('kurikulum_matkul', 'jenis')) {
                    $table->string('jenis')->default('Wajib')->after('semester');
                }
                if (!Schema::hasColumn('kurikulum_matkul', 'is_aktif')) {
                    $table->boolean('is_aktif')->default(true)->after('jenis');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kurikulum_matkul')) {
            Schema::table('kurikulum_matkul', function (Blueprint $table) {
                if (Schema::hasColumn('kurikulum_matkul', 'is_aktif')) {
                    $table->dropColumn('is_aktif');
                }
                if (Schema::hasColumn('kurikulum_matkul', 'jenis')) {
                    $table->dropColumn('jenis');
                }
            });
        }
    }
};
